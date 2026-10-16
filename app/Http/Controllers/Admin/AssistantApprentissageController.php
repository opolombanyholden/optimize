<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Assistant\Expression;
use App\Models\Assistant\Message;
use App\Services\Assistant\Comprehension;
use App\Services\Assistant\Outils;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/**
 * Apprentissage collaboratif de l'assistant : les administrateurs valident, corrigent ou rejettent
 * les expressions apprises, et associent les questions fréquentes non comprises à un outil.
 */
class AssistantApprentissageController extends Controller
{
    public function index(Request $request)
    {
        $statut = in_array($request->get('statut'), ['proposee', 'validee', 'rejetee'], true) ? $request->get('statut') : 'proposee';
        $depuis = now()->subDays(30);

        $parMoteur = Message::where('role', 'assistant')->where('created_at', '>=', $depuis)->whereIn('moteur', ['local', 'claude', 'aucun'])
            ->selectRaw('moteur, count(*) as n')->groupBy('moteur')->pluck('n', 'moteur');
        $stats = [
            'questions' => Message::where('role', 'utilisateur')->where('created_at', '>=', $depuis)->count(),
            'local'     => (int) ($parMoteur['local'] ?? 0),
            'claude'    => (int) ($parMoteur['claude'] ?? 0),
            'aucun'     => (int) ($parMoteur['aucun'] ?? 0),
            'utiles'    => Message::where('created_at', '>=', $depuis)->where('avis', 1)->count(),
            'inutiles'  => Message::where('created_at', '>=', $depuis)->where('avis', -1)->count(),
        ];
        $compteurs = Expression::selectRaw('statut, count(*) as n')->groupBy('statut')->pluck('n', 'statut');

        $expressions = Expression::with('validateur:id,name,prenoms')->where('statut', $statut)
            ->orderByDesc('occurrences')->orderByDesc('updated_at')->paginate(30)->withQueryString();

        // Questions non comprises par le moteur local (90 jours), les plus fréquentes, pas encore traitées
        $connues = Expression::pluck('expression')->all();
        $nonComprises = Message::where('moteur', 'aucun')->where('created_at', '>=', now()->subDays(90))
            ->selectRaw("parametres->>'_question' as question, count(*) as n, count(distinct conversation_id) as conversations, max(created_at) as derniere")
            ->groupByRaw("parametres->>'_question'")->orderByDesc('n')->orderByDesc('derniere')->limit(60)->get()
            ->filter(fn($q) => $q->question && !in_array($q->question, $connues, true))->take(30)->values();

        return view('admin.assistant.index', [
            'statut' => $statut, 'stats' => $stats, 'compteurs' => $compteurs, 'expressions' => $expressions,
            'nonComprises' => $nonComprises, 'outils' => $this->outils(),
        ]);
    }

    /** Ajoute (ou remplace) une expression validée par un administrateur. */
    public function store(Request $request)
    {
        $d = $this->valider($request);
        Expression::updateOrCreate(['expression' => $d['expression']], [
            'exemple' => $d['exemple'], 'outil' => $d['outil'], 'parametres' => $d['parametres'], 'reponse' => $d['reponse'],
            'source' => 'admin', 'statut' => 'validee', 'avis_negatifs' => 0, 'valide_par' => $request->user()->id,
        ]);
        return back()->with('success', 'Expression ajoutée : elle est désormais comprise par le moteur local.');
    }

    public function update(Request $request, Expression $expression)
    {
        $d = $this->valider($request, $expression);
        $expression->update([
            'expression' => $d['expression'], 'exemple' => $d['expression'] !== $expression->expression ? $d['exemple'] : $expression->exemple,
            'outil' => $d['outil'], 'parametres' => $d['parametres'], 'reponse' => $d['reponse'],
            'source' => 'admin', 'statut' => 'validee', 'avis_negatifs' => 0, 'valide_par' => $request->user()->id,
        ]);
        return back()->with('success', 'Expression corrigée et validée.');
    }

    /** Essaie le modèle en cours de saisie sur une question d'exemple (sans l'enregistrer). */
    public function tester(Request $request)
    {
        $request->validate(['essai' => 'required|string|max:300']);
        $d = $this->valider($request, null, false);
        $n = Comprehension::normaliser($request->input('essai'));
        $valeurs = Comprehension::variables($d['expression']) ? Comprehension::correspondre($d['expression'], $n, $request->input('essai')) : ($n === $d['expression'] ? [] : null);
        if ($valeurs === null) return response()->json(['correspond' => false]);
        $p = [];
        foreach ($d['parametres'] as $cle => $val) if (($v = Comprehension::remplacer($val, $valeurs)) !== null && $v !== '') $p[$cle] = $v;
        return response()->json(['correspond' => true, 'variables' => (object) $valeurs, 'parametres' => (object) $p,
            'reponse' => Comprehension::remplacer($d['reponse'], $valeurs), 'outil' => Outils::libelle($d['outil'])]);
    }

    public function statut(Request $request, Expression $expression)
    {
        $s = $request->validate(['statut' => ['required', Rule::in(['validee', 'rejetee', 'proposee'])]])['statut'];
        $expression->update(['statut' => $s, 'valide_par' => $request->user()->id] + ($s === 'validee' ? ['avis_negatifs' => 0] : []));
        return back()->with('success', match ($s) { 'validee' => 'Expression validée.', 'rejetee' => 'Expression rejetée : elle ne sera plus proposée.', default => 'Expression remise en attente.' });
    }

    public function destroy(Expression $expression)
    {
        $expression->delete();
        return back()->with('success', 'Expression supprimée.');
    }

    /** Ignore une question non comprise (elle est enregistrée comme rejetée et ne réapparaît plus). */
    public function ignorer(Request $request)
    {
        $q = Comprehension::normaliser((string) $request->validate(['question' => 'required|string|max:300'])['question']);
        Expression::firstOrCreate(['expression' => $q], ['exemple' => $q, 'outil' => 'recherche', 'parametres' => [], 'source' => 'admin', 'statut' => 'rejetee', 'valide_par' => $request->user()->id]);
        return back()->with('success', 'Question ignorée.');
    }

    // ── Outils ─────────────────────────────────────────────

    /**
     * Valide une expression (éventuellement avec variables {nom}) et sa résolution.
     * Les variables ne sont admises que dans les champs libres (projet, mots recherchés) et la formulation.
     */
    private function valider(Request $request, ?Expression $actuelle = null, bool $unicite = true): array
    {
        $d = $request->validate([
            'expression'   => 'required|string|max:300',
            'outil'        => ['required', Rule::in(Outils::noms())],
            'parametres'   => 'nullable|array',
            'parametres.*' => 'nullable|string|max:120',
            'reponse'      => 'nullable|string|max:300',
        ]);
        $brute = trim($d['expression']);
        $expr = str_contains($brute, '{') ? Comprehension::normaliserModele($brute) : Comprehension::normaliser($brute);
        $vars = Comprehension::variables($expr);
        $erreurs = [];
        if ($expr === '' || trim(preg_replace(Comprehension::VARIABLE, '', $expr)) === '') $erreurs['expression'] = 'La question doit contenir au moins un mot en plus des variables.';
        elseif (count($vars) !== count(array_unique($vars))) $erreurs['expression'] = 'Chaque variable ne peut apparaître qu\'une fois dans la question.';
        elseif (preg_match('/\}\s*\{/', $expr)) $erreurs['expression'] = 'Séparez deux variables par au moins un mot (ex. « {nom} du {service} »).';
        elseif ($unicite && Expression::where('expression', $expr)->when($actuelle, fn($q) => $q->whereKeyNot($actuelle->id))->exists())
            $erreurs['expression'] = 'Cette question existe déjà dans la liste des expressions.';

        // Seuls les paramètres connus de l'outil sont conservés, avec des valeurs autorisées
        $schema = collect(Outils::definitions())->firstWhere('name', $d['outil'])['input_schema']['properties'] ?? [];
        $p = [];
        foreach ($d['parametres'] ?? [] as $cle => $val) {
            $val = trim((string) $val);
            if ($val === '' || !isset($schema[$cle])) continue;
            if (isset($schema[$cle]['enum'])) { if (in_array($val, $schema[$cle]['enum'], true)) $p[$cle] = $val; continue; }
            $p[$cle] = preg_replace_callback('/\{\s*([^{}]*?)\s*\}/u', fn($m) => '{'.str_replace(' ', '_', Comprehension::normaliser($m[1])).'}', $val);
        }
        ksort($p);
        $reponse = isset($d['reponse']) && trim($d['reponse']) !== ''
            ? preg_replace_callback('/\{\s*([^{}]*?)\s*\}/u', fn($m) => '{'.str_replace(' ', '_', Comprehension::normaliser($m[1])).'}', trim($d['reponse'])) : null;

        $inconnues = array_diff(array_unique(array_merge(...array_map(fn($v) => Comprehension::variables($v), [...array_values($p), $reponse ?? '']))), $vars);
        if ($inconnues && !$erreurs) $erreurs['parametres'] = 'Variable absente de la question : {'.implode('}, {', $inconnues).'}.';
        if ($vars && !$erreurs && !array_filter($p, fn($v) => Comprehension::variables($v)))
            $erreurs['parametres'] = 'Indiquez dans quel champ de la réponse utiliser {'.implode('}, {', $vars).'} (par ex. « Mots recherchés »).';
        if ($erreurs) throw \Illuminate\Validation\ValidationException::withMessages($erreurs);

        return ['expression' => $expr, 'exemple' => mb_substr($brute, 0, 500), 'outil' => $d['outil'], 'parametres' => $p, 'reponse' => $reponse];
    }

    /** Outils et leurs paramètres, pour les formulaires. */
    private function outils(): array
    {
        return collect(Outils::definitions())->mapWithKeys(fn($o) => [$o['name'] => [
            'libelle' => Outils::libelle($o['name']),
            'parametres' => collect($o['input_schema']['properties'] ?? [])->map(fn($p) => ['enum' => $p['enum'] ?? null, 'description' => $p['description'] ?? ''])->all(),
        ]])->all();
    }
}
