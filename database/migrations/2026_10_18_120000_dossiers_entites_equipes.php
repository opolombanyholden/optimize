<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Dossier GED (Ressources) propre à une entité de l'organigramme ou à une équipe de travail.
 * Un seul dossier actif par entité / par équipe (index partiels, la corbeille libère la place).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('intranet_ressources', function (Blueprint $t) {
            $t->foreignId('organisation_id')->nullable()->constrained('organisations')->nullOnDelete();
            $t->foreignId('groupe_id')->nullable()->constrained('intranet_groupes')->nullOnDelete();
        });
        DB::statement('CREATE UNIQUE INDEX intranet_ressources_dossier_organisation_unique ON intranet_ressources (organisation_id) WHERE organisation_id IS NOT NULL AND deleted_at IS NULL');
        DB::statement('CREATE UNIQUE INDEX intranet_ressources_dossier_groupe_unique ON intranet_ressources (groupe_id) WHERE groupe_id IS NOT NULL AND deleted_at IS NULL');
    }

    public function down(): void
    {
        DB::statement('DROP INDEX IF EXISTS intranet_ressources_dossier_organisation_unique');
        DB::statement('DROP INDEX IF EXISTS intranet_ressources_dossier_groupe_unique');
        Schema::table('intranet_ressources', function (Blueprint $t) {
            $t->dropConstrainedForeignId('organisation_id');
            $t->dropConstrainedForeignId('groupe_id');
        });
    }
};
