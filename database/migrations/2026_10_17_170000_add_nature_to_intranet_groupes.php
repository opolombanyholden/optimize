<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Équipes de travail (annuaire) : pérennes ou ponctuelles (circonstance, avec période).
 * Les équipes formelles sont les entités de l'organigramme (organisations), sans table dédiée.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('intranet_groupes', function (Blueprint $t) {
            $t->string('nature', 20)->default('perenne');
            $t->date('date_debut')->nullable();
            $t->date('date_fin')->nullable();
        });
        DB::statement("ALTER TABLE intranet_groupes ADD CONSTRAINT intranet_groupes_nature_check CHECK (nature IN ('perenne', 'ponctuelle'))");
    }

    public function down(): void
    {
        DB::statement('ALTER TABLE intranet_groupes DROP CONSTRAINT IF EXISTS intranet_groupes_nature_check');
        Schema::table('intranet_groupes', function (Blueprint $t) {
            $t->dropColumn(['nature', 'date_debut', 'date_fin']);
        });
    }
};
