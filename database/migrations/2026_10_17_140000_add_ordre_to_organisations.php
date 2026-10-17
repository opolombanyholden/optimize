<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Organisations : ordre d'affichage (annuaire, listes) ; sans ordre, tri alphabétique après les entités ordonnées. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('organisations', function (Blueprint $t) {
            $t->unsignedInteger('ordre')->nullable();
            $t->index(['peres', 'ordre']);
        });
    }

    public function down(): void
    {
        Schema::table('organisations', function (Blueprint $t) {
            $t->dropIndex(['peres', 'ordre']);
            $t->dropColumn('ordre');
        });
    }
};
