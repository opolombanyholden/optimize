<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** Commentaires ouverts par défaut sur tout contenu publié (les contenus existants gardent leur réglage). */
return new class extends Migration
{
    public function up(): void
    {
        DB::statement('ALTER TABLE intranet_publications ALTER COLUMN commentaires_actifs SET DEFAULT true');
    }

    public function down(): void
    {
        DB::statement('ALTER TABLE intranet_publications ALTER COLUMN commentaires_actifs SET DEFAULT false');
    }
};
