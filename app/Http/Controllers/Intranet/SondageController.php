<?php

namespace App\Http\Controllers\Intranet;

use App\Http\Controllers\Controller;
use App\Models\Intranet\Groupe;
use App\Models\Intranet\Sondage;
use App\Models\Intranet\SondageOption;
use App\Models\Intranet\SondageQuestion;
use App\Models\Intranet\SondageReponse;
use App\Models\User;
use App\Services\Challenge\Points;
use App\Support\FiltreCollaborateur;
use App\Support\Visibilite;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Sondages (avis du personnel) et quiz (questions à bonne réponse). Public : publication (public ou ciblé).
 * Répondre rapporte des points au challenge « Les plus actifs ».
 */
class SondageController extends Controller
{
    public function index(Request $request)
    {
        $u = $request->user();
        $q = Sondage::with('auteur:id,name,prenoms', 'publication')->withCount('reponses')
            ->where(function ($w) use ($u) {
                $w->where('created_by', $u->id)->orWhere(function ($x) use ($u) {
                    $x->whereHas('publication', fn($p) => $p->where('visibilite', '!=', 'brouillon'));
                    if (!FiltreCollaborateur::estSuperviseur($u)) Visibilite::restreindre($x, $u);
                });
            });
        $filtre = in_array($request->query('filtre'), ['ouverts', 'a_repondre', 'clos', 'mes'], true) ? $request->query('filtre') : 'ouverts';
        $mesReponses = SondageReponse::where('user_id', $u->id)->pluck('sondage_id')->flip();
        $sondages = $q->filtresAvances('sondage')->latest()->get()->filter(fn(Sondage $s) => match ($filtre) {
            'ouverts' => !$s->estClos(),
            'a_repondre' => $s->estOuvert() && !isset($mesReponses[$s->id]),
            'clos' => $s->estClos(),
            'mes' => (int) $s->created_by === $u->id,
        })->values();
        return view('intranet.sondages.index', compact('sondages', 'filtre', 'mesReponses'));
    }

    public function create(Request $request)
    {
        $type = $request->query('type') === 'quiz' ? 'quiz' : 'sondage';
        return view('intranet.sondages.create', $this->formData(new Sondage(['type' => $type, 'resultats' => 'apres_reponse'])));
    }

    public function store(Request $request)
    {
        $d = $this->valider($request);
        $s = DB::transaction(function () use ($d, $request) {
            $s = Sondage::create($this->champs($d) + ['created_by' => $request->user()->id]);
            $this->enregistrerQuestions($s, $d['questions']);
            $this->publier($s, $request);
            return $s;
        });
        return redirect()->route('intranet.sondages.show', $s)->with('success', ($s->type === 'quiz' ? 'Quiz' : 'Sondage').' publié.');
    }

    public function show(Request $request, Sondage $sondage)
    {
        $u = $request->user();
        abort_unless($sondage->gere($u) || (Visibilite::peutVoir($u, $sondage) && $sondage->publication?->visibilite !== 'brouillon'), 404);
        $sondage->load('questions.options', 'auteur:id,name,prenoms', 'publication');
        $reponse = $sondage->reponseDe($u)?->load('details');
        $resultats = $sondage->resultatsVisibles($u) ? $this->resultats($sondage) : null;
        return view('intranet.sondages.show', compact('sondage', 'reponse', 'resultats'));
    }

    public function edit(Request $request, Sondage $sondage)
    {
        abort_unless($sondage->gere($request->user()), 403);
        return view('intranet.sondages.edit', $this->formData($sondage->load('questions.options')));
    }

    public function update(Request $request, Sondage $sondage)
    {
        abort_unless($sondage->gere($request->user()), 403);
        $verrouille = $sondage->reponses()->exists();
        $d = $this->valider($request, $verrouille);
        DB::transaction(function () use ($sondage, $d, $request, $verrouille) {
            $sondage->update($this->champs($d));
            // Questions modifiables tant que personne n'a répondu
            if (!$verrouille) { $sondage->questions()->delete(); $this->enregistrerQuestions($sondage, $d['questions']); }
            $this->publier($sondage, $request);
        });
        return redirect()->route('intranet.sondages.show', $sondage)->with('success', 'Modifications enregistrées.');
    }

    public function destroy(Request $request, Sondage $sondage)
    {
        abort_unless($sondage->gere($request->user()) || $request->user()->can('delete:sondage'), 403);
        $sondage->delete();
        return redirect()->route('intranet.sondages.index')->with('success', 'Supprimé (restaurable depuis la corbeille).');
    }

    /** Réponse d'un agent : une seule par sondage ; un quiz est corrigé immédiatement. */
    public function repondre(Request $request, Sondage $sondage)
    {
        $u = $request->user();
        abort_unless($u->can('read:sondage') && Visibilite::peutVoir($u, $sondage) && $sondage->publication?->visibilite !== 'brouillon', 404);
        abort_unless($sondage->estOuvert(), 422, 'Ce '.($sondage->type === 'quiz' ? 'quiz' : 'sondage').' n\'est pas ouvert.');
        if ($sondage->reponseDe($u)) return back()->with('error', 'Vous avez déjà répondu.');
        $sondage->load('questions.options');
        $reps = (array) $request->input('q', []);
        $erreurs = [];
        foreach ($sondage->questions as $q) {
            $v = $reps[$q->id] ?? null;
            $vide = $q->type === 'texte' ? trim((string) $v) === '' : empty(array_filter((array) $v));
            if ($q->obligatoire && $vide) $erreurs["q.{$q->id}"] = 'Répondez à cette question.';
            if (!$vide && $q->type !== 'texte') {
                $ids = array_map('intval', (array) $v);
                if (array_diff($ids, $q->options->pluck('id')->all()) || ($q->type === 'unique' && count($ids) > 1)) $erreurs["q.{$q->id}"] = 'Réponse invalide.';
            }
        }
        if ($erreurs) return back()->withErrors($erreurs)->withInput();

        DB::transaction(function () use ($sondage, $u, $reps) {
            $score = 0; $total = 0;
            $r = SondageReponse::create(['sondage_id' => $sondage->id, 'user_id' => $u->id]);
            foreach ($sondage->questions as $q) {
                $v = $reps[$q->id] ?? null;
                if ($q->type === 'texte') {
                    if (trim((string) $v) !== '') $r->details()->create(['question_id' => $q->id, 'texte' => mb_substr(trim((string) $v), 0, 5000)]);
                    continue;
                }
                $ids = array_map('intval', array_filter((array) $v));
                foreach ($ids as $id) $r->details()->create(['question_id' => $q->id, 'option_id' => $id]);
                $bonnes = $q->options->where('correcte', true)->pluck('id')->sort()->values()->all();
                if ($sondage->type === 'quiz' && $bonnes) { $total++; if ($bonnes === collect($ids)->sort()->values()->all()) $score++; }
            }
            if ($sondage->type === 'quiz') $r->update(['score' => $score, 'total' => $total]);
        });
        Points::noter($u->id, 'sondage', $sondage, null, ($sondage->type === 'quiz' ? 'Quiz : ' : 'Sondage : ').$sondage->titre);
        return redirect()->route('intranet.sondages.show', $sondage)->with('success', 'Merci pour votre participation !');
    }

    /** Export des réponses (CSV) pour l'organisateur ; nominatif seulement si le sondage n'est pas anonyme. */
    public function export(Request $request, Sondage $sondage)
    {
        abort_unless($sondage->gere($request->user()), 403);
        $sondage->load('questions.options');
        $reponses = SondageReponse::with('details', 'user:id,name,prenoms')->where('sondage_id', $sondage->id)->get();
        return response()->streamDownload(function () use ($sondage, $reponses) {
            $f = fopen('php://output', 'w');
            fwrite($f, "\xEF\xBB\xBF");
            fputcsv($f, array_merge(['Date', 'Participant'], $sondage->type === 'quiz' ? ['Score'] : [], $sondage->questions->pluck('libelle')->all()), ';');
            foreach ($reponses as $r) {
                $ligne = [$r->created_at->format('d/m/Y H:i'), $sondage->anonyme ? 'Anonyme' : trim(($r->user->prenoms ?? '').' '.($r->user->name ?? ''))];
                if ($sondage->type === 'quiz') $ligne[] = $r->score.'/'.$r->total;
                foreach ($sondage->questions as $q) {
                    $det = $r->details->where('question_id', $q->id);
                    $ligne[] = $q->type === 'texte' ? (string) $det->first()?->texte : $q->options->whereIn('id', $det->pluck('option_id'))->pluck('libelle')->implode(' | ');
                }
                fputcsv($f, $ligne, ';');
            }
            fclose($f);
        }, 'sondage-'.$sondage->id.'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    // ── Outils ──

    private function resultats(Sondage $s): array
    {
        $nb = $s->reponses()->count();
        $parOption = DB::table('sondage_reponse_details as d')->join('sondage_reponses as r', 'r.id', '=', 'd.reponse_id')
            ->where('r.sondage_id', $s->id)->whereNotNull('d.option_id')->groupBy('d.option_id')->selectRaw('d.option_id, count(*) n')->pluck('n', 'option_id');
        $textes = DB::table('sondage_reponse_details as d')->join('sondage_reponses as r', 'r.id', '=', 'd.reponse_id')
            ->where('r.sondage_id', $s->id)->whereNotNull('d.texte')->orderByDesc('d.id')->limit(200)->get(['d.question_id', 'd.texte'])->groupBy('question_id');
        $moyenne = $s->type === 'quiz' ? round((float) $s->reponses()->whereNotNull('total')->where('total', '>', 0)->avg(DB::raw('score::float / total * 100')), 0) : null;
        return ['participants' => $nb, 'options' => $parOption, 'textes' => $textes, 'moyenne' => $moyenne];
    }

    private function valider(Request $request, bool $sansQuestions = false): array
    {
        $regles = [
            'titre' => 'required|string|max:255', 'description' => ['nullable', 'string', \App\Support\TexteRiche::longueur(0, 5000)], 'type' => 'required|in:sondage,quiz',
            'anonyme' => 'nullable|boolean', 'resultats' => 'required|in:'.implode(',', array_keys(Sondage::RESULTATS)),
            'ouvert_du' => 'nullable|date', 'ouvert_au' => 'nullable|date|after:ouvert_du',
            'visibilite' => 'nullable|in:public,prive,brouillon',
        ];
        if (!$sansQuestions) $regles += [
            'questions' => 'required|array|min:1|max:40',
            'questions.*.libelle' => 'required|string|max:500',
            'questions.*.type' => 'required|in:unique,multiple,texte',
            'questions.*.obligatoire' => 'nullable|boolean',
            'questions.*.options' => 'nullable|array|max:20',
            'questions.*.options.*.libelle' => 'nullable|string|max:255',
            'questions.*.options.*.correcte' => 'nullable|boolean',
        ];
        $d = $request->validate($regles, [
            'questions.required' => 'Ajoutez au moins une question.', 'questions.*.libelle.required' => 'Chaque question doit avoir un intitulé.',
            'ouvert_au.after' => 'La clôture doit suivre l\'ouverture.',
        ]);
        if (!$sansQuestions) {
            foreach ($d['questions'] as $i => $q) {
                $opts = array_filter($q['options'] ?? [], fn($o) => trim((string) ($o['libelle'] ?? '')) !== '');
                if ($q['type'] !== 'texte' && count($opts) < 2) throw \Illuminate\Validation\ValidationException::withMessages(["questions.$i.options" => 'Question '.($i + 1).' : au moins deux choix.']);
                if ($d['type'] === 'quiz' && $q['type'] !== 'texte' && !collect($opts)->contains(fn($o) => !empty($o['correcte'])))
                    throw \Illuminate\Validation\ValidationException::withMessages(["questions.$i.options" => 'Question '.($i + 1).' : cochez la ou les bonnes réponses.']);
            }
        } else {
            $d['questions'] = [];
        }
        return $d;
    }

    private function champs(array $d): array
    {
        return ['titre' => $d['titre'], 'description' => $d['description'] ?? null, 'type' => $d['type'], 'anonyme' => !empty($d['anonyme']),
            'resultats' => $d['resultats'], 'ouvert_du' => $d['ouvert_du'] ?? null, 'ouvert_au' => $d['ouvert_au'] ?? null];
    }

    private function enregistrerQuestions(Sondage $s, array $questions): void
    {
        foreach (array_values($questions) as $i => $q) {
            $question = SondageQuestion::create(['sondage_id' => $s->id, 'libelle' => $q['libelle'], 'type' => $q['type'], 'obligatoire' => !empty($q['obligatoire']), 'ordre' => $i]);
            if ($q['type'] === 'texte') continue;
            $j = 0;
            foreach ($q['options'] ?? [] as $o) {
                if (trim((string) ($o['libelle'] ?? '')) === '') continue;
                SondageOption::create(['question_id' => $question->id, 'libelle' => trim($o['libelle']), 'correcte' => $s->type === 'quiz' && !empty($o['correcte']), 'ordre' => $j++]);
            }
        }
    }

    private function publier(Sondage $s, Request $request): void
    {
        $cibles = [];
        foreach ((array) $request->input('cibles_users', []) as $id) $cibles[] = ['type' => 'user', 'id' => (int) $id];
        foreach ((array) $request->input('cibles_groupes', []) as $id) $cibles[] = ['type' => 'groupe', 'id' => (int) $id];
        $s->publier($request->input('visibilite', 'public'), $cibles, ['likes_actifs' => false, 'commentaires_actifs' => true, 'publie_le' => now()]);
    }

    private function formData(Sondage $s): array
    {
        $s->loadMissing('publication.cibles');
        return [
            'sondage' => $s, 'publication' => $s->publication,
            'users' => User::actif()->orderBy('name')->get(['id', 'name', 'prenoms', 'email', 'email_interne']),
            'groupes' => Groupe::orderBy('nom')->get(['id', 'nom', 'couleur']),
            'ciblesUsers' => $s->publication?->cibles->where('cible_type', 'user')->pluck('cible_id')->all() ?? [],
            'ciblesGroupes' => $s->publication?->cibles->where('cible_type', 'groupe')->pluck('cible_id')->all() ?? [],
            'verrouille' => $s->exists && $s->reponses()->exists(),
        ];
    }
}
