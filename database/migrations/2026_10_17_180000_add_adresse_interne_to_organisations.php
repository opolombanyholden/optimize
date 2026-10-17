<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Organisations : adresse interne (bâtiment, étage, n° de porte) et téléphone interne. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('organisations', function (Blueprint $t) {
            $t->string('batiment', 100)->nullable();
            $t->string('etage', 30)->nullable();
            $t->string('porte', 30)->nullable();
            $t->string('tel_interne', 30)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('organisations', function (Blueprint $t) {
            $t->dropColumn(['batiment', 'etage', 'porte', 'tel_interne']);
        });
    }
};
