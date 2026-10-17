<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Organisations : position sur la carte et croquis (plan d'accès) téléversé. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('organisations', function (Blueprint $t) {
            $t->decimal('latitude', 10, 7)->nullable();
            $t->decimal('longitude', 10, 7)->nullable();
            $t->string('croquis')->nullable();       // chemin sur le disque public
            $t->string('croquis_nom')->nullable();   // nom d'origine du fichier
        });
    }

    public function down(): void
    {
        Schema::table('organisations', function (Blueprint $t) {
            $t->dropColumn(['latitude', 'longitude', 'croquis', 'croquis_nom']);
        });
    }
};
