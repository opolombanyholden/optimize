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
        $d = $this->valider($request, true);
        $expr = Comprehension::normaliser($d['expression']);
        abort_if($expr === '', 422, 'Expression vide.');
        Expression::updateOrCreate(['expression' => $expr], [
            'exemple' => $d['expression'], 'outil' => $d['outil'], 'parametres' => $d['parametres'],
            'source' => 'admin', 'statut' => 'validee', 'avis_negatifs' => 0, 'valide_par' => $request->user()->id,
        ]);
        return back()->with('success', 'Expression ajoutée : elle est désormais comprise par le moteur local.');
    }

    public function update(Request $request, Expression $expression)
    {
        $d = $this->valider($request, false);
        $expression->update(['outil' => $d['outil'], 'parametres' => $d['parametres'], 'source' => 'admin', 'statut' => 'validee', 'avis_negatifs' => 0, 'valide_par' => $request->user()->id]);
        return back()->with('success', 'Expression corrigée et validée.');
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

    private function valider(Request $request, bool $avecExpression): array
    {
        $d = $request->validate(array_filter([
            'expression' => $avecExpression ? 'required|string|max:300' : null,
            'outil'      => ['required', Rule::in(Outils::noms())],
            'parametres' => 'nullable|array',
            'parametres.*' => 'nullable|string|max:120',
        ]));
        // Seuls les paramètres connus de l'outil sont conservés, avec des valeurs autorisées
        $schema = collect(Outils::definitions())->firstWhere('name', $d['outil'])['input_schema']['properties'] ?? [];
        $p = [];
        foreach ($d['parametres'] ?? [] as $cle => $val) {
            if ($val === null || $val === '' || !isset($schema[$cle])) continue;
            if (isset($schema[$cle]['enum']) && !in_array($val, $schema[$cle]['enum'], true)) continue;
            $p[$cle] = $val;
        }
        ksort($p);
        $d['parametres'] = $p;
        return $d;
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
