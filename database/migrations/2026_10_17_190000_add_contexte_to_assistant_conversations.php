<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** OKULA : mémoire de la conversation (dernier sujet, paramètres, action en attente de confirmation). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('assistant_conversations', function (Blueprint $t) {
            $t->jsonb('contexte')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('assistant_conversations', function (Blueprint $t) {
            $t->dropColumn('contexte');
        });
    }
};
