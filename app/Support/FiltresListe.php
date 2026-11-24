<?php

namespace App\Support;

use App\Models\Intranet\Groupe;
use App\Models\Organisation;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Filtres avancés et tri des listes (config/filtres.php), lus dans l'adresse :
 *   f[<champ>][o]=<opérateur>&f[<champ>][v][]=<valeur>…   ftri=<clé>   fsens=asc|desc
 *
 * Dans un contrôleur : $requete->filtresAvances('tache_intranet') ; dans la vue : @include('_partials.filtres', ['liste' => …]).
 * Les conditions s'ajoutent (ET) aux droits et portées existants : elles ne montrent jamais rien de plus.
 */
class FiltresListe
{
    public const OPERATEURS = [
        'personne' => ['est' => 'est', 'nest_pas' => 'n\'est pas', 'vide' => 'non renseigné', 'non_vide' => 'renseigné'],
        'cible'    => ['est' => 'est'],
        'groupe'   => ['concerne' => 'concernée', 'publie' => 'de l\'auteur', 'destine' => 'destinataire'],
        'choix'    => ['est' => 'est', 'nest_pas' => 'n\'est pas', 'vide' => 'non renseigné', 'non_vide' => 'renseigné'],
        'date'     => ['aujourdhui' => 'aujourd\'hui', 'sept_jours' => '7 derniers jours', 'trente_jours' => '30 derniers jours', 'semaine_prochaine' => '7 prochains jours',
                       'ce_mois' => 'ce mois-ci', 'mois_dernier' => 'le mois dernier', 'cette_annee' => 'cette année', 'entre' => 'entre', 'avant' => 'avant le', 'apres' => 'à partir du', 'vide' => 'non renseignée'],
    ];
    /** Opérateurs sans valeur à saisir. */
    public const SANS_VALEUR = ['vide', 'non_vide', 'aujourdhui', 'sept_jours', 'trente_jours', 'semaine_prochaine', 'ce_mois', 'mois_dernier', 'cette_annee'];
    private const MAX_VALEURS = 50;

    public static function existe(string $liste): bool
    {
        return isset(config('filtres.listes')[$liste]);
    }

    /** Champs d'une liste : clé => [libelle, type, …définition]. */
    public static function champs(string $liste): array
    {
        $c = config('filtres.listes')[$liste] ?? null;
        if (!$c) return [];
        $champs = [];
        foreach ($c['personnes'] ?? [] as $cle => [$lib, $regles]) $champs[$cle] = ['libelle' => $lib, 'type' => 'personne', 'regles' => $regles];
        $champs['entite'] = ['libelle' => 'Entité', 'type' => 'groupe', 'quoi' => 'entite'];
        $champs['equipe'] = ['libelle' => 'Équipe', 'type' => 'groupe', 'quoi' => 'groupe'];
        if (self::publiable($liste)) $champs['destinataire'] = ['libelle' => 'Destinataire (agent)', 'type' => 'cible'];
        foreach ($c['choix'] ?? [] as $cle => [$lib, $col, $source]) $champs[$cle] = ['libelle' => $lib, 'type' => 'choix', 'colonne' => $col, 'source' => $source];
        foreach ($c['dates'] ?? [] as $col => $lib) $champs[$col] = ['libelle' => $lib, 'type' => 'date', 'colonne' => $col];
        return $champs;
    }

    public static function operateurs(string $liste, array $champ): array
    {
        $ops = self::OPERATEURS[$champ['type']];
        if ($champ['type'] === 'groupe' && !self::publiable($liste) && empty(config('filtres.listes')[$liste][$champ['quoi'] === 'entite' ? 'entites' : 'equipes'])) unset($ops['destine']);
        return $ops;
    }

    private static function publiable(string $liste): bool
    {
        $classe = Proprietaire::modele($liste) ?? ['sondage' => \App\Models\Intranet\Sondage::class][$liste] ?? null;
        return $classe && method_exists($classe, 'publication');
    }

    public static function tris(string $liste): array
    {
        return config('filtres.listes')[$liste]['tris'] ?? [];
    }

    // ── Lecture de la requête ──

    /** Filtres valides demandés (champ, opérateur et valeurs contrôlés ; le reste est ignoré). */
    public static function demandes(string $liste, ?array $source = null): array
    {
        $bruts = $source ?? request()->input('f', []);
        if (!is_array($bruts)) return [];
        $res = [];
        foreach (self::champs($liste) as $cle => $champ) {
            $b = $bruts[$cle] ?? null;
            if (!is_array($b)) continue;
            $op = is_string($b['o'] ?? null) ? $b['o'] : '';
            if (!isset(self::operateurs($liste, $champ)[$op])) continue;
            if (in_array($op, self::SANS_VALEUR, true)) { $res[$cle] = ['o' => $op, 'v' => []]; continue; }
            $v = array_filter(array_slice(array_values((array) ($b['v'] ?? [])), 0, self::MAX_VALEURS), 'is_scalar');
            $v = match ($champ['type']) {
                'date'   => array_map(fn($x) => self::jour((string) $x) ? (string) $x : '', array_slice($v, 0, 2)),
                'choix'  => array_values(array_filter(array_map('strval', $v), fn($x) => is_array(self::listeFixe($champ['source'])) ? array_key_exists($x, self::listeFixe($champ['source'])) : self::entier($x))),
                'groupe' => array_values(array_filter(array_map('strval', $v), fn($x) => $x === 'mien' || self::entier($x))),
                default  => array_values(array_filter(array_map('strval', $v), fn($x) => $x === 'moi' || self::entier($x))),
            };
            if ($champ['type'] === 'date') {
                if ($op === 'entre') {
                    $v = array_pad($v, 2, '');
                    if ($v[0] !== '' && $v[1] !== '' && $v[0] > $v[1]) $v = [$v[1], $v[0]];
                }
                if (!array_filter($v)) continue;
            }
            if ($v) $res[$cle] = ['o' => $op, 'v' => $v];
        }
        return $res;
    }

    public static function actif(string $liste): bool
    {
        return (bool) self::demandes($liste);
    }

    /** @return array{0: ?string, 1: string} clé de tri et sens */
    public static function tri(string $liste): array
    {
        $cle = request()->input('ftri');
        $cle = is_string($cle) && isset(self::tris($liste)[$cle]) ? $cle : null;
        return [$cle, request()->input('fsens') === 'desc' ? 'desc' : 'asc'];
    }

    private static function entier(string $v): bool
    {
        return ctype_digit($v) && strlen($v) <= 15;
    }

    private static function jour(string $v): ?Carbon
    {
        if (!preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $v, $m) || !checkdate((int) $m[2], (int) $m[3], (int) $m[1])) return null;
        return Carbon::createFromFormat('Y-m-d', $v)->startOfDay();
    }

    // ── Application ──

    public static function appliquer(Builder $q, string $liste): Builder
    {
        $champs = self::champs($liste);
        foreach (self::demandes($liste) as $cle => $f) {
            $champ = $champs[$cle];
            match ($champ['type']) {
                'personne' => self::personne($q, $champ['regles'], $f),
                'cible'    => self::cible($q, 'user', self::ids($f['v'])),
                'groupe'   => self::groupe($q, $liste, $champ['quoi'], $f),
                'choix'    => self::choix($q, $champ['colonne'], $f),
                'date'     => self::date($q, $champ['colonne'], $f),
            };
        }
        [$tri, $sens] = self::tri($liste);
        if ($tri) {
            $col = self::tris($liste)[$tri][1];
            if (str_starts_with($col, 'personne:')) {
                $fk = $q->getModel()->qualifyColumn(substr($col, 9));
                $nom = DB::table('users')->selectRaw("lower(coalesce(nullif(users.prenoms, ''), users.name) || ' ' || users.name)")->whereColumn('users.id', $fk)->limit(1);
                $q->orderBy($nom, $sens);
            } else {
                // Les valeurs vides toujours à la fin
                $c = $q->getModel()->qualifyColumn($col);
                $q->orderByRaw("{$c} IS NULL")->orderBy($c, $sens);
            }
        }
        return $q;
    }

    private static function personne(Builder $q, array $regles, array $f): void
    {
        $ids = self::ids($f['v']);
        $avec = fn(Builder $w) => self::regles($w, $regles, $f['o'] === 'vide' || $f['o'] === 'non_vide' ? null : $ids);
        in_array($f['o'], ['nest_pas', 'vide'], true) ? $q->whereNot($avec) : $q->where($avec);
    }

    /** Enregistrements dont une des règles désigne l'une des personnes ($ids null : une personne quelconque ; tableau ou sous-requête). */
    private static function regles(Builder $w, array $regles, $ids): void
    {
        foreach ($regles as $regle) {
            [$type, $val] = explode(':', $regle, 2);
            $sur = function ($x, string $col) use ($ids) { $ids === null ? $x->whereNotNull($col) : $x->whereNotNull($col)->whereIn($col, $ids); };
            match ($type) {
                'col' => $w->orWhere(fn($x) => $sur($x, $x->getModel()->qualifyColumn($val))),
                'rel' => $w->orWhereHas($val, fn($x) => $sur($x, 'users.id')),
                'via' => $w->orWhereHas(explode('.', $val)[0], fn($x) => $sur($x, $x->getModel()->qualifyColumn(explode('.', $val)[1]))),
            };
        }
    }

    private static function cible(Builder $q, string $type, $ids): void
    {
        $q->whereHas('publication.cibles', fn($c) => $c->where('cible_type', $type)->whereIn('cible_id', $ids));
    }

    /** Entité (avec ses sous-entités) ou équipe : concernée, de l'auteur, ou destinataire. */
    private static function groupe(Builder $q, string $liste, string $quoi, array $f): void
    {
        $c = config('filtres.listes')[$liste];
        $ids = self::idsGroupes($quoi, $f['v']);
        $agents = $quoi === 'entite'
            ? DB::table('organisation_user')->select('user_id')->whereIn('organisation_id', $ids)
                ->where(fn($w) => $w->whereNull('date_depart')->orWhere('date_depart', '>=', now()->toDateString()))
            : DB::table('intranet_groupe_user')->select('user_id')->whereIn('groupe_id', $ids);
        $colonnes = $c[$quoi === 'entite' ? 'entites' : 'equipes'] ?? [];
        $personnes = $c['personnes'] ?? [];

        $q->where(function (Builder $w) use ($f, $liste, $quoi, $ids, $agents, $colonnes, $personnes) {
            $w->whereRaw('1 = 0');
            if ($f['o'] === 'publie') {
                self::regles($w, reset($personnes)[1], $agents);
                return;
            }
            if ($f['o'] === 'concerne') {
                foreach ($personnes as [, $regles]) self::regles($w, $regles, $agents);
            }
            foreach ($colonnes as $col) $w->orWhereIn($w->getModel()->qualifyColumn($col), $ids);
            if (self::publiable($liste)) $w->orWhere(fn(Builder $x) => self::cible($x, $quoi, $ids));
        });
    }

    private static function choix(Builder $q, string $col, array $f): void
    {
        $col = $q->getModel()->qualifyColumn($col);
        match ($f['o']) {
            'est'      => $q->whereIn($col, $f['v']),
            'nest_pas' => $q->where(fn($w) => $w->whereNull($col)->orWhereNotIn($col, $f['v'])),
            'vide'     => $q->whereNull($col),
            'non_vide' => $q->whereNotNull($col),
        };
    }

    private static function date(Builder $q, string $col, array $f): void
    {
        $col = $q->getModel()->qualifyColumn($col);
        if ($f['o'] === 'vide') { $q->whereNull($col); return; }
        $j = fn() => today();
        [$du, $au] = match ($f['o']) {
            'aujourdhui'        => [$j(), $j()],
            'sept_jours'        => [$j()->subDays(6), $j()],
            'trente_jours'      => [$j()->subDays(29), $j()],
            'semaine_prochaine' => [$j(), $j()->addDays(7)],
            'ce_mois'           => [$j()->startOfMonth(), $j()->endOfMonth()],
            'mois_dernier'      => [$j()->subMonthNoOverflow()->startOfMonth(), $j()->subMonthNoOverflow()->endOfMonth()],
            'cette_annee'       => [$j()->startOfYear(), $j()->endOfYear()],
            'entre'             => [self::jour($f['v'][0] ?? ''), self::jour($f['v'][1] ?? '')],
            'avant'             => [null, self::jour($f['v'][0])?->subDay()],
            'apres'             => [self::jour($f['v'][0]), null],
        };
        if ($du) $q->where($col, '>=', $du->toDateString());
        if ($au) $q->where($col, '<', $au->copy()->addDay()->toDateString());
    }

    private static function ids(array $valeurs): array
    {
        return array_values(array_unique(array_map(fn($v) => $v === 'moi' ? (int) auth()->id() : (int) $v, $valeurs)));
    }

    private static function idsGroupes(string $quoi, array $valeurs): array
    {
        $ids = [];
        foreach ($valeurs as $v) {
            if ($v !== 'mien') { $ids[] = (int) $v; continue; }
            $ids = [...$ids, ...($quoi === 'entite'
                ? DB::table('organisation_user')->where('user_id', auth()->id())->where(fn($w) => $w->whereNull('date_depart')->orWhere('date_depart', '>=', now()->toDateString()))->pluck('organisation_id')->all()
                : DB::table('intranet_groupe_user')->where('user_id', auth()->id())->pluck('groupe_id')->all())];
        }
        if ($quoi === 'entite') $ids = array_merge(...array_map(fn($id) => Organisation::idsAvecSousEntites((int) $id), $ids ?: [0]));
        return array_values(array_unique(array_map('intval', $ids)));
    }

    // ── Affichage ──

    /** Valeurs fixes d'un champ « choix » (tableau ou constante), ou null si elles viennent d'un modèle. */
    private static function listeFixe($source): ?array
    {
        if (is_array($source)) return $source;
        if (str_contains($source, '::')) return array_map(fn($v) => is_array($v) ? $v[0] : $v, constant($source));
        return null;
    }

    /** Options proposées : [[valeur, libellé], …]. Les modèles respectent les droits « propres » et les publications privées. */
    private static function options(array $champ): array
    {
        $paires = fn($liste) => collect($liste)->map(fn($lib, $v) => [(string) $v, (string) $lib])->values()->all();
        if (($fixe = self::listeFixe($champ['source'])) !== null) return $paires($fixe);
        $classe = $champ['source'];
        $q = $classe::query();
        $u = auth()->user();
        // Commissions : celles du projet affiché
        if ($classe === \App\Models\Intranet\ProjetCommission::class) $q->where('projet_id', request()->route('projet')?->id ?? 0);
        $entite = Proprietaire::entitePourModele($classe);
        if ($entite && $u) {
            if (Proprietaire::seulementPropre($u, "read:{$entite}")) Proprietaire::restreindreRequete($q, $u, $entite);
            elseif (!Proprietaire::possede($u, "read:{$entite}")) return [];
        }
        $lib = match (true) {
            in_array($classe, [\App\Models\Intranet\Statut::class, \App\Models\Intranet\Priorite::class], true) => 'libelle',
            $classe === \App\Models\Intranet\Objectif::class => 'titre',
            default => 'nom',
        };
        return $paires($q->orderBy($lib === 'libelle' ? 'id' : $lib)->limit(1000)->pluck($lib, 'id'));
    }

    /** Tout ce dont la barre de filtres a besoin. */
    public static function pourVue(string $liste): array
    {
        $demandes = self::demandes($liste);
        $champs = [];
        $aGroupe = [];
        foreach (self::champs($liste) as $cle => $c) {
            $champs[$cle] = ['libelle' => $c['libelle'], 'type' => $c['type'], 'ops' => self::operateurs($liste, $c),
                'source' => match ($c['type']) { 'personne', 'cible' => 'agents', 'groupe' => $c['quoi'] === 'entite' ? 'entites' : 'equipes', 'choix' => $cle, default => null }];
        }
        $sources = [
            'agents'  => [['moi', 'Moi'], ...User::query()->withoutGlobalScopes()->whereNull('deleted_at')->where('statut', 1)
                ->orderByRaw("lower(coalesce(nullif(prenoms, ''), name))")->orderBy('name')->get(['id', 'name', 'prenoms'])
                ->map(fn($u) => [(string) $u->id, trim($u->prenoms.' '.$u->name)])->all()],
            'entites' => [['mien', 'Mon entité'], ...Organisation::actif()->ordonne()->get(['id', 'label'])->map(fn($o) => [(string) $o->id, $o->label])->all()],
            'equipes' => [['mien', 'Mes équipes'], ...Groupe::orderBy('nom')->get(['id', 'nom'])->map(fn($g) => [(string) $g->id, $g->nom])->all()],
        ];
        foreach (self::champs($liste) as $cle => $c) if ($c['type'] === 'choix') $sources[$cle] = self::options($c);

        $resume = [];
        foreach ($demandes as $cle => $f) {
            $noms = collect($sources[$champs[$cle]['source'] ?? ''] ?? [])->pluck(1, 0);
            $v = $champs[$cle]['type'] === 'date'
                ? implode(' et le ', array_map(fn($d) => $d === '' ? '…' : Carbon::parse($d)->format('d/m/Y'), $f['v']))
                : implode(', ', array_map(fn($x) => $noms[$x] ?? '(ancien élément)', $f['v']));
            $op = $champs[$cle]['ops'][$f['o']];
            $resume[$cle] = $champs[$cle]['libelle'].' '.trim(($op === 'est' ? ':' : $op).' '.$v);
        }

        $rapides = [];
        $premier = array_key_first(config('filtres.listes')[$liste]['personnes']);
        $rapides[] = ['user-pen', $champs[$premier]['libelle'].' moi', [$premier => ['o' => 'est', 'v' => ['moi']]]];
        foreach (['responsable', 'chef', 'assigne'] as $k) if (isset($champs[$k]) && $k !== $premier) $rapides[] = ['user-check', $champs[$k]['libelle'].' : moi', [$k => ['o' => 'est', 'v' => ['moi']]]];
        $rapides[] = ['sitemap', 'Mon entité', ['entite' => ['o' => 'concerne', 'v' => ['mien']]]];
        $rapides[] = ['people-group', 'Mes équipes', ['equipe' => ['o' => 'concerne', 'v' => ['mien']]]];
        if (isset($champs['created_at'])) $rapides[] = ['clock', 'Créés ces 7 derniers jours', ['created_at' => ['o' => 'sept_jours']]];

        [$tri, $sens] = self::tri($liste);
        return compact('champs', 'sources', 'demandes', 'resume', 'rapides', 'tri', 'sens') + [
            'tris' => array_map(fn($t) => $t[0], self::tris($liste)),
            'enregistres' => auth()->check() ? \App\Models\FiltreEnregistre::where('user_id', auth()->id())->where('liste', $liste)->orderBy('nom')->get() : collect(),
            'reste' => request()->except(['f', 'ftri', 'fsens', 'page']),
        ];
    }

    /** Adresse de la page en cours avec d'autres filtres. */
    public static function lien(array $filtres, ?string $tri = null, string $sens = 'asc', array $reste = []): string
    {
        $p = array_filter($reste + ['f' => $filtres ?: null, 'ftri' => $tri, 'fsens' => $tri ? $sens : null], fn($v) => $v !== null);
        return url()->current().($p ? '?'.http_build_query($p) : '');
    }
}
