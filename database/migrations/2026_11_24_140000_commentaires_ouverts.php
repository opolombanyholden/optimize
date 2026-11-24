<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** Commentaires ouverts sur tous les contenus existants (chaque auteur peut ensuite les fermer sur le sien). */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('intranet_publications')->where('commentaires_actifs', false)->update(['commentaires_actifs' => true]);
    }

    public function down(): void {}
};
