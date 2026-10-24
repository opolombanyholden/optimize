<?php

namespace App\Services;

use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Implication des utilisateurs : score mensuel (assiduité + contributions, barème config/engagement.php),
 * classement, badges automatiques. Les contributions sont comptées dans les tables métier (rien à saisir).
 */
class Engagement
{
    /** Contributions comptées : clé du barème => [table, colonne de l'auteur, colonne de date, condition SQL]. */
    private const SOURCES = [
        'annonce'         => ['intranet_annonces', 'created_by', 'created_at', null],
        'actualite'       => ['intranet_news', 'created_by', 'created_at', null],
        'publication'     => ['social_posts', 'created_by', 'created_at', null],
        'commentaire'     => ['intranet_commentaires', 'user_id', 'created_at', null],
        'evenement'       => ['intranet_evenements', 'created_by', 'created_at', null],
        'rapport'         => ['intranet_rapports', 'created_by', 'created_at', null],
        'document'        => [['intranet_ressources', 'intranet_archives', 'intranet_media'], 'created_by', 'created_at', null],
        'wiki'            => ['intranet_wiki_articles', 'created_by', 'created_at', null],
        'courrier_traite' => ['intranet_courriers', 'traite_par', 'traite_le', null],
        'contact'         => ['intranet_contacts', 'created_by', 'created_at', null],
    ];

    public const LIBELLES = [
        'jours' => 'Jours actifs', 'consultation' => 'Consultation', 'annonce' => 'Annonces', 'actualite' => 'Actualités',
        'publication' => 'Publications', 'commentaire' => 'Commentaires', 'evenement' => 'Événements', 'rapport' => 'Comptes rendus / rapports',
        'document' => 'Documents', 'wiki' => 'Articles wiki', 'courrier_traite' => 'Courriers traités', 'contact' => 'Contacts CRM', 'tache_terminee' => 'Tâches terminées',
    ];

    /** Bornes d'un mois « AAAA-MM » (mois en cours par défaut). */
    public static function mois(?string $mois = null): array
    {
        $d = $mois && preg_match('/^\d{4}-\d{2}$/', $mois) ? Carbon::createFromFormat('Y-m-d', $mois.'-01')->startOfMonth() : now()->startOfMonth();
        return [$d, $d->copy()->endOfMonth(), $d->format('Y-m')];
    }

    /**
     * Classement d'une période : une ligne par utilisateur actif ayant au moins un point.
     * @return Collection<int, array{user_id:int, points:int, jours:int, pages:int, minutes:int, detail:array, rang:int}>
     */
    public static function classement(Carbon $debut, Carbon $fin): Collection
    {
        // Un challenge couvre ce mois : son score (barème plafonné) remplace le score d'implication
        if ($c = self::challengeDuMois($debut->format('Y-m'))) {
            return \App\Services\Challenge\Classement::mois($c, $debut->format('Y-m'))
                ->map(fn($l) => $l + ['contributions' => (int) ($l['detail']['contribution'] ?? 0), 'pages' => 0, 'minutes' => 0]);
        }
        $cle = 'engagement:'.$debut->toDateString().':'.$fin->toDateString().':'.\App\Support\Ineligibles::version();
        $duree = $fin->isPast() ? now()->addDay() : now()->addMinutes(10);
        return Cache::remember($cle, $duree, fn() => self::calculer($debut, $fin));
    }

    /** Challenge dont l'une des semaines tombe dans ce mois (AAAA-MM). */
    public static function challengeDuMois(string $periode): ?\App\Models\Challenge\Challenge
    {
        static $memo = [];
        if (array_key_exists($periode, $memo)) return $memo[$periode];
        $debut = Carbon::createFromFormat('Y-m-d', $periode.'-01');
        $c = \App\Models\Challenge\Challenge::where('actif', true)->whereDate('debut', '<=', $debut->copy()->endOfMonth())
            ->whereDate('fin', '>=', $debut->copy()->startOfMonth()->subDays(6))->orderByDesc('debut')->first();
        return $memo[$periode] = ($c && $c->semainesDuMois($periode)) ? $c : null;
    }

    private static function calculer(Carbon $debut, Carbon $fin): Collection
    {
        $p = config('engagement.points');
        $lignes = [];
        $ajouter = function ($userId, string $cle, int $nombre) use (&$lignes) {
            if (!$userId || $nombre <= 0) return;
            $lignes[$userId]['detail'][$cle] = ($lignes[$userId]['detail'][$cle] ?? 0) + $nombre;
        };

        // Assiduité et consultation (activité par jour)
        $act = DB::table('activites_jours')->whereBetween('jour', [$debut->toDateString(), $fin->toDateString()])
            ->groupBy('user_id')
            ->selectRaw('user_id, count(*) filter (where pages > 0) as jours, sum(pages) as pages, sum(minutes) as minutes,
                         sum(least(floor(pages / ?), ?)) as pts_consultation', [max(1, $p['pages_par_point']), $p['pages_max_jour']])
            ->get();
        foreach ($act as $a) {
            $ajouter($a->user_id, 'jours', (int) $a->jours);
            $ajouter($a->user_id, 'consultation', (int) $a->pts_consultation);
            $lignes[$a->user_id]['pages'] = (int) $a->pages;
            $lignes[$a->user_id]['minutes'] = (int) $a->minutes;
        }

        // Contributions
        foreach (self::SOURCES as $cle => [$tables, $colUser, $colDate]) {
            foreach ((array) $tables as $table) {
                $q = DB::table($table)->whereBetween($colDate, [$debut, $fin])->whereNotNull($colUser);
                if (\Illuminate\Support\Facades\Schema::hasColumn($table, 'deleted_at')) $q->whereNull('deleted_at');
                foreach ($q->groupBy($colUser)->selectRaw("{$colUser} as u, count(*) as n")->get() as $r) $ajouter($r->u, $cle, (int) $r->n);
            }
        }
        // Tâches terminées dans la période : créditées aux assignés et au responsable
        $termine = DB::table('intranet_statuts')->whereRaw("lower(libelle) like 'termin%'")->value('id');
        if ($termine) {
            $taches = DB::table('intranet_taches')->where('statut_id', $termine)->whereNull('deleted_at')->whereBetween('updated_at', [$debut, $fin])->get(['id', 'responsable_id']);
            $assignes = DB::table('intranet_tache_user')->whereIn('tache_id', $taches->pluck('id'))->get()->groupBy('tache_id');
            foreach ($taches as $t) {
                $ids = collect($assignes->get($t->id, []))->pluck('user_id')->push($t->responsable_id)->filter()->unique();
                foreach ($ids as $u) $ajouter($u, 'tache_terminee', 1);
            }
        }

        $actifs = User::query()->withoutGlobalScopes()->where('statut', 1)->whereIn('id', array_keys($lignes))->pluck('id')->flip();
        $exclus = \App\Support\Ineligibles::ids();   // inéligibles aux récompenses : hors classement et badges
        $res = collect($lignes)->filter(fn($l, $u) => isset($actifs[$u]) && !isset($exclus[(int) $u]))->map(function ($l, $u) use ($p) {
            $detail = $l['detail'] ?? [];
            $pts = 0;
            foreach ($detail as $cle => $n) {
                $pts += match ($cle) { 'jours' => $n * $p['jour_actif'], 'consultation' => $n, default => $n * ($p[$cle] ?? 0) };
            }
            $contrib = $pts - ($detail['jours'] ?? 0) * $p['jour_actif'] - ($detail['consultation'] ?? 0);
            return ['user_id' => (int) $u, 'points' => $pts, 'contributions' => $contrib, 'jours' => $detail['jours'] ?? 0,
                    'pages' => $l['pages'] ?? 0, 'minutes' => $l['minutes'] ?? 0, 'detail' => $detail];
        })->filter(fn($l) => $l['points'] > 0)->sortByDesc('points')->values();

        // Rang (ex æquo au même rang)
        $rang = 0; $precedent = null;
        return $res->map(function ($l, $i) use (&$rang, &$precedent) {
            if ($l['points'] !== $precedent) { $rang = $i + 1; $precedent = $l['points']; }
            return $l + ['rang' => $rang];
        });
    }

    /**
     * Badges du mois écoulé, attribués une seule fois (à la première consultation du classement du mois suivant).
     * Les lauréats sont prévenus.
     */
    public static function attribuerBadges(string $mois): int
    {
        [$debut, $fin, $periode] = self::mois($mois);
        if (!$fin->isPast()) return 0;
        return Cache::lock('badges:'.$periode, 30)->get(function () use ($debut, $fin, $periode) {
            if (Cache::get('badges-faits:'.$periode)) return 0;
            $b = config('engagement.badges');
            $n = 0;
            foreach (self::classement($debut, $fin) as $l) {
                $gagnes = [];
                $ch = array_key_exists('interne', $l);   // ligne du challenge : seuils adaptés au barème plafonné
                if ($l['rang'] && $l['rang'] <= 3) $gagnes['top3'] = $b['top3'][0].' ('.$l['rang'].($l['rang'] === 1 ? 'er' : 'e').')';
                if ($l['jours'] >= ($ch ? $b['assidu']['jours_challenge'] : $b['assidu']['jours'])) $gagnes['assidu'] = $b['assidu'][0];
                if (!$ch && ($l['detail']['rapport'] ?? 0) >= $b['plume']['rapports']) $gagnes['plume'] = $b['plume'][0];
                if ($ch ? $l['interne'] >= $b['moteur']['interne_challenge'] : $l['contributions'] >= $b['moteur']['contributions']) $gagnes['moteur'] = $b['moteur'][0];
                if ($ch && $l['externe'] >= $b['ambassadeur']['externe_challenge']) $gagnes['ambassadeur'] = $b['ambassadeur'][0];
                foreach ($gagnes as $code => $titre) {
                    $cree = DB::table('recompenses')->insertOrIgnore([
                        'user_id' => $l['user_id'], 'type' => 'badge', 'code' => $code, 'titre' => $titre, 'icone' => $b[$code][1],
                        'periode' => $periode, 'motif' => self::nomMois($periode), 'created_at' => now(), 'updated_at' => now(),
                    ]);
                    if ($cree) {
                        $n++;
                        Notifier::envoyer([$l['user_id']], 'contenus', [
                            'titre' => 'Nouveau badge : '.$titre, 'corps' => 'Bravo pour votre implication en '.self::nomMois($periode).' !',
                            'url' => route('social.classement', ['mois' => $periode]), 'icone' => $b[$code][1], 'systeme' => true,
                        ]);
                    }
                }
            }
            Cache::forever('badges-faits:'.$periode, true);
            return $n;
        }) ?? 0;
    }

    public static function nomMois(string $periode): string
    {
        return ucfirst(Carbon::createFromFormat('Y-m-d', $periode.'-01')->translatedFormat('F Y'));
    }

    /** Position d'un utilisateur dans le classement (null s'il n'a aucun point). */
    public static function position(Collection $classement, int $userId): ?array
    {
        return $classement->firstWhere('user_id', $userId);
    }
}
