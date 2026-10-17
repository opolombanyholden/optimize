<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * OKULA : connexions personnelles à une IA (Claude ou ChatGPT) avec la clé API de l'utilisateur.
 * La clé est chiffrée (APP_KEY) ; elle ne sert qu'aux questions de son propriétaire.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('assistant_connexions', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $t->string('fournisseur', 20);
            $t->text('cle');                          // chiffrée
            $t->string('cle_fin', 8)->nullable();     // 4 derniers caractères, pour l'affichage
            $t->string('modele', 100);
            $t->boolean('actif')->default(true);
            $t->boolean('auto')->default(true);       // répondre directement quand le moteur local ne comprend pas
            $t->timestamp('verifie_le')->nullable();
            $t->timestamps();
            $t->unique(['user_id', 'fournisseur']);
        });
        DB::statement("ALTER TABLE assistant_connexions ADD CONSTRAINT assistant_connexions_fournisseur_check CHECK (fournisseur IN ('anthropic', 'openai'))");
    }

    public function down(): void
    {
        Schema::dropIfExists('assistant_connexions');
    }
};
