<?php

use App\Models\Intranet\Tache;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /** Temps calculés pour les tâches existantes dont les deux dates sont connues (les autres valeurs ne sont pas touchées). */
    public function up(): void
    {
        $d = fn($v) => $v ? Carbon::parse($v) : null;
        DB::table('intranet_taches')->orderBy('id')->get(['id', 'date_debut', 'date_fin', 'date_debut_reelle', 'date_fin_reelle'])->each(function ($t) use ($d) {
            $maj = array_filter([
                'heures_estimees' => Tache::heuresEntre($d($t->date_debut), $d($t->date_fin)),
                'temps_reel_heures' => Tache::heuresEntre($d($t->date_debut_reelle), $d($t->date_fin_reelle)),
            ], fn($v) => $v !== null);
            if ($maj) DB::table('intranet_taches')->where('id', $t->id)->update($maj);
        });
    }

    public function down(): void {}
};
