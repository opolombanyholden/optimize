<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Social\Post;
use App\Models\User;
use App\Services\Engagement;
use App\Services\Notifier;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** Administration : utilisation de la plateforme (connexions, activité) et gifts aux plus actifs. */
class ActiviteController extends Controller
{
    public const ICONES_GIFT = ['fa-gift' => 'Cadeau', 'fa-trophy' => 'Trophée', 'fa-medal' => 'Médaille', 'fa-star' => 'Étoile', 'fa-crown' => 'Couronne', 'fa-mug-hot' => 'Pause offerte'];

    public function index(Request $request)
    {
        $jours = in_array((int) $request->query('jours'), [7, 30, 90], true) ? (int) $request->query('jours') : 30;
        $depuis = today()->subDays($jours - 1);
        $comptes = User::query()->withoutGlobalScopes()->where('statut', 1)->count();
        $actifsSur = fn(int $n) => DB::table('activites_jours')->where('jour', '>=', today()->subDays($n - 1))->where('pages', '>', 0)->distinct()->count('user_id');

        $kpi = [
            'comptes' => $comptes,
            'aujourdhui' => $actifsSur(1), 'semaine' => $actifsSur(7), 'mois' => $actifsSur(30),
            'connexions' => DB::table('journal_connexions')->where('created_at', '>=', $depuis)->count(),
            'minutes' => (int) round(DB::table('activites_jours')->where('jour', '>=', $depuis)->where('pages', '>', 0)->avg('minutes') ?? 0),
        ];
        $kpi['adoption'] = $comptes ? round($kpi['mois'] / $comptes * 100) : 0;

        // Par jour : utilisateurs actifs et connexions
        $parJour = DB::table('activites_jours')->where('jour', '>=', $depuis)->where('pages', '>', 0)->groupBy('jour')->selectRaw('jour, count(distinct user_id) n')->pluck('n', 'jour');
        $cnxJour = DB::table('journal_connexions')->where('created_at', '>=', $depuis)->groupByRaw('date(created_at)')->selectRaw('date(created_at) j, count(*) n')->pluck('n', 'j');
        $serie = collect(range(0, $jours - 1))->map(fn($i) => ($d = $depuis->copy()->addDays($i)->toDateString()) ? ['jour' => $d, 'actifs' => (int) ($parJour[$d] ?? 0), 'connexions' => (int) ($cnxJour[$d] ?? 0)] : null);
        $parHeure = DB::table('journal_connexions')->where('created_at', '>=', $depuis)->groupByRaw('extract(hour from created_at)')->selectRaw('extract(hour from created_at)::int h, count(*) n')->pluck('n', 'h');
        $appareils = DB::table('journal_connexions')->where('created_at', '>=', $depuis)->whereNotNull('appareil')->groupBy('appareil')->selectRaw('appareil, count(*) n')->orderByDesc('n')->limit(6)->get();

        // Par utilisateur
        $q = trim((string) $request->query('q', ''));
        $act = DB::table('activites_jours')->where('jour', '>=', $depuis)->groupBy('user_id')
            ->selectRaw('user_id, count(*) filter (where pages > 0) jours, sum(pages) pages, sum(minutes) minutes, max(coalesce(derniere_activite, jour::timestamp)) derniere')->get()->keyBy('user_id');
        $cnx = DB::table('journal_connexions')->groupBy('user_id')->selectRaw('user_id, max(created_at) derniere, count(*) filter (where created_at >= ?) n', [$depuis])->get()->keyBy('user_id');
        [$d0, $f0] = Engagement::mois();
        $points = Engagement::classement($d0, $f0)->keyBy('user_id');
        $tri = in_array($request->query('tri'), ['points', 'jours', 'minutes', 'derniere', 'nom'], true) ? $request->query('tri') : 'points';
        $utilisateurs = User::query()->withoutGlobalScopes()->where('statut', 1)
            ->when($q !== '', fn($w) => $w->where(fn($x) => $x->where('name', 'ilike', "%{$q}%")->orWhere('prenoms', 'ilike', "%{$q}%")->orWhere('email', 'ilike', "%{$q}%")))
            ->get(['id', 'name', 'prenoms', 'email', 'poste', 'last_seen_at'])
            ->map(function (User $u) use ($act, $cnx, $points) {
                $a = $act[$u->id] ?? null; $c = $cnx[$u->id] ?? null;
                $u->jours = (int) ($a->jours ?? 0); $u->pages = (int) ($a->pages ?? 0); $u->minutes = (int) ($a->minutes ?? 0);
                $u->connexions = (int) ($c->n ?? 0);
                $u->derniere = collect([$c->derniere ?? null, $a->derniere ?? null, $u->last_seen_at])->filter()->map(fn($v) => \Carbon\Carbon::parse($v))->max();
                $u->points = $points[$u->id]['points'] ?? 0;
                return $u;
            });
        $utilisateurs = (match ($tri) {
            'nom' => $utilisateurs->sortBy(fn($u) => mb_strtolower($u->prenoms.' '.$u->name)),
            'derniere' => $utilisateurs->sortByDesc(fn($u) => $u->derniere?->timestamp ?? 0),
            default => $utilisateurs->sortByDesc($tri),
        })->values();
        $inactifs = $utilisateurs->filter(fn($u) => !$u->derniere || $u->derniere->lt(now()->subDays(30)))->count();
        $gifts = DB::table('recompenses as r')->join('users as u', 'u.id', '=', 'r.user_id')->where('r.type', 'gift')->orderByDesc('r.created_at')->limit(15)->get(['r.*', 'u.name', 'u.prenoms']);

        return view('admin.activite.index', compact('jours', 'kpi', 'serie', 'parHeure', 'appareils', 'utilisateurs', 'inactifs', 'tri', 'q', 'gifts'));
    }

    /** Décerne un gift ; annoncé dans le fil du Réseau social si demandé. */
    public function gift(Request $request)
    {
        $d = $request->validate([
            'user_id' => 'required|integer|exists:users,id',
            'titre' => 'required|string|max:150',
            'motif' => 'nullable|string|max:1000',
            'icone' => 'required|in:'.implode(',', array_keys(self::ICONES_GIFT)),
            'periode' => ['nullable', 'regex:/^\d{4}-\d{2}$/'],
            'annoncer' => 'nullable|boolean',
        ]);
        $laureat = User::query()->withoutGlobalScopes()->findOrFail($d['user_id']);
        $nom = trim($laureat->prenoms.' '.$laureat->name);
        $periode = $d['periode'] ?? now()->format('Y-m');
        $postId = null;
        if ($request->boolean('annoncer')) {
            $post = Post::create(['contenu' => '<p>🎁 Félicitations à <strong>'.e($nom).'</strong> : '.e($d['titre']).'.</p>'
                .($d['motif'] ? '<p>'.e($d['motif']).'</p>' : '').'<p>Merci pour votre implication sur la plateforme en '.e(Engagement::nomMois($periode)).' !</p>', 'created_by' => $request->user()->id]);
            $post->publier('public');
            $postId = $post->id;
        }
        DB::table('recompenses')->insert([
            'user_id' => $laureat->id, 'type' => 'gift', 'titre' => $d['titre'], 'motif' => $d['motif'] ?? null, 'icone' => $d['icone'],
            'periode' => $periode, 'decernee_par' => $request->user()->id, 'post_id' => $postId, 'created_at' => now(), 'updated_at' => now(),
        ]);
        Notifier::envoyer([$laureat->id], 'contenus', [
            'titre' => 'Vous recevez un gift : '.$d['titre'], 'corps' => (string) ($d['motif'] ?? 'Merci pour votre implication sur la plateforme !'),
            'url' => route('social.classement', ['mois' => $periode]), 'icone' => $d['icone'],
        ]);
        activity('engagement')->causedBy($request->user())->performedOn($laureat)->withProperties($d)->log('Gift décerné');
        return back()->with('success', "Gift décerné à {$nom}".($postId ? ' et annoncé dans le fil du Réseau social.' : '.'));
    }

    public function supprimerGift(Request $request, int $id)
    {
        $g = DB::table('recompenses')->where('id', $id)->where('type', 'gift')->first();
        abort_unless($g, 404);
        DB::table('recompenses')->where('id', $id)->delete();
        if ($g->post_id) Post::find($g->post_id)?->delete();
        return back()->with('success', 'Gift retiré.');
    }
}
