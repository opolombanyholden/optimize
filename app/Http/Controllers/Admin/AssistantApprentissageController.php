<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Assistant\Expression;
use App\Models\Assistant\Message;
use App\Services\Assistant\Comprehension;
use App\Services\Assistant\Outils;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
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
        $connues = Expression::get(['expression', 'declinaisons'])->flatMap(fn($e) => $e->formes())->all();
        $nonComprises = Message::where('moteur', 'aucun')->where('created_at', '>=', now()->subDays(90))
            ->selectRaw("parametres->>'_question' as question, count(*) as n, count(distinct conversation_id) as conversations, max(created_at) as derniere")
            ->groupByRaw("parametres->>'_question'")->orderByDesc('n')->orderByDesc('derniere')->limit(60)->get()
            ->filter(fn($q) => $q->question && !in_array($q->question, $connues, true))->take(30)->values();

        return view('admin.assistant.index', [
            'statut' => $statut, 'stats' => $stats, 'compteurs' => $compteurs, 'expressions' => $expressions,
            'nonComprises' => $nonComprises, 'outils' => $this->outils(),
            'cibles' => Expression::where('statut', 'validee')->where('expression', 'not like', '%{%')->orderBy('expression')->get(['id', 'expression', 'outil']),
        ]);
    }

    /** Ajoute (ou remplace) une expression validée par un administrateur. */
    public function store(Request $request)
    {
        $d = $this->valider($request);
        $this->remplacerRejetees($d);
        Expression::updateOrCreate(['expression' => $d['expression']], [
            'declinaisons' => $d['declinaisons'], 'exemple' => $d['exemple'], 'outil' => $d['outil'], 'parametres' => $d['parametres'], 'reponse' => $d['reponse'],
            'source' => 'admin', 'statut' => 'validee', 'avis_negatifs' => 0, 'valide_par' => $request->user()->id,
        ]);
        return back()->with('success', 'Expression ajoutée : elle est désormais comprise par le moteur local.');
    }

    public function update(Request $request, Expression $expression)
    {
        $d = $this->valider($request, $expression);
        $this->remplacerRejetees($d, $expression);
        $expression->update([
            'expression' => $d['expression'], 'declinaisons' => $d['declinaisons'], 'exemple' => $d['expression'] !== $expression->expression ? $d['exemple'] : $expression->exemple,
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
        $valeurs = null; $forme = null;
        foreach ([$d['expression'], ...$d['declinaisons'] ?? []] as $f) {
            $valeurs = Comprehension::variables($f) ? Comprehension::correspondre($f, $n, $request->input('essai')) : ($n === $f ? [] : null);
            if ($valeurs !== null) { $forme = $f; break; }
        }
        if ($valeurs === null) return response()->json(['correspond' => false]);
        $p = [];
        foreach ($d['parametres'] as $cle => $val) if (($v = Comprehension::remplacer($val, $valeurs)) !== null && $v !== '') $p[$cle] = $v;
        return response()->json(['correspond' => true, 'variables' => (object) $valeurs, 'parametres' => (object) $p,
            'reponse' => Comprehension::remplacer($d['reponse'], $valeurs), 'outil' => Outils::libelle($d['outil']), 'forme' => $forme !== $d['expression'] ? $forme : null]);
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

    /** Ajoute une question (non comprise, en général) comme déclinaison d'une expression existante. */
    public function declinaison(Request $request, Expression $expression)
    {
        $q = Comprehension::normaliser((string) $request->validate(['question' => 'required|string|max:300'])['question']);
        abort_if($q === '' || Comprehension::variables($expression->expression), 422, 'Une question sans variable ne peut pas décliner un modèle à variables : corrigez le modèle.');
        $autre = Expression::whereKeyNot($expression->id)->where(fn($w) => $w->where('expression', $q)->orWhereJsonContains('declinaisons', $q))->first();
        if ($autre && $autre->statut !== 'rejetee') return back()->withErrors(['question' => '« '.$q.' » appartient déjà à l\'expression « '.$autre->expression.' ».'], 'rattacher');
        $autre?->delete();   // une question ignorée peut finalement être rattachée
        if (!in_array($q, $expression->formes(), true)) $expression->update(['declinaisons' => [...($expression->declinaisons ?? []), $q]]);
        return back()->with('success', '« '.$q.' » est désormais comprise comme « '.$expression->expression.' ».');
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
            'declinaisons' => 'nullable|string|max:6000',
        ]);
        $brute = trim($d['expression']);
        $expr = str_contains($brute, '{') ? Comprehension::normaliserModele($brute) : Comprehension::normaliser($brute);
        $vars = Comprehension::variables($expr);
        $erreurs = [];
        if ($expr === '' || trim(preg_replace(Comprehension::VARIABLE, '', $expr)) === '') $erreurs['expression'] = 'La question doit contenir au moins un mot en plus des variables.';
        elseif (count($vars) !== count(array_unique($vars))) $erreurs['expression'] = 'Chaque variable ne peut apparaître qu\'une fois dans la question.';
        elseif (preg_match('/\}\s*\{/', $expr)) $erreurs['expression'] = 'Séparez deux variables par au moins un mot (ex. « {nom} du {service} »).';

        // Déclinaisons : une par ligne, mêmes variables que la question principale
        $declinaisons = [];
        foreach (preg_split('/\R/u', (string) ($d['declinaisons'] ?? '')) as $ligne) {
            $ligne = trim($ligne);
            if ($ligne === '') continue;
            $f = str_contains($ligne, '{') ? Comprehension::normaliserModele($ligne) : Comprehension::normaliser($ligne);
            if ($f === '' || $f === $expr || in_array($f, $declinaisons, true)) continue;
            $fv = Comprehension::variables($f); sort($fv); $ev = $vars; sort($ev);
            if (!$erreurs && $fv !== $ev) $erreurs['declinaisons'] = '« '.$ligne.' » doit contenir les mêmes variables que la question'.($vars ? ' ({'.implode('}, {', $vars).'})' : ' (aucune)').'.';
            if (!$erreurs && trim(preg_replace(Comprehension::VARIABLE, '', $f)) === '') $erreurs['declinaisons'] = '« '.$ligne.' » doit contenir au moins un mot en plus des variables.';
            $declinaisons[] = $f;
        }
        if (count($declinaisons) > 30 && !$erreurs) $erreurs['declinaisons'] = '30 déclinaisons au maximum.';

        // Chaque formulation ne peut appartenir qu'à une seule expression
        if ($unicite && !$erreurs) {
            $formes = [$expr, ...$declinaisons];
            $conflit = Expression::when($actuelle, fn($q) => $q->whereKeyNot($actuelle->id))->where('statut', '!=', 'rejetee')
                ->where(function ($q) use ($formes) {
                    $q->whereIn('expression', $formes);
                    foreach ($formes as $f) $q->orWhereJsonContains('declinaisons', $f);
                })->first();
            if ($conflit) {
                $doublon = collect($formes)->first(fn($f) => in_array($f, $conflit->formes(), true));
                $erreurs[$doublon === $expr ? 'expression' : 'declinaisons'] = '« '.$doublon.' » appartient déjà à l\'expression « '.$conflit->expression.' ».';
            }
        }

        // Seuls les paramètres connus de l'outil sont conservés, avec des valeurs autorisées
        $schema = collect(Outils::definitions())->firstWhere('name', $d['outil'])['input_schema']['properties'] ?? [];
        $p = [];
        foreach ($d['parametres'] ?? [] as $cle => $val) {
            $val = trim((string) $val);
            if ($val === '' || !isset($schema[$cle])) continue;
            if ($cle === 'champs') { if (($v = Outils::champsValides($d['outil'], $val)) !== '') $p[$cle] = $v; continue; }
            if (isset($schema[$cle]['enum'])) { if (in_array($val, $schema[$cle]['enum'], true)) $p[$cle] = $val; continue; }
            $p[$cle] = preg_replace_callback('/\{\s*([^{}]*?)\s*\}/u', fn($m) => '{'.str_replace(' ', '_', Comprehension::normaliser($m[1])).'}', $val);
        }
        ksort($p);
        $reponse = isset($d['reponse']) && trim($d['reponse']) !== ''
            ? preg_replace_callback('/\{\s*([^{}]*?)\s*\}/u', fn($m) => '{'.str_replace(' ', '_', Comprehension::normaliser($m[1])).'}', trim($d['reponse'])) : null;

        // Champ libre : la variable désigne la valeur cherchée, pas les colonnes où chercher
        foreach ($p as $cle => $val) {
            if ($cle === 'champs' || isset($schema[$cle]['enum']) || !($vv = Comprehension::variables($val)) || $erreurs) continue;
            $reste = array_intersect(explode(' ', Comprehension::normaliser(preg_replace(Comprehension::VARIABLE, ' ', $val))),
                ['dans', 'nom', 'noms', 'prenom', 'prenoms', 'email', 'mail', 'poste', 'colonne', 'colonnes', 'champ', 'champs', 'titre']);
            if (count($vv) !== count(array_unique($vv)) || $reste)
                $erreurs['parametres'] = 'Dans « '.(['recherche' => 'Mots recherchés', 'projet' => 'Projet'][$cle] ?? $cle).' », écrivez seulement {'.$vv[0].'} : '
                    .(Outils::champs($d['outil']) ? 'pour choisir où chercher (nom, prénoms, email…), cochez les champs dans « Chercher dans ».' : 'tous les mots saisis doivent être trouvés.');
        }

        $inconnues = array_diff(array_unique(array_merge(...array_map(fn($v) => Comprehension::variables($v), [...array_values($p), $reponse ?? '']))), $vars);
        if ($inconnues && !$erreurs) $erreurs['parametres'] = 'Variable absente de la question : {'.implode('}, {', $inconnues).'}.';
        if ($vars && !$erreurs && !array_filter($p, fn($v) => Comprehension::variables($v)))
            $erreurs['parametres'] = 'Indiquez dans quel champ de la réponse utiliser {'.implode('}, {', $vars).'} (par ex. « Mots recherchés »).';
        if ($erreurs) throw \Illuminate\Validation\ValidationException::withMessages($erreurs);

        return ['expression' => $expr, 'declinaisons' => $declinaisons ?: null, 'exemple' => mb_substr($brute, 0, 500), 'outil' => $d['outil'], 'parametres' => $p, 'reponse' => $reponse];
    }

    /** Les questions rejetées ou ignorées reprises dans une expression sont remplacées par celle-ci. */
    private function remplacerRejetees(array $d, ?Expression $actuelle = null): void
    {
        $formes = [$d['expression'], ...($d['declinaisons'] ?? [])];
        Expression::where('statut', 'rejetee')->whereIn('expression', $formes)
            ->when($actuelle, fn($q) => $q->whereKeyNot($actuelle->id))->delete();
    }

    /** Outils et leurs paramètres, pour les formulaires. */
    private function outils(): array
    {
        return collect(Outils::definitions())->mapWithKeys(fn($o) => [$o['name'] => [
            'libelle' => Outils::libelle($o['name']),
            'parametres' => collect($o['input_schema']['properties'] ?? [])->map(fn($p) => ['enum' => $p['enum'] ?? null, 'description' => $p['description'] ?? ''])->all(),
            'champs' => Outils::champs($o['name']),
        ]])->all();
    }
}
