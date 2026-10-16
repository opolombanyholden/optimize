<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Assistant : déclinaisons d'une expression (autres formulations de la même question,
 * ex. « liste des agents », « donne moi la liste des collaborateurs »…), normalisées.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('assistant_expressions', function (Blueprint $t) {
            $t->jsonb('declinaisons')->nullable()->after('expression');
        });
    }

    public function down(): void
    {
        Schema::table('assistant_expressions', function (Blueprint $t) {
            $t->dropColumn('declinaisons');
        });
    }
};
