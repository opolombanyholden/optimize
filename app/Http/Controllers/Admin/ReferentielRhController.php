<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Concerns\ManipuleTableurs;
use App\Http\Controllers\Controller;
use App\Models\Entite;
use App\Models\Intranet\CrmEtape;
use App\Models\Intranet\Pays;
use App\Models\Intranet\SecteurActivite;
use App\Models\Intranet\TemplateCategorie;
use App\Models\Intranet\TypeEvenement;
use App\Models\Intranet\WikiCategorie;
use App\Models\ModeReglement;
use App\Models\Referentiel\Departement;
use App\Models\Referentiel\GroupeRubrique;
use App\Models\Referentiel\LocaliteAdmin;
use App\Models\Referentiel\Nationalite;
use App\Models\Referentiel\NiveauQualification;
use App\Models\Referentiel\Poste;
use App\Models\Referentiel\TypeContrat;
use App\Models\TypeEvenementCarriere;
use App\Models\TypeOrganisation;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Gestionnaire générique des référentiels (listes de valeurs administrables) :
 * CRUD + import / export (CSV `;` ou XLSX), piloté par la configuration MAP.
 *
 * Chaque entrée de MAP peut préciser :
 *  - col         : correspondance des colonnes (libelle, code, description, ordre, statut) ; null = absente
 *  - code_format : 'upper' (CODE_EN_MAJ, défaut) | 'slug' (code-en-minuscules) | 'iso2' (2 lettres)
 *  - code_requis : false → généré depuis le libellé s'il est laissé vide
 *  - extras      : champs supplémentaires [champ, label, type: color|number|bool|text, min, max]
 *  - references  : [[table, colonne], …] tables qui utilisent la valeur → suppression refusée si utilisée
 *  - section     : regroupement affiché (fil d'Ariane, sous-titre)
 */
class ReferentielRhController extends Controller
{
    use ManipuleTableurs;

    private const COLONNES_DEFAUT = ['libelle' => 'libelle', 'code' => 'code', 'description' => 'description', 'ordre' => 'ordre', 'statut' => 'statut'];

    private const MAP = [
        'types-contrat' => ['model' => TypeContrat::class, 'libelle' => 'Types de contrat', 'singulier' => 'Type de contrat', 'icon' => 'fa-file-contract'],
        'postes' => ['model' => Poste::class, 'libelle' => 'Postes', 'singulier' => 'Poste', 'icon' => 'fa-briefcase'],
        'departements' => ['model' => Departement::class, 'libelle' => 'Départements', 'singulier' => 'Département', 'icon' => 'fa-sitemap'],
        'types-evenement' => ['model' => TypeEvenementCarriere::class, 'libelle' => 'Types d\'évènement de carrière', 'singulier' => 'Type d\'évènement', 'icon' => 'fa-arrow-trend-up'],
        'niveaux-qualification' => ['model' => NiveauQualification::class, 'libelle' => 'Niveaux de qualification', 'singulier' => 'Niveau de qualification', 'icon' => 'fa-graduation-cap'],
        'nationalites' => ['model' => Nationalite::class, 'libelle' => 'Nationalités', 'singulier' => 'Nationalité', 'icon' => 'fa-flag'],
        'groupes-rubriques' => ['model' => GroupeRubrique::class, 'libelle' => 'Groupes de rubriques (Paie)', 'singulier' => 'Groupe de rubriques', 'icon' => 'fa-layer-group'],
        // ─── Localisation administrative (1 table polymorphe, filtre par type) ───
        'pays-loc'             => ['model' => LocaliteAdmin::class, 'libelle' => 'Pays',                   'singulier' => 'Pays',                 'icon' => 'fa-earth-africa',  'type_filter' => 'pays',                 'group' => 'Localisation administrative'],
        'provinces'            => ['model' => LocaliteAdmin::class, 'libelle' => 'Provinces',              'singulier' => 'Province',             'icon' => 'fa-map',           'type_filter' => 'province',             'group' => 'Localisation administrative'],
        'departements-admin'   => ['model' => LocaliteAdmin::class, 'libelle' => 'Départements (admin)',   'singulier' => 'Département',          'icon' => 'fa-map-pin',       'type_filter' => 'departement-admin',    'group' => 'Localisation administrative'],
        'prefectures'          => ['model' => LocaliteAdmin::class, 'libelle' => 'Préfectures',            'singulier' => 'Préfecture',           'icon' => 'fa-landmark',      'type_filter' => 'prefecture',           'group' => 'Localisation administrative'],
        'sous-prefectures'     => ['model' => LocaliteAdmin::class, 'libelle' => 'Sous-préfectures',       'singulier' => 'Sous-préfecture',      'icon' => 'fa-landmark-flag', 'type_filter' => 'sous-prefecture',      'group' => 'Localisation administrative'],
        'communes'             => ['model' => LocaliteAdmin::class, 'libelle' => 'Communes',               'singulier' => 'Commune',              'icon' => 'fa-city',          'type_filter' => 'commune',              'group' => 'Localisation administrative'],
        'arrondissements'      => ['model' => LocaliteAdmin::class, 'libelle' => 'Arrondissements',        'singulier' => 'Arrondissement',       'icon' => 'fa-square',        'type_filter' => 'arrondissement',       'group' => 'Localisation administrative'],
        'quartiers'            => ['model' => LocaliteAdmin::class, 'libelle' => 'Quartiers',              'singulier' => 'Quartier',             'icon' => 'fa-house-chimney', 'type_filter' => 'quartier',             'group' => 'Localisation administrative'],
        'cantons'              => ['model' => LocaliteAdmin::class, 'libelle' => 'Cantons',                'singulier' => 'Canton',               'icon' => 'fa-tree',          'type_filter' => 'canton',               'group' => 'Localisation administrative'],
        'regroupements-village'=> ['model' => LocaliteAdmin::class, 'libelle' => 'Regroupements de villages', 'singulier' => 'Regroupement de village', 'icon' => 'fa-people-roof', 'type_filter' => 'regroupement-village', 'group' => 'Localisation administrative'],
        'villages'             => ['model' => LocaliteAdmin::class, 'libelle' => 'Villages',               'singulier' => 'Village',              'icon' => 'fa-house',         'type_filter' => 'village',              'group' => 'Localisation administrative'],

        // ─── Système ───
        'types-organisation' => [
            'model' => TypeOrganisation::class, 'libelle' => 'Types d\'organisation', 'singulier' => 'Type d\'organisation', 'icon' => 'fa-building-columns',
            'group' => 'Système', 'col' => ['libelle' => 'label'], 'code_requis' => false,
            'references' => [['organisations', 'typesorganisation_id']],
        ],
        // ─── Intranet ───
        'types-evenement-agenda' => [
            'model' => TypeEvenement::class, 'libelle' => 'Types d\'événement (agenda)', 'singulier' => 'Type d\'événement', 'icon' => 'fa-calendar-day',
            'group' => 'Intranet', 'col' => ['libelle' => 'nom'], 'code_requis' => false,
            'extras' => [['champ' => 'couleur', 'label' => 'Couleur', 'type' => 'color']],
            'references' => [['intranet_evenements', 'type_evenement_id']],
        ],
        'categories-modeles' => [
            'model' => TemplateCategorie::class, 'libelle' => 'Catégories de modèles de documents', 'singulier' => 'Catégorie de modèle', 'icon' => 'fa-file-lines',
            'group' => 'Intranet', 'col' => ['libelle' => 'nom', 'code' => 'slug'], 'code_format' => 'slug', 'code_requis' => false,
            'extras' => [['champ' => 'couleur', 'label' => 'Couleur', 'type' => 'color'], ['champ' => 'icone', 'label' => 'Icône (Font Awesome)', 'type' => 'text', 'max' => 50]],
            'references' => [['intranet_templates', 'categorie_id']],
        ],
        'categories-wiki' => [
            'model' => WikiCategorie::class, 'libelle' => 'Catégories du wiki', 'singulier' => 'Catégorie du wiki', 'icon' => 'fa-book-open',
            'group' => 'Intranet', 'col' => ['libelle' => 'nom', 'code' => 'slug'], 'code_format' => 'slug', 'code_requis' => false,
            'extras' => [['champ' => 'couleur', 'label' => 'Couleur', 'type' => 'color'], ['champ' => 'icone', 'label' => 'Icône (Font Awesome)', 'type' => 'text', 'max' => 50]],
            'references' => [['intranet_wiki_articles', 'categorie_id'], ['intranet_wiki_categories', 'parent_id']],
        ],
        // ─── CRM ───
        'etapes-crm' => [
            'model' => CrmEtape::class, 'libelle' => 'Étapes du pipeline CRM', 'singulier' => 'Étape', 'icon' => 'fa-fire-flame-curved',
            'group' => 'CRM', 'col' => ['libelle' => 'nom', 'description' => null], 'code_requis' => false,
            'extras' => [
                ['champ' => 'couleur', 'label' => 'Couleur', 'type' => 'color'],
                ['champ' => 'probabilite_defaut', 'label' => 'Probabilité par défaut (%)', 'type' => 'number', 'min' => 0, 'max' => 100],
                ['champ' => 'est_gagnee', 'label' => 'Étape « gagnée »', 'type' => 'bool'],
                ['champ' => 'est_perdue', 'label' => 'Étape « perdue »', 'type' => 'bool'],
                ['champ' => 'est_finale', 'label' => 'Étape finale', 'type' => 'bool'],
            ],
            'references' => [['intranet_opportunites', 'etape_id']],
        ],
        'secteurs-activite' => [
            'model' => SecteurActivite::class, 'libelle' => 'Secteurs d\'activité', 'singulier' => 'Secteur d\'activité', 'icon' => 'fa-industry',
            'group' => 'CRM', 'col' => ['libelle' => 'nom', 'description' => null], 'code_requis' => false,
            'extras' => [['champ' => 'couleur', 'label' => 'Couleur', 'type' => 'color'], ['champ' => 'icone', 'label' => 'Icône (Font Awesome)', 'type' => 'text', 'max' => 50]],
            'references' => [['intranet_contact_organisations', 'secteur_id']],
        ],
        'pays-crm' => [
            'model' => Pays::class, 'libelle' => 'Pays (contacts et organisations)', 'singulier' => 'Pays', 'icon' => 'fa-globe',
            'group' => 'CRM', 'col' => ['libelle' => 'nom', 'code' => 'code_iso2', 'description' => null], 'code_format' => 'iso2',
            'extras' => [
                ['champ' => 'code_iso3', 'label' => 'Code ISO 3', 'type' => 'text', 'max' => 3],
                ['champ' => 'indicatif_telephone', 'label' => 'Indicatif', 'type' => 'text', 'max' => 10],
                ['champ' => 'continent', 'label' => 'Continent', 'type' => 'text', 'max' => 50],
                ['champ' => 'drapeau_emoji', 'label' => 'Drapeau (emoji)', 'type' => 'text', 'max' => 16],
            ],
            'references' => [['intranet_contacts', 'pays_id'], ['intranet_contact_organisations', 'pays_id']],
        ],
        // ─── Finance ───
        'modes-reglement' => [
            'model' => ModeReglement::class, 'libelle' => 'Modes de règlement', 'singulier' => 'Mode de règlement', 'icon' => 'fa-money-check-dollar',
            'group' => 'Finance', 'code_requis' => false,
            'references' => [['transactions_v2', 'mode_reglement_id']],
        ],
        'entites' => [
            'model' => Entite::class, 'libelle' => 'Entités (finance / patrimoine)', 'singulier' => 'Entité', 'icon' => 'fa-building',
            'group' => 'Finance', 'code_requis' => false,
            'references' => [['exercices', 'entite_id'], ['grand_livres', 'id_entite'], ['immobilisations', 'entite_id'], ['transactions_v2', 'entite_id'], ['comptes', 'entite_id']],
        ],
    ];

    /** Types valides (contrainte de route). */
    public static function types(): array
    {
        return array_keys(self::MAP);
    }

    /** Référentiels par groupe (menus) : groupe → [type → libellé]. */
    public static function parGroupe(): array
    {
        $res = [];
        foreach (self::MAP as $t => $m) $res[$m['group'] ?? 'Référentiels RH'][$t] = $m['libelle'];
        return $res;
    }

    public static function groupeDe(string $type): ?string
    {
        return isset(self::MAP[$type]) ? (self::MAP[$type]['group'] ?? 'Référentiels RH') : null;
    }

    private function meta(string $type): array
    {
        abort_unless(isset(self::MAP[$type]), 404);
        $m = self::MAP[$type] + ['type' => $type, 'code_format' => 'upper', 'code_requis' => true, 'extras' => [], 'references' => []];
        $m['col'] = array_merge(self::COLONNES_DEFAUT, $m['col'] ?? []);
        $m['soft'] = in_array(SoftDeletes::class, class_uses_recursive($m['model']), true);
        return $m;
    }

    private function applyTypeFilter($query, array $meta)
    {
        if (!empty($meta['type_filter'])) $query->where('type', $meta['type_filter']);
        return $query;
    }

    private function formaterCode(array $meta, ?string $code, ?string $libelle): string
    {
        $source = trim((string) $code) !== '' ? $code : ($meta['code_requis'] ? '' : (string) $libelle);
        return match ($meta['code_format']) {
            'slug' => Str::slug($source),
            'iso2' => strtoupper(substr(preg_replace('/[^A-Za-z]/', '', $source), 0, 2)),
            default => mb_substr(strtoupper(Str::slug($source, '_')), 0, 50),
        };
    }

    /** Code libre parmi les éléments actifs ? (unicité scopée par type pour les tables polymorphes, hors élément courant ; la corbeille ne bloque pas) */
    private function codeDisponible(array $meta, string $code, ?int $excludeId = null): bool
    {
        $q = $meta['model']::query();
        return !$this->applyTypeFilter($q, $meta)
            ->where($meta['col']['code'], $code)
            ->when($excludeId, fn($w) => $w->whereKeyNot($excludeId))
            ->exists();
    }

    private function buildQuery(Request $request, array $meta)
    {
        $c = $meta['col'];
        return $this->applyTypeFilter($meta['model']::query(), $meta)
            ->when($request->q, fn($q, $s) => $q->where(fn($w) => $w->where($c['libelle'], 'ilike', "%$s%")->when($c['code'], fn($x) => $x->orWhere($c['code'], 'ilike', "%$s%"))))
            ->when($c['statut'] && $request->statut !== null && $request->statut !== '', fn($q) => $q->where($c['statut'], (int) $request->statut))
            ->when($c['ordre'], fn($q) => $q->orderBy($c['ordre']))
            ->orderBy($c['libelle']);
    }

    public function index(Request $request, string $type)
    {
        $meta  = $this->meta($type);
        $items = $this->buildQuery($request, $meta)->paginate(30)->withQueryString();

        $col = $meta['col']['statut'];
        $parStatut = $this->applyTypeFilter($meta['model']::query(), $meta)
            ->selectRaw("$col as s, count(*) as n")->groupBy($col)->pluck('n', 's');
        $stats = [
            'total'    => (int) $parStatut->sum(),
            'actifs'   => (int) ($parStatut[1] ?? 0),
            'inactifs' => (int) $parStatut->except(1)->sum(),
        ];

        return view('admin.referentiel-rh.index', [
            'items'  => $items,
            'meta'   => $meta,
            'stats'  => $stats,
            'lignes' => $items->getCollection()->map(fn($it) => $this->versLigne($meta, $it)),
        ]);
    }

    /** Représentation normalisée d'une valeur (vue, JSON de la modale, export). */
    private function versLigne(array $meta, $it): array
    {
        $c = $meta['col'];
        $extras = [];
        foreach ($meta['extras'] as $e) $extras[$e['champ']] = $it->{$e['champ']};
        return [
            'id'          => $it->getKey(),
            'code'        => $c['code'] ? $it->{$c['code']} : null,
            'libelle'     => $it->{$c['libelle']},
            'description' => $c['description'] ? $it->{$c['description']} : null,
            'ordre'       => $c['ordre'] ? (int) $it->{$c['ordre']} : null,
            'statut'      => $c['statut'] ? (int) ($it->{$c['statut']} ?? 1) : 1,
            'extras'      => $extras,
        ];
    }

    /** Règles de validation du formulaire (noms de champs normalisés). */
    private function regles(array $meta): array
    {
        $r = [
            'code'        => [$meta['code_requis'] ? 'required' : 'nullable', 'string', 'max:50'],
            'libelle'     => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:2000'],
            'ordre'       => ['nullable', 'integer', 'min:0', 'max:100000'],
            'statut'      => ['nullable', 'integer', 'in:0,1'],
        ];
        foreach ($meta['extras'] as $e) {
            $r['extras.'.$e['champ']] = match ($e['type']) {
                'color'  => ['nullable', 'regex:/^#[0-9A-Fa-f]{6}$/'],
                'number' => ['nullable', 'integer', 'min:'.($e['min'] ?? 0), 'max:'.($e['max'] ?? 1000000)],
                'bool'   => ['nullable', 'boolean'],
                default  => ['nullable', 'string', 'max:'.($e['max'] ?? 255)],
            };
        }
        return $r;
    }

    /** Valeurs normalisées → attributs du modèle (colonnes réelles). */
    private function versAttributs(array $meta, array $v, bool $creation): array
    {
        $c = $meta['col'];
        $a = [$c['libelle'] => $v['libelle']];
        if ($c['code'])        $a[$c['code']] = $v['code'];
        if ($c['description']) $a[$c['description']] = $v['description'] ?? null;
        if ($c['ordre'])       $a[$c['ordre']] = (int) ($v['ordre'] ?? 0);
        if ($c['statut'] && (isset($v['statut']) || $creation)) $a[$c['statut']] = (int) ($v['statut'] ?? 1);
        foreach ($meta['extras'] as $e) {
            if (!array_key_exists($e['champ'], $v['extras'] ?? []) && !$creation) continue;
            $val = $v['extras'][$e['champ']] ?? null;
            // Couleur ou nombre laissé vide : on garde la valeur par défaut / actuelle (colonnes souvent NOT NULL)
            if (in_array($e['type'], ['color', 'number'], true) && ($val === null || $val === '')) continue;
            $a[$e['champ']] = match ($e['type']) {
                'bool'   => (bool) $val,
                'number' => $val === null || $val === '' ? null : (int) $val,
                default  => $val === '' ? null : $val,
            };
        }
        if (!empty($meta['type_filter']) && $creation) $a['type'] = $meta['type_filter'];
        return $a;
    }

    public function store(Request $request, string $type)
    {
        $meta = $this->meta($type);
        $v = $request->validate($this->regles($meta));
        if ($meta['col']['code']) {
            $v['code'] = $this->formaterCode($meta, $v['code'] ?? null, $v['libelle']);
            if ($v['code'] === '' || !$this->codeDisponible($meta, $v['code'])) {
                return back()->withInput()->withErrors(['code' => $v['code'] === '' ? 'Le code est invalide.' : "Le code « {$v['code']} » est déjà utilisé."]);
            }
        }
        $meta['model']::create($this->versAttributs($meta, $v, true));

        return redirect()->route('admin.referentiel-rh.index', $type)->with('success', $meta['singulier'].' ajouté(e).');
    }

    public function update(Request $request, string $type, int $id)
    {
        $meta = $this->meta($type);
        $item = $meta['model']::findOrFail($id);
        $v = $request->validate($this->regles($meta));
        if ($meta['col']['code']) {
            $v['code'] = $this->formaterCode($meta, $v['code'] ?? null, $v['libelle']);
            if ($v['code'] === '' || !$this->codeDisponible($meta, $v['code'], $id)) {
                return back()->withInput()->withErrors(['code' => $v['code'] === '' ? 'Le code est invalide.' : "Le code « {$v['code']} » est déjà utilisé."]);
            }
        }
        $item->update($this->versAttributs($meta, $v, false));

        return redirect()->route('admin.referentiel-rh.index', $type)->with('success', $meta['singulier'].' mis(e) à jour.');
    }

    /** Nombre d'enregistrements qui utilisent la valeur (suppression refusée si > 0). */
    private function utilisations(array $meta, int $id): int
    {
        $n = 0;
        foreach ($meta['references'] as [$table, $colonne]) {
            try {
                $q = DB::table($table)->where($colonne, $id);
                if (\Illuminate\Support\Facades\Schema::hasColumn($table, 'deleted_at')) $q->whereNull('deleted_at');
                $n += $q->count();
            } catch (\Throwable) {
            }
        }
        return $n;
    }

    public function destroy(string $type, int $id)
    {
        $meta = $this->meta($type);
        $item = $meta['model']::findOrFail($id);

        if ($n = $this->utilisations($meta, $id)) {
            return redirect()->route('admin.referentiel-rh.index', $type)
                ->with('error', "« {$item->{$meta['col']['libelle']}} » est utilisé par {$n} enregistrement(s) : suppression impossible. Passez-le en « Inactif » pour qu'il ne soit plus proposé.");
        }
        $item->delete();

        return redirect()->route('admin.referentiel-rh.index', $type)->with('success', $meta['singulier'].' supprimé(e).');
    }

    // ═══════════════════════════════════════════════════════════════
    // EXPORT / IMPORT — colonnes : code, libelle, description, ordre, statut + champs supplémentaires
    // ═══════════════════════════════════════════════════════════════
    private function colonnesFichier(array $meta): array
    {
        $cols = ['code', 'libelle'];
        if ($meta['col']['description']) $cols[] = 'description';
        if ($meta['col']['ordre'])       $cols[] = 'ordre';
        if ($meta['col']['statut'])      $cols[] = 'statut';
        foreach ($meta['extras'] as $e) $cols[] = $e['champ'];
        return $cols;
    }

    public function export(Request $request, string $type): StreamedResponse
    {
        $meta = $this->meta($type);
        $q = $this->buildQuery($request, $meta);
        $cols = $this->colonnesFichier($meta);

        return $this->telechargerTableur(
            strtolower((string) $request->query('format', 'csv')),
            Str::slug($meta['libelle']), $meta['libelle'], $cols,
            fn(\Closure $ecrire) => $q->chunk(500, fn($items) => $items->each(function ($it) use ($meta, $cols, $ecrire) {
                $l = $this->versLigne($meta, $it);
                $ecrire(array_map(fn($c) => match ($c) {
                    'statut' => $l['statut'] == 1 ? 'actif' : 'inactif',
                    'code', 'libelle', 'description', 'ordre' => $l[$c],
                    default => is_bool($l['extras'][$c] ?? null) ? ($l['extras'][$c] ? 'oui' : 'non') : ($l['extras'][$c] ?? ''),
                }, $cols));
            })),
        );
    }

    public function importTemplate(string $type): StreamedResponse
    {
        $meta = $this->meta($type);
        $cols = $this->colonnesFichier($meta);
        $exemple = fn(int $n) => array_map(fn($c) => match ($c) {
            'code' => $meta['code_format'] === 'iso2' ? ['GA', 'CM'][$n - 1] : ($meta['code_format'] === 'slug' ? "exemple-{$n}" : "EXEMPLE_{$n}"),
            'libelle' => $meta['singulier']." exemple {$n}",
            'description' => $n === 1 ? 'Description facultative' : '',
            'ordre' => (string) $n,
            'statut' => $n === 1 ? 'actif' : 'inactif',
            default => '',
        }, $cols);

        return response()->streamDownload(function () use ($cols, $exemple) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, $cols, ';');
            fputcsv($out, self::safeCsvRow($exemple(1)), ';');
            fputcsv($out, self::safeCsvRow($exemple(2)), ';');
            fclose($out);
        }, Str::slug($meta['libelle']).'-modele.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function import(Request $request, string $type)
    {
        $meta = $this->meta($type);
        $request->validate([
            'fichier'        => ['required', 'file', 'mimes:csv,txt,xlsx', 'max:5120'],
            'mettre_a_jour'  => ['nullable', 'boolean'],
            'ignore_erreurs' => ['nullable', 'boolean'],
        ]);

        $rows = $this->lireTableur($request->file('fichier'));
        if ($rows === null) return back()->with('error', 'Impossible de lire le fichier ou fichier vide.');

        $header = array_map(fn($h) => strtolower(trim((string) $h)), array_shift($rows));
        $obligatoires = $meta['code_requis'] ? ['code', 'libelle'] : ['libelle'];
        if ($missing = array_diff($obligatoires, $header)) {
            return back()->with('error', 'Colonnes obligatoires manquantes : '.implode(', ', $missing));
        }

        $majExistants = (bool) $request->input('mettre_a_jour');
        $ignore       = (bool) $request->input('ignore_erreurs');
        $colCode      = $meta['col']['code'];

        $base = $meta['soft'] ? $meta['model']::withTrashed() : $meta['model']::query();
        $existants = $colCode ? $this->applyTypeFilter($base, $meta)->get()->keyBy($colCode) : collect();

        $operations = [];
        $erreurs    = [];
        $vus        = [];
        $lineNum    = 1;

        foreach ($rows as $row) {
            $lineNum++;
            if (($data = self::normaliserLigne($header, $row)) === null) continue;
            $val = fn(string $k) => ($data[$k] ?? '') !== '' ? $data[$k] : null;

            $errs = [];
            $code = $colCode ? $this->formaterCode($meta, $val('code'), $val('libelle')) : null;
            $existant = $code !== null ? ($existants[$code] ?? null) : null;

            if ($colCode) {
                if ($code === '') $errs[] = 'code vide ou invalide';
                elseif (isset($vus[$code])) $errs[] = "code {$code} en double dans le fichier (ligne {$vus[$code]})";
                elseif ($existant && !$majExistants) $errs[] = "code {$code} déjà existant (cochez « Mettre à jour les existants »)";
                if ($code !== '') $vus[$code] = $lineNum;
            }
            if (!$val('libelle')) $errs[] = 'libellé vide';
            elseif (mb_strlen($val('libelle')) > 255) $errs[] = 'libellé trop long (max 255)';

            $ordre = $val('ordre');
            if ($ordre !== null && !ctype_digit($ordre)) $errs[] = 'ordre doit être un entier positif';
            $statut = null;
            if ($val('statut') !== null && ($statut = self::parseStatut($val('statut'))) === null) $errs[] = 'statut invalide (actif / inactif)';

            $extras = [];
            foreach ($meta['extras'] as $e) {
                $x = $val($e['champ']);
                if ($x === null) continue;
                if ($e['type'] === 'bool') {
                    $b = self::parseStatut($x); // oui/non, 1/0
                    if ($b === null) { $errs[] = "{$e['champ']} : oui ou non attendu"; continue; }
                    $extras[$e['champ']] = (bool) $b;
                } elseif ($e['type'] === 'number') {
                    if (!preg_match('/^-?\d+$/', $x) || $x < ($e['min'] ?? PHP_INT_MIN) || $x > ($e['max'] ?? PHP_INT_MAX)) { $errs[] = "{$e['champ']} : nombre invalide"; continue; }
                    $extras[$e['champ']] = (int) $x;
                } elseif ($e['type'] === 'color') {
                    if (!preg_match('/^#[0-9A-Fa-f]{6}$/', $x)) { $errs[] = "{$e['champ']} : couleur #RRGGBB attendue"; continue; }
                    $extras[$e['champ']] = $x;
                } else {
                    $extras[$e['champ']] = mb_substr($x, 0, $e['max'] ?? 255);
                }
            }

            if ($errs) { $erreurs[] = ['ligne' => $lineNum, 'motifs' => $errs]; continue; }

            $v = ['code' => $code, 'libelle' => $val('libelle'), 'description' => $val('description'), 'extras' => $extras];
            if ($ordre !== null) $v['ordre'] = (int) $ordre;
            if ($statut !== null) $v['statut'] = $statut;
            $attrs = $this->versAttributs($meta, $v, !$existant);
            // Mise à jour : les cellules vides ne remplacent pas les valeurs existantes
            if ($existant) {
                if ($val('description') === null && $meta['col']['description']) unset($attrs[$meta['col']['description']]);
                if ($ordre === null && $meta['col']['ordre']) unset($attrs[$meta['col']['ordre']]);
            }
            $operations[] = ['item' => $existant, 'attrs' => $attrs];
        }

        if ($erreurs && !$ignore) {
            return back()->with('error', count($erreurs).' ligne(s) en erreur — corrigez le fichier ou cochez « Ignorer les lignes en erreur ».')
                ->with('import_erreurs', array_slice($erreurs, 0, 30));
        }
        if (!$operations) {
            return back()->with('error', 'Aucune ligne valide à importer.')->with('import_erreurs', array_slice($erreurs, 0, 30));
        }

        $compteurs = ['crees' => 0, 'majs' => 0, 'restaures' => 0];
        DB::transaction(function () use ($operations, $meta, &$compteurs) {
            foreach ($operations as $op) {
                if ($item = $op['item']) {
                    if ($meta['soft'] && $item->trashed()) { $item->restore(); $compteurs['restaures']++; }
                    $item->update($op['attrs']);
                    $compteurs['majs']++;
                } else {
                    $meta['model']::create($op['attrs']);
                    $compteurs['crees']++;
                }
            }
        });

        $msg = "Import terminé : {$compteurs['crees']} créé(s), {$compteurs['majs']} mis à jour";
        if ($compteurs['restaures']) $msg .= " (dont {$compteurs['restaures']} restauré(s) depuis la corbeille)";
        $msg .= '.';
        if ($erreurs) $msg .= ' '.count($erreurs).' ligne(s) ignorée(s).';

        return redirect()->route('admin.referentiel-rh.index', $type)->with('success', $msg)->with('import_erreurs', array_slice($erreurs, 0, 30));
    }

    /** Endpoint JSON pour autocomplétion (Tom Select). */
    public function options(Request $request, string $type)
    {
        $meta = $this->meta($type);
        $c = $meta['col'];
        $items = $this->applyTypeFilter($meta['model']::query(), $meta)
            ->when($c['statut'], fn($q) => $q->where($c['statut'], 1))
            ->when($request->q, fn($q, $s) => $q->where($c['libelle'], 'ilike', "%$s%"))
            ->orderBy($c['libelle'])
            ->limit(50)
            ->get();

        return response()->json($items->map(fn($it) => ['id' => $it->getKey(), 'code' => $c['code'] ? $it->{$c['code']} : null, 'libelle' => $it->{$c['libelle']}]));
    }
}
