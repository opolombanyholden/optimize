<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Tables de valeurs jusque-là sans écran de gestion, rendues administrables via le
 * gestionnaire générique de référentiels : ajout des colonnes manquantes
 * (code, ordre, statut) — additif uniquement, données existantes conservées.
 */
return new class extends Migration {
    /** table => colonnes à ajouter */
    private const AJOUTS = [
        'typesorganisations'           => ['code', 'ordre', 'statut'],
        'intranet_type_evenements'     => ['ordre', 'statut'],
        'intranet_crm_etapes'          => ['code', 'statut'],
        'intranet_secteurs_activite'   => ['statut'],
        'intranet_template_categories' => ['statut'],
        'intranet_wiki_categories'     => ['statut'],
        'mode_reglements'              => ['ordre'],
        'entites'                      => ['ordre', 'statut'],
        'intranet_pays'                => ['statut'],
    ];

    public function up(): void
    {
        foreach (self::AJOUTS as $table => $colonnes) {
            Schema::table($table, function (Blueprint $t) use ($table, $colonnes) {
                if (in_array('code', $colonnes, true) && !Schema::hasColumn($table, 'code'))    $t->string('code', 50)->nullable();
                if (in_array('ordre', $colonnes, true) && !Schema::hasColumn($table, 'ordre'))  $t->integer('ordre')->default(0);
                if (in_array('statut', $colonnes, true) && !Schema::hasColumn($table, 'statut')) $t->smallInteger('statut')->default(1);
            });
        }
        // Modes de règlement hérités : statut vide = actif
        DB::table('mode_reglements')->whereNull('statut')->update(['statut' => 1]);
        // Codes générés pour les lignes existantes sans code (types d'organisation, étapes CRM)
        foreach (['typesorganisations' => 'label', 'intranet_crm_etapes' => 'nom'] as $table => $lib) {
            foreach (DB::table($table)->whereNull('code')->get(['id', $lib]) as $r) {
                $code = strtoupper(\Illuminate\Support\Str::slug((string) $r->$lib, '_')) ?: 'REF_'.$r->id;
                if (DB::table($table)->where('code', $code)->exists()) $code .= '_'.$r->id;
                DB::table($table)->where('id', $r->id)->update(['code' => mb_substr($code, 0, 50)]);
            }
        }
    }

    public function down(): void
    {
        foreach (self::AJOUTS as $table => $colonnes) {
            Schema::table($table, function (Blueprint $t) use ($table, $colonnes) {
                foreach ($colonnes as $c) if (Schema::hasColumn($table, $c)) $t->dropColumn($c);
            });
        }
    }
};
