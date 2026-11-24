<?php

namespace App\Http\Controllers;

use App\Models\Intranet\Commentaire;
use App\Models\Intranet\Courrier;
use App\Support\Commentaires;
use App\Support\Fichiers;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/** Commentaires des contenus (droits : App\Support\Commentaires). */
class CommentaireController extends Controller
{
    public function store(Request $request, string $type, int $id)
    {
        abort_unless(isset(Commentaires::TYPES[$type]), 404);
        $m = Commentaires::TYPES[$type][0]::findOrFail($id);
        $u = $request->user();
        abort_unless(Commentaires::peutLire($u, $m), 404);
        abort_unless(Commentaires::ouverts($m), 403, 'Les commentaires sont fermés sur ce contenu.');

        $d = $request->validateWithBag('commentaire', [
            'contenu'     => 'required|string|max:5000',
            // On répond à un commentaire de premier niveau du même contenu
            'parent_id'   => ['nullable', 'integer', Rule::exists('intranet_commentaires', 'id')->where('commentable_type', $m->getMorphClass())->where('commentable_id', $m->getKey())->whereNull('parent_id')->whereNull('deleted_at')],
            'signaler'    => 'nullable|array|max:30',
            'signaler.*'  => 'integer|exists:users,id',
            'fichiers'    => 'nullable|array|max:10',
            'fichiers.*'  => Fichiers::regles('piece', 20480),
        ], ['contenu.required' => 'Écrivez un commentaire.']);

        $c = DB::transaction(function () use ($request, $d, $m, $u) {
            $c = $m->commenter(trim($d['contenu']), $d['parent_id'] ?? null, $u);
            if ($request->hasFile('fichiers')) $c->attacherFichiers($request->file('fichiers'), 'commentaires');
            if ($m instanceof Courrier) $m->ajouterTraitement('commente', $c->contenu);   // journal du courrier
            return $c;
        });
        Commentaires::prevenir($c, $m, $d['signaler'] ?? []);
        return $this->retour($m, $c, 'Commentaire ajouté.');
    }

    public function update(Request $request, Commentaire $commentaire)
    {
        $m = $this->contenu($commentaire);
        abort_unless(Commentaires::peutModifier($request->user(), $commentaire, $m), 403, 'Vous ne pouvez modifier que vos commentaires.');
        $d = $request->validateWithBag('commentaire', ['contenu' => 'required|string|max:5000']);
        if (trim($d['contenu']) !== $commentaire->contenu) $commentaire->update(['contenu' => trim($d['contenu']), 'modifie_le' => now()]);
        return $this->retour($m, $commentaire, 'Commentaire modifié.');
    }

    public function destroy(Request $request, Commentaire $commentaire)
    {
        $m = $this->contenu($commentaire);
        abort_unless(Commentaires::peutSupprimer($request->user(), $commentaire, $m), 403, 'Vous ne pouvez supprimer que vos commentaires.');
        $commentaire->delete();
        return $this->retour($m, null, 'Commentaire supprimé.');
    }

    private function contenu(Commentaire $c): Model
    {
        $m = $c->commentable;
        abort_unless($m && Commentaires::type($m), 404);
        return $m;
    }

    /** Retour à la page d'où l'on vient (un projet a deux fiches), sinon à la fiche du contenu. */
    private function retour(Model $m, ?Commentaire $c, string $message)
    {
        $avant = url()->previous('');
        $page = $avant && str_starts_with($avant, url('/').'/') ? strtok($avant, '#') : strtok(Commentaires::adresse($m), '#');
        return redirect()->to($page.'#'.($c ? 'commentaire-'.$c->id : 'commentaires'))->with('success', $message);
    }
}
