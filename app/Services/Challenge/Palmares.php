<?php

namespace App\Services\Challenge;

use App\Models\Challenge\Challenge;
use App\Models\Challenge\Palmares as PalmaresModele;
use App\Models\User;
use App\Services\Notifier;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Palmarès mensuel : prix attribués dans l'ordre du barème (montant décroissant), une seule dotation
 * par agent — un agent déjà primé laisse le prix au suivant éligible. Tirage au sort parmi les agents
 * ayant atteint le seuil interne sur assez de semaines. Publication provisoire, contestation pendant
 * quelques jours ouvrés, puis validation définitive par la commission.
 */
class Palmares
{
    /** Calcule les prix d'un mois ; le tirage déjà fait est conservé pour les tirés encore éligibles. */
    public static function calculer(Challenge $c, string $periode, ?array $tirageExistant = null): array
    {
        $cl = Classement::calculer($c, $c->semainesDuMois($periode));
        $primes = [];
        $lignes = [];
        $candidats = [
            'general'     => $cl->filter(fn($l) => $l['total'] > 0)->sortBy([['total', 'desc'], ['interne', 'desc']])->values(),
            'interne'     => $cl->filter(fn($l) => $l['interne'] > 0)->sortBy([['interne', 'desc'], ['total', 'desc']])->values(),
            'externe'     => $cl->filter(fn($l) => $l['ambassadeur'] && $l['externe'] > 0)->sortBy([['externe', 'desc'], ['total', 'desc']])->values(),
            'progression' => $cl->filter(fn($l) => ($l['progression'] ?? 0) > 0)->sortBy([['progression', 'desc'], ['total', 'desc']])->values(),
        ];
        $eligiblesTirage = self::eligiblesTirage($c, $cl);
        $tirage = ['eligibles' => $eligiblesTirage->all(), 'tires' => [], 'le' => $tirageExistant['le'] ?? now()->toIso8601String()];

        foreach ($c->prix as $p) {
            $gagnant = null;
            if ($p['classement'] === 'tirage') {
                $restants = $eligiblesTirage->reject(fn($u) => isset($primes[$u]))->values();
                $deja = collect($tirageExistant['tires'] ?? [])->first(fn($u) => $restants->contains($u) && !in_array($u, $tirage['tires'], true));
                $gagnant = $deja ?? ($restants->isNotEmpty() ? $restants[random_int(0, $restants->count() - 1)] : null);
                if ($gagnant) $tirage['tires'][] = $gagnant;
            } else {
                // Le n-ième prix d'un classement revient au n-ième agent non encore primé de ce classement
                $libres = $candidats[$p['classement']]->reject(fn($l) => isset($primes[$l['user_id']]))->values();
                $gagnant = $libres[0]['user_id'] ?? null;
            }
            $l = $gagnant ? $cl->firstWhere('user_id', $gagnant) : null;
            $lignes[] = [
                'code' => $p['code'], 'libelle' => $p['libelle'], 'montant' => (int) $p['montant'], 'classement' => $p['classement'],
                'user_id' => $gagnant, 'total' => $l['total'] ?? null, 'interne' => $l['interne'] ?? null, 'externe' => $l['externe'] ?? null,
                'progression' => $l['progression'] ?? null,
            ];
            if ($gagnant) $primes[$gagnant] = true;
        }
        return [$lignes, $tirage];
    }

    /** Éligibles au tirage : au moins N points internes sur au moins M semaines du mois. */
    public static function eligiblesTirage(Challenge $c, Collection $classement): Collection
    {
        $seuil = (int) $c->regle('tirage_points_internes');
        $nb = (int) $c->regle('tirage_semaines');
        return $classement->filter(fn($l) => collect($l['semaines'])->filter(fn($s) => $s['interne'] >= $seuil)->count() >= $nb)
            ->pluck('user_id')->values();
    }

    /** Publie (ou recalcule) le palmarès provisoire et prévient les participants. */
    public static function publier(Challenge $c, string $periode): PalmaresModele
    {
        $existant = PalmaresModele::where('challenge_id', $c->id)->where('periode', $periode)->first();
        abort_if($existant?->statut === 'definitif', 422, 'Ce palmarès est déjà définitif.');
        [$lignes, $tirage] = self::calculer($c, $periode, $existant?->tirage);
        $premiere = !$existant;
        $p = PalmaresModele::updateOrCreate(['challenge_id' => $c->id, 'periode' => $periode], [
            'statut' => 'provisoire', 'lignes' => $lignes, 'tirage' => $tirage,
            'publie_le' => $existant?->publie_le ?? now(),
            'contestation_jusqu_au' => $existant?->contestation_jusqu_au ?? self::joursOuvres(now(), (int) $c->regle('contestation_jours_ouvres')),
        ]);
        if ($premiere) {
            $mois = self::nomMois($periode);
            $participants = DB::table('challenge_points')->where('challenge_id', $c->id)->distinct()->pluck('user_id');
            Notifier::envoyer($participants, 'contenus', [
                'titre' => "Palmarès provisoire de {$mois}",
                'corps' => 'Le classement du mois est publié. Vous pouvez le contester jusqu\'au '.$p->contestation_jusqu_au->translatedFormat('l j F à H\hi').'.',
                'url' => route('challenge.index', ['mois' => $periode]), 'icone' => 'fa-trophy', 'systeme' => true,
            ]);
        }
        return $p;
    }

    /** Validation définitive par la commission : dotations enregistrées et lauréats prévenus. */
    public static function valider(PalmaresModele $p, User $par): void
    {
        abort_if($p->statut === 'definitif', 422, 'Ce palmarès est déjà définitif.');
        abort_if($p->contestations()->where('statut', 'ouverte')->exists(), 422, 'Des contestations sont encore ouvertes : traitez-les avant de valider.');
        abort_if($p->contestation_jusqu_au && now()->lt($p->contestation_jusqu_au), 422, 'Le délai de contestation court jusqu\'au '.$p->contestation_jusqu_au->translatedFormat('j F à H\hi').'.');
        $mois = self::nomMois($p->periode);
        DB::transaction(function () use ($p, $par, $mois) {
            $p->update(['statut' => 'definitif', 'valide_le' => now(), 'valide_par' => $par->id]);
            foreach ($p->lignes as $l) {
                if (!$l['user_id']) continue;
                DB::table('recompenses')->insert([
                    'user_id' => $l['user_id'], 'type' => 'gift', 'code' => 'challenge-'.$l['code'], 'titre' => $l['libelle'],
                    'motif' => "{$p->challenge->nom} — {$mois} — ".number_format($l['montant'], 0, ',', ' ').' FCFA', 'icone' => 'fa-gift',
                    'periode' => $p->periode, 'decernee_par' => $par->id, 'created_at' => now(), 'updated_at' => now(),
                ]);
                Notifier::envoyer([$l['user_id']], 'contenus', [
                    'titre' => 'Félicitations : '.$l['libelle'], 'corps' => "{$p->challenge->nom}, {$mois} : ".number_format($l['montant'], 0, ',', ' ').' FCFA.',
                    'url' => route('challenge.index', ['mois' => $p->periode]), 'icone' => 'fa-gift', 'systeme' => true,
                ]);
            }
        });
    }

    /** Date + n jours ouvrés (lundi-vendredi), à 23h59. */
    public static function joursOuvres(Carbon $depuis, int $n): Carbon
    {
        $d = $depuis->copy();
        while ($n > 0) { $d->addDay(); if (!$d->isWeekend()) $n--; }
        return $d->endOfDay();
    }

    public static function nomMois(string $periode): string
    {
        return ucfirst(Carbon::createFromFormat('Y-m-d', $periode.'-01')->translatedFormat('F Y'));
    }

    /**
     * Classement par entité : moyenne des scores rapportée aux agents éligibles (comptes actifs
     * rattachés à l'entité, entité principale de préférence).
     */
    public static function parEntite(Collection $classement): Collection
    {
        $rattachements = DB::table('organisation_user as ou')->join('users as u', 'u.id', '=', 'ou.user_id')
            ->join('organisations as o', 'o.id', '=', 'ou.organisation_id')
            ->where('u.statut', 1)->whereNull('u.deleted_at')->whereNull('o.deleted_at')->whereNull('ou.date_depart')
            ->orderByDesc('ou.est_principal')->get(['ou.user_id', 'ou.organisation_id', 'o.label as nom']);
        $entiteDe = [];
        $exclus = \App\Support\Ineligibles::ids();   // inéligibles : hors effectif, pour ne pas fausser la moyenne
        foreach ($rattachements as $r) if (!isset($exclus[(int) $r->user_id])) $entiteDe[$r->user_id] ??= [$r->organisation_id, $r->nom];
        $scores = $classement->keyBy('user_id');
        $parEntite = [];
        foreach ($entiteDe as $u => [$id, $nom]) {
            $parEntite[$id] ??= ['organisation_id' => $id, 'nom' => $nom, 'effectif' => 0, 'participants' => 0, 'total' => 0];
            $parEntite[$id]['effectif']++;
            if ($s = $scores->get($u)) { $parEntite[$id]['participants']++; $parEntite[$id]['total'] += $s['total']; }
        }
        $res = collect($parEntite)->map(fn($e) => $e + [
            'moyenne' => $e['effectif'] ? round($e['total'] / $e['effectif'], 1) : 0,
            'taux_participation' => $e['effectif'] ? round($e['participants'] / $e['effectif'] * 100) : 0,
        ])->filter(fn($e) => $e['effectif'] > 0)->sortByDesc('moyenne')->values();
        return $res->map(fn($e, $i) => $e + ['rang' => $i + 1]);
    }
}
