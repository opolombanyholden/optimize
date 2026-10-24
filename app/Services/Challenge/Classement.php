<?php

namespace App\Services\Challenge;

use App\Models\Challenge\Challenge;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Scores du challenge sur un ensemble de semaines : plafond par action et par semaine,
 * puis plafond du parcours (interne / ambassadeur) ; les corrections de la commission s'ajoutent hors plafond.
 * Classements : général, par parcours, progression (taux de réalisation de la dernière semaine écoulée
 * moins celui de la première).
 */
class Classement
{
    /** Classement d'un mois (AAAA-MM) du challenge, mis en cache 5 minutes. */
    public static function mois(Challenge $c, string $periode): Collection
    {
        return self::semaines($c, $c->semainesDuMois($periode));
    }

    /** @param Carbon[] $semaines lundis */
    public static function semaines(Challenge $c, array $semaines): Collection
    {
        if (!$semaines) return collect();
        $cle = 'challenge:'.$c->id.':'.$c->updated_at?->timestamp.':'.\App\Support\Ineligibles::version().':'.implode(',', array_map(fn($s) => $s->format('Ymd'), $semaines));
        return Cache::remember($cle, now()->addMinutes(5), fn() => self::calculer($c, $semaines));
    }

    /** Score d'une seule personne, sans cache (retour immédiat dans « Mon challenge »), même inéligible aux classements. */
    public static function pour(Challenge $c, array $semaines, int $userId): ?array
    {
        return self::calculer($c, $semaines, $userId, true)->first();
    }

    public static function oublier(): void
    {
        // Les clés incluent updated_at du challenge : le toucher invalide tous les classements
        Challenge::query()->update(['updated_at' => now()]);
        Challenge::oublier();
    }

    /** @param Carbon[] $semaines */
    public static function calculer(Challenge $c, array $semaines, ?int $seulement = null, bool $avecIneligibles = false): Collection
    {
        $exclus = $avecIneligibles ? [] : \App\Support\Ineligibles::ids();   // agents inéligibles : hors classements et prix
        $jours = array_map(fn($s) => $s->toDateString(), $semaines);
        $lignes = DB::table('challenge_points')->where('challenge_id', $c->id)->whereIn('semaine', $jours)
            ->when($seulement, fn($q) => $q->where('user_id', $seulement))
            ->groupBy('user_id', 'semaine', 'parcours', 'action')
            ->selectRaw('user_id, semaine, parcours, action, sum(points) as pts')->get();
        if ($lignes->isEmpty()) return collect();

        $actifs = User::query()->withoutGlobalScopes()->where('statut', 1)->whereIn('id', $lignes->pluck('user_id')->unique())->pluck('id')->flip();
        $ambassadeurs = DB::table('challenge_participations')->where('challenge_id', $c->id)->where('ambassadeur', true)->pluck('user_id')->flip();
        $plafonds = ['interne' => $c->plafond('interne'), 'externe' => $c->plafond('externe')];
        $ecoulees = array_values(array_filter($jours, fn($j) => $j <= today()->toDateString()));

        $res = [];
        foreach ($lignes->groupBy('user_id') as $u => $parUser) {
            if (!isset($actifs[$u]) || isset($exclus[(int) $u])) continue;
            $amb = isset($ambassadeurs[$u]);
            $sem = []; $detail = [];
            foreach ($jours as $j) $sem[$j] = ['interne' => 0, 'externe' => 0, 'total' => 0, 'taux' => 0.0];
            foreach ($parUser->groupBy(fn($l) => substr((string) $l->semaine, 0, 10)) as $j => $parSemaine) {
                $brut = ['interne' => 0, 'externe' => 0]; $corr = ['interne' => 0, 'externe' => 0];
                foreach ($parSemaine as $l) {
                    if ($l->action === 'correction') { $corr[$l->parcours] += (int) $l->pts; continue; }
                    $regle = $c->action($l->action);
                    if (!$regle) continue;
                    $retenu = min((int) $l->pts, (int) $regle['plafond']);
                    $brut[$l->parcours] += $retenu;
                    $detail[$l->action] = ($detail[$l->action] ?? 0) + $retenu;
                }
                $i = min($plafonds['interne'], $brut['interne']) + $corr['interne'];
                $e = min($plafonds['externe'], $brut['externe']) + $corr['externe'];
                $total = max(0, $i + $e);
                $max = $plafonds['interne'] + ($amb ? $plafonds['externe'] : 0);
                $sem[$j] = ['interne' => $i, 'externe' => $e, 'total' => $total, 'taux' => $max ? round($total / $max, 4) : 0];
                if ($corr['interne'] || $corr['externe']) $detail['correction'] = ($detail['correction'] ?? 0) + $corr['interne'] + $corr['externe'];
            }
            $interne = array_sum(array_column($sem, 'interne'));
            $externe = array_sum(array_column($sem, 'externe'));
            $progression = count($ecoulees) >= 2 ? round($sem[end($ecoulees)]['taux'] - $sem[$ecoulees[0]]['taux'], 4) : null;
            $res[] = [
                'user_id' => (int) $u, 'ambassadeur' => $amb, 'interne' => $interne, 'externe' => $externe,
                'total' => max(0, $interne + $externe), 'points' => max(0, $interne + $externe),
                'semaines' => $sem, 'detail' => $detail, 'progression' => $progression,
                'jours' => intdiv((int) ($detail['connexion'] ?? 0), max(1, (int) ($c->action('connexion')['points'] ?? 1))),
            ];
        }

        $res = collect($res)->filter(fn($l) => $l['total'] > 0 || $l['interne'] > 0)
            ->sortBy([['total', 'desc'], ['interne', 'desc'], ['user_id', 'asc']])->values();
        $res = self::rangs($res, 'total', 'rang');
        $res = self::rangs($res, 'interne', 'rang_interne');
        $res = self::rangs($res->map(fn($l) => $l + ['_ext' => $l['ambassadeur'] ? $l['externe'] : -1]), '_ext', 'rang_externe');
        return $res->map(function ($l) { unset($l['_ext']); return $l; })->values();
    }

    /** Rang par valeur décroissante (ex æquo au même rang) ; ajouté à chaque ligne. */
    private static function rangs(Collection $lignes, string $champ, string $nom): Collection
    {
        $tri = $lignes->sortByDesc($champ)->values();
        $rangs = []; $rang = 0; $prec = null;
        foreach ($tri as $i => $l) {
            if ($l[$champ] !== $prec) { $rang = $i + 1; $prec = $l[$champ]; }
            $rangs[$l['user_id']] = $l[$champ] > 0 ? $rang : null;
        }
        return $lignes->map(fn($l) => $l + [$nom => $rangs[$l['user_id']]]);
    }
}
