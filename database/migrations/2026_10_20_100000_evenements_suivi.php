<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Suivi des événements par leur créateur : a eu lieu, reporté (date d'origine conservée), annulé.
 * Anciens statuts : « terminé » → « a eu lieu », « en cours » → « prévu » (l'état « en cours » se déduit des dates).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('intranet_evenements', function (Blueprint $t) {
            $t->text('statut_note')->nullable();          // compte rendu (a eu lieu) ou motif (reporté, annulé)
            $t->timestamp('statut_le')->nullable();
            $t->foreignId('statut_par')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamp('date_initiale')->nullable();   // date d'origine d'un événement reporté
        });
        DB::table('intranet_evenements')->where('statut', 'termine')->update(['statut' => 'tenu']);
        DB::table('intranet_evenements')->where(fn($q) => $q->whereNull('statut')->orWhereNotIn('statut', ['prevu', 'tenu', 'reporte', 'annule']))->update(['statut' => 'prevu']);
        DB::statement("ALTER TABLE intranet_evenements ALTER COLUMN statut SET DEFAULT 'prevu'");
        DB::statement("ALTER TABLE intranet_evenements ADD CONSTRAINT intranet_evenements_statut_check CHECK (statut IN ('prevu', 'tenu', 'reporte', 'annule'))");
    }

    public function down(): void
    {
        DB::statement('ALTER TABLE intranet_evenements DROP CONSTRAINT IF EXISTS intranet_evenements_statut_check');
        DB::table('intranet_evenements')->where('statut', 'tenu')->update(['statut' => 'termine']);
        DB::table('intranet_evenements')->where('statut', 'reporte')->update(['statut' => 'prevu']);
        Schema::table('intranet_evenements', function (Blueprint $t) {
            $t->dropConstrainedForeignId('statut_par');
            $t->dropColumn(['statut_note', 'statut_le', 'date_initiale']);
        });
    }
};
