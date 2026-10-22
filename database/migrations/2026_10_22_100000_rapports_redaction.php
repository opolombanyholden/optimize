<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Rédaction : comptes rendus, rapports de réunion et de mission.
 *  - types : la contrainte de la base n'acceptait pas les codes du formulaire (cr, pv, note, memo) →
 *    alignée, avec les nouveaux types « reunion » et « mission » (anciens codes conservés) ;
 *  - lien vers une mission RH ;
 *  - actions à mener (libellé, responsable, échéance, tâche créée).
 */
return new class extends Migration
{
    private const TYPES = ['rapport', 'cr', 'pv', 'note', 'memo', 'reunion', 'mission', 'compte_rendu', 'note_interne', 'synthese'];

    public function up(): void
    {
        DB::statement('ALTER TABLE intranet_rapports DROP CONSTRAINT IF EXISTS intranet_rapports_type_check');
        DB::statement("ALTER TABLE intranet_rapports ADD CONSTRAINT intranet_rapports_type_check CHECK (type IN ('".implode("','", self::TYPES)."'))");

        Schema::table('intranet_rapports', function (Blueprint $t) {
            $t->foreignId('mission_id')->nullable()->constrained('missions')->nullOnDelete();
            $t->json('actions')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('intranet_rapports', function (Blueprint $t) {
            $t->dropConstrainedForeignId('mission_id');
            $t->dropColumn('actions');
        });
        DB::statement('ALTER TABLE intranet_rapports DROP CONSTRAINT IF EXISTS intranet_rapports_type_check');
        DB::statement("ALTER TABLE intranet_rapports ADD CONSTRAINT intranet_rapports_type_check CHECK (type IN ('rapport','compte_rendu','note_interne','synthese'))");
    }
};
