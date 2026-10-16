<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Assistant : formulation de réponse personnalisée pour une expression (ex. « Coordonnées de {nom} »).
 * Les expressions peuvent aussi contenir des variables entre accolades, reprises dans les paramètres.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('assistant_expressions', function (Blueprint $t) {
            $t->string('reponse', 300)->nullable()->after('parametres');
        });
    }

    public function down(): void
    {
        Schema::table('assistant_expressions', function (Blueprint $t) {
            $t->dropColumn('reponse');
        });
    }
};
