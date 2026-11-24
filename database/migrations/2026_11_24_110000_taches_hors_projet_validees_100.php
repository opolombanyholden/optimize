<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /** Tâches hors projet déjà validées et terminées : avancement à 100 %. */
    public function up(): void
    {
        DB::table('intranet_taches')->whereNull('projet_id')->whereNull('phase_id')->whereNull('jalon_id')->whereNull('deleted_at')
            ->where('statut_validation', 'approuve')
            ->whereIn('statut_id', DB::table('intranet_statuts')->where('libelle', 'Terminé')->select('id'))
            ->where('avancement', '<', 100)
            ->update(['avancement' => 100]);
    }

    public function down(): void {}
};
