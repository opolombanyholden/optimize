<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Exporte les données de référence de la base courante (référentiels, organigramme, utilisateurs)
 * en fichiers JSON dans database/seeders/donnees/, rejoués ailleurs par DonneesAnpiSeeder.
 *
 * Le dossier donnees/ n'est pas versionné : il contient des données personnelles
 * (utilisateurs, empreintes de mots de passe). Il voyage uniquement dans le zip de mise en production.
 */
class ExporterDonnees extends Command
{
    protected $signature = 'donnees:exporter
        {--exclure-email=* : Comptes à ne pas exporter (défaut : comptes de démo)}';

    protected $description = 'Exporte référentiels, organisations et utilisateurs en JSON pour DonneesAnpiSeeder';

    /** Tables de référentiel : table => colonnes servant à reconnaître une ligne déjà présente. */
    public const REFERENTIELS = [
        'postes'                       => ['code', 'libelle'],
        'typesorganisations'           => ['code', 'label'],
        'intranet_type_evenements'     => ['nom'],
        'intranet_template_categories' => ['slug', 'nom'],
        'intranet_wiki_categories'     => ['slug', 'nom'],
        'intranet_secteurs_activite'   => ['nom'],
        'intranet_pays'                => ['code_iso2', 'nom'],
        'intranet_crm_etapes'          => ['code', 'nom'],
        'mode_reglements'              => ['code'],
    ];

    private const HORS_EXPORT = ['id', 'created_at', 'updated_at', 'deleted_at'];

    public function handle(): int
    {
        $dossier = database_path('seeders/donnees');
        if (!is_dir($dossier)) mkdir($dossier, 0755, true);

        $ecrire = function (string $nom, array $lignes) use ($dossier) {
            file_put_contents("{$dossier}/{$nom}.json", json_encode($lignes, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
            $this->line(sprintf('  %-32s %5d ligne(s)', $nom, count($lignes)));
        };

        // ── Référentiels simples (aucune clé étrangère) ──
        foreach (array_keys(self::REFERENTIELS) as $table) {
            $q = DB::table($table)->orderBy('id');
            if (Schema::hasColumn($table, 'deleted_at')) $q->whereNull('deleted_at');
            $ecrire($table, $q->get()
                ->map(fn($l) => array_diff_key((array) $l, array_flip(self::HORS_EXPORT)))->all());
        }

        // ── Organigramme : liens par libellé (type, parent) et par email (responsable) ──
        $types = DB::table('typesorganisations')->pluck('label', 'id');
        $orgas = DB::table('organisations')->whereNull('deleted_at')->orderBy('id')->get();
        $labels = $orgas->pluck('label', 'id');
        $emails = DB::table('users')->pluck('email', 'id');
        $ecrire('organisations', $orgas->map(fn($o) => [
            'label'        => $o->label,
            'introduction' => $o->introduction,
            'description'  => $o->description,
            'statut'       => $o->statut,
            'type'         => $types[$o->typesorganisation_id] ?? null,
            'parent'       => $o->peres ? ($labels[$o->peres] ?? null) : null,
            'responsable'  => $o->chefs ? ($emails[$o->chefs] ?? null) : null,
        ])->all());

        // ── Utilisateurs (empreinte du mot de passe conservée, rôles par nom) ──
        $exclus = array_map('mb_strtolower', $this->option('exclure-email') ?: ['admin@optimize.local', 'test@optimize.local']);
        $roles = DB::table('model_has_roles')->join('roles', 'roles.id', '=', 'model_has_roles.role_id')
            ->where('model_type', \App\Models\User::class)->get(['model_id', 'roles.name'])
            ->groupBy('model_id')->map(fn($g) => $g->pluck('name')->values()->all());
        $ecrire('users', DB::table('users')->whereNull('deleted_at')->orderBy('id')->get()
            ->reject(fn($u) => in_array(mb_strtolower($u->email), $exclus, true))
            ->map(fn($u) => [
                'name' => $u->name, 'prenoms' => $u->prenoms, 'email' => $u->email, 'email_secondaire' => $u->email_secondaire,
                'password' => $u->password, 'contact' => $u->contact, 'matricule' => $u->matricule, 'poste' => $u->poste,
                'statut' => $u->statut, 'must_change_password' => (bool) $u->must_change_password,
                'roles' => $roles[$u->id] ?? [],
            ])->values()->all());

        $this->info("Export terminé dans {$dossier}");
        return self::SUCCESS;
    }
}
