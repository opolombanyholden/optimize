<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Assistant OptimiZe : conversations, messages et apprentissage collaboratif
 * (expressions comprises par le moteur local, enrichies à partir des questions fréquentes).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('assistant_conversations', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $t->string('titre', 200)->nullable();
            $t->timestamps();
            $t->index(['user_id', 'updated_at']);
        });

        Schema::create('assistant_messages', function (Blueprint $t) {
            $t->id();
            $t->foreignId('conversation_id')->constrained('assistant_conversations')->cascadeOnDelete();
            $t->string('role', 12);                    // utilisateur | assistant
            $t->text('contenu');
            $t->string('moteur', 12)->nullable();      // local | claude | aucun
            $t->string('outil', 40)->nullable();
            $t->jsonb('parametres')->nullable();
            $t->jsonb('donnees')->nullable();          // résultats affichés (cartes)
            $t->smallInteger('avis')->nullable();      // 1 utile, -1 pas utile
            $t->timestamps();
            $t->index(['conversation_id', 'id']);
        });
        DB::statement("ALTER TABLE assistant_messages ADD CONSTRAINT assistant_messages_role_check CHECK (role IN ('utilisateur', 'assistant'))");

        // Expressions apprises : question normalisée → outil + paramètres
        Schema::create('assistant_expressions', function (Blueprint $t) {
            $t->id();
            $t->string('expression', 300)->unique();   // question normalisée (minuscules, sans accents)
            $t->string('exemple', 500);                // formulation d'origine
            $t->string('outil', 40);
            $t->jsonb('parametres')->nullable();
            $t->string('source', 12)->default('claude'); // claude | admin | defaut
            $t->string('statut', 12)->default('proposee'); // proposee | validee | rejetee
            $t->unsignedInteger('occurrences')->default(1);
            $t->unsignedInteger('avis_negatifs')->default(0);
            $t->foreignId('valide_par')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamps();
            $t->index(['statut', 'occurrences']);
        });
        DB::statement("ALTER TABLE assistant_expressions ADD CONSTRAINT assistant_expressions_statut_check CHECK (statut IN ('proposee', 'validee', 'rejetee'))");
    }

    public function down(): void
    {
        Schema::dropIfExists('assistant_expressions');
        Schema::dropIfExists('assistant_messages');
        Schema::dropIfExists('assistant_conversations');
    }
};
