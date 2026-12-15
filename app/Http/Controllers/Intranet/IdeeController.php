<?php

namespace App\Http\Controllers\Intranet;

use App\Http\Controllers\Controller;
use App\Models\Intranet\Idee;
use App\Models\User;
use App\Services\Notifier;
use Illuminate\Http\Request;

/**
 * Boîte à idées : tout le personnel propose et soutient des idées d'amélioration ; un responsable
 * désigné (validate:idee) les étudie et décide. Une idée retenue rapporte des points au challenge.
 */
class IdeeController extends Controller
{
    public function index(Request $request)
    {
        $statut = array_key_exists($request->query('statut'), Idee::STATUTS) ? $request->query('statut') : null;
        $tri = $request->query('tri') === 'soutiens' ? 'soutiens' : 'recentes';
        $idees = Idee::with('auteur:id,name,prenoms,profile_photo_path,photo_statut')->withCount(['likes', 'commentaires'])
            ->when($statut, fn($q) => $q->where('statut', $statut))
            ->when($request->query('mes'), fn($q) => $q->where('created_by', $request->user()->id))
            ->filtresAvances('idee')->when($tri === 'soutiens', fn($q) => $q->orderByDesc('likes_count'))->latest()->paginate(20)->withQueryString();
        $compteurs = Idee::groupBy('statut')->selectRaw('statut, count(*) n')->pluck('n', 'statut');
        $soutenues = \App\Models\Intranet\Like::where('user_id', $request->user()->id)->where('likeable_type', (new Idee)->getMorphClass())->pluck('likeable_id')->flip();
        return view('intranet.idees.index', compact('idees', 'statut', 'tri', 'compteurs', 'soutenues'));
    }

    public function create()
    {
        return view('intranet.idees.form', ['idee' => new Idee()]);
    }

    public function store(Request $request)
    {
        $idee = Idee::create($this->valider($request) + ['created_by' => $request->user()->id, 'statut' => 'proposee']);
        Notifier::envoyer(User::permission('validate:idee')->where('statut', 1)->pluck('id')->reject(fn($id) => $id === $request->user()->id), 'validations', [
            'titre' => 'Nouvelle idée : '.$idee->titre, 'corps' => trim($request->user()->prenoms.' '.$request->user()->name).' a déposé une idée dans la boîte à idées.',
            'url' => route('intranet.idees.show', $idee), 'tag' => 'idee-'.$idee->id,
        ]);
        return redirect()->route('intranet.idees.show', $idee)->with('success', 'Merci ! Votre idée est déposée : les collègues peuvent la soutenir et un responsable va l\'étudier.');
    }

    public function show(Idee $idee)
    {
        $idee->load(['auteur:id,name,prenoms,poste,profile_photo_path,photo_statut', 'traitePar:id,name,prenoms', 'commentaires' => fn($q) => $q->with('auteur:id,name,prenoms,profile_photo_path,photo_statut')->oldest()]);
        return view('intranet.idees.show', compact('idee'));
    }

    public function edit(Request $request, Idee $idee)
    {
        abort_unless($this->modifiable($request, $idee), 403);
        return view('intranet.idees.form', compact('idee'));
    }

    public function update(Request $request, Idee $idee)
    {
        abort_unless($this->modifiable($request, $idee), 403);
        $idee->update($this->valider($request));
        return redirect()->route('intranet.idees.show', $idee)->with('success', 'Idée modifiée.');
    }

    public function destroy(Request $request, Idee $idee)
    {
        abort_unless($this->modifiable($request, $idee) || $request->user()->can('delete:idee'), 403);
        $idee->delete();
        return redirect()->route('intranet.idees.index')->with('success', 'Idée supprimée.');
    }

    /** Soutenir une idée (ou retirer son soutien) ; pas sur sa propre idée. */
    public function soutenir(Request $request, Idee $idee)
    {
        abort_unless($request->user()->can('read:idee'), 403);
        abort_if((int) $idee->created_by === $request->user()->id, 422, 'Vous ne pouvez pas soutenir votre propre idée.');
        $soutien = $idee->toggleLike($request->user());
        if ($request->expectsJson()) return response()->json(['soutien' => $soutien, 'total' => $idee->totalLikes()]);
        return back();
    }

    public function commenter(Request $request, Idee $idee)
    {
        abort_unless($request->user()->can('read:idee'), 403);
        $d = $request->validate(['contenu' => 'required|string|max:3000']);
        $idee->commenter(strip_tags($d['contenu']), null, $request->user());
        if ((int) $idee->created_by !== $request->user()->id) {
            Notifier::envoyer([$idee->created_by], 'contenus', [
                'titre' => 'Commentaire sur votre idée', 'corps' => trim($request->user()->prenoms.' '.$request->user()->name).' : '.\Illuminate\Support\Str::limit($d['contenu'], 120),
                'url' => route('intranet.idees.show', $idee).'#commentaires',
            ]);
        }
        return redirect()->to(route('intranet.idees.show', $idee).'#commentaires');
    }

    /** Décision d'un responsable désigné : à l'étude, validée, réalisée ou non retenue (réponse à l'auteur). */
    public function decider(Request $request, Idee $idee)
    {
        abort_unless($request->user()->can('validate:idee'), 403);
        abort_if((int) $idee->created_by === $request->user()->id, 403, 'Une idée ne peut pas être tranchée par son auteur.');
        $d = $request->validate(['statut' => 'required|in:en_etude,validee,realisee,rejetee', 'reponse' => 'required_if:statut,rejetee|nullable|string|max:3000'],
            ['reponse.required_if' => 'Expliquez à l\'auteur pourquoi l\'idée n\'est pas retenue.']);
        $idee->update($d + ['traite_par' => $request->user()->id, 'traite_le' => now()]);
        Notifier::envoyer([$idee->created_by], 'validations', [
            'titre' => 'Votre idée : '.mb_strtolower(Idee::STATUTS[$d['statut']][0]), 'corps' => $idee->titre.($d['reponse'] ? ' — '.\Illuminate\Support\Str::limit($d['reponse'], 140) : ''),
            'url' => route('intranet.idees.show', $idee), 'systeme' => true,
        ]);
        return back()->with('success', 'Décision enregistrée ; l\'auteur a été prévenu.');
    }

    private function modifiable(Request $request, Idee $idee): bool
    {
        return ((int) $idee->created_by === $request->user()->id && $idee->statut === 'proposee') || $request->user()->can('update:idee');
    }

    private function valider(Request $request): array
    {
        return $request->validate([
            'titre' => 'required|string|max:200', 'description' => ['required', 'string', \App\Support\TexteRiche::longueur(20, 5000, 'Décrivez votre idée en quelques phrases : le constat et ce que vous proposez.')],
            'categorie' => 'nullable|in:'.implode(',', array_keys(Idee::CATEGORIES)),
        ], ['description.min' => 'Décrivez votre idée en quelques phrases : le constat et ce que vous proposez.']);
    }
}
