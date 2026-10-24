<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Challenge d'adoption (« Les plus actifs ») : barème hebdomadaire plafonné (parcours interne + ambassadeur),
 * journal des points, missions, déclarations ambassadeur, palmarès mensuel et contestations ;
 * sondages / quiz et boîte à idées, qui alimentent le challenge.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('challenges', function (Blueprint $t) {
            $t->id();
            $t->string('nom');
            $t->string('signature')->nullable();
            $t->date('debut');
            $t->date('fin');
            $t->boolean('actif')->default(true);
            $t->unsignedInteger('cagnotte')->default(0);     // FCFA par mois
            $t->json('bareme');                              // actions : points, plafond, parcours
            $t->json('prix');                                // prix mensuels : code, libellé, montant
            $t->json('regles')->nullable();                  // seuils (tirage, consultation utile…)
            $t->text('reglement')->nullable();               // texte affiché aux agents
            $t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamps();
        });
        DB::statement('ALTER TABLE challenges ADD CONSTRAINT challenges_dates CHECK (fin >= debut)');

        Schema::create('challenge_participations', function (Blueprint $t) {
            $t->id();
            $t->foreignId('challenge_id')->constrained()->cascadeOnDelete();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->boolean('ambassadeur')->default(false);      // volet réseaux sociaux : volontaire
            $t->timestamp('ambassadeur_le')->nullable();
            $t->timestamps();
            $t->unique(['challenge_id', 'user_id']);
        });

        Schema::create('challenge_missions', function (Blueprint $t) {
            $t->id();
            $t->foreignId('challenge_id')->constrained()->cascadeOnDelete();
            $t->string('titre');
            $t->text('description')->nullable();
            $t->string('parcours', 10);                      // interne | externe
            $t->string('action', 30)->nullable();            // action du barème concernée
            $t->string('lien', 500)->nullable();             // page interne ou publication officielle à relayer
            $t->date('debut');
            $t->date('fin');
            $t->timestamp('publiee_le')->nullable();
            $t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamps();
        });
        DB::statement("ALTER TABLE challenge_missions ADD CONSTRAINT challenge_missions_parcours CHECK (parcours IN ('interne','externe'))");
        DB::statement('ALTER TABLE challenge_missions ADD CONSTRAINT challenge_missions_dates CHECK (fin >= debut)');

        // Journal des points : une ligne par action comptée (traçabilité, historique, corrections)
        Schema::create('challenge_points', function (Blueprint $t) {
            $t->id();
            $t->foreignId('challenge_id')->constrained()->cascadeOnDelete();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->string('parcours', 10);                      // interne | externe
            $t->string('action', 30);                        // action du barème, ou « correction » (hors plafonds)
            $t->smallInteger('points');                      // négatif possible pour une correction
            $t->date('jour');
            $t->date('semaine');                             // lundi de la semaine
            $t->string('source_type', 120)->nullable();
            $t->unsignedBigInteger('source_id')->nullable();
            $t->string('libelle', 255)->nullable();
            $t->string('motif', 500)->nullable();            // obligatoire pour une correction
            $t->foreignId('cree_par')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamps();
            $t->index(['challenge_id', 'semaine']);
            $t->index(['user_id', 'semaine']);
        });
        DB::statement("ALTER TABLE challenge_points ADD CONSTRAINT challenge_points_parcours CHECK (parcours IN ('interne','externe'))");
        // Une action n'est comptée qu'une fois
        DB::statement('CREATE UNIQUE INDEX challenge_points_unique ON challenge_points (challenge_id, user_id, action, source_type, source_id) WHERE source_id IS NOT NULL');

        Schema::create('challenge_declarations', function (Blueprint $t) {
            $t->id();
            $t->foreignId('challenge_id')->constrained()->cascadeOnDelete();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->string('action', 30);
            $t->foreignId('mission_id')->nullable()->constrained('challenge_missions')->nullOnDelete();
            $t->string('reseau', 20)->nullable();
            $t->string('lien', 500)->nullable();
            $t->text('texte')->nullable();
            $t->string('preuve_path')->nullable();
            $t->date('fait_le');
            $t->string('statut', 12)->default('en_attente');
            $t->string('motif', 500)->nullable();
            $t->foreignId('traite_par')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamp('traite_le')->nullable();
            $t->timestamps();
            $t->index(['challenge_id', 'statut']);
        });
        DB::statement("ALTER TABLE challenge_declarations ADD CONSTRAINT challenge_declarations_statut CHECK (statut IN ('en_attente','validee','refusee'))");

        Schema::create('challenge_palmares', function (Blueprint $t) {
            $t->id();
            $t->foreignId('challenge_id')->constrained()->cascadeOnDelete();
            $t->char('periode', 7);                          // AAAA-MM
            $t->string('statut', 12)->default('provisoire');
            $t->json('lignes');                              // prix attribués
            $t->json('tirage')->nullable();                  // éligibles, graine, tirés
            $t->timestamp('publie_le')->nullable();
            $t->timestamp('contestation_jusqu_au')->nullable();
            $t->timestamp('valide_le')->nullable();
            $t->foreignId('valide_par')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamps();
            $t->unique(['challenge_id', 'periode']);
        });
        DB::statement("ALTER TABLE challenge_palmares ADD CONSTRAINT challenge_palmares_statut CHECK (statut IN ('provisoire','definitif'))");

        Schema::create('challenge_contestations', function (Blueprint $t) {
            $t->id();
            $t->foreignId('palmares_id')->constrained('challenge_palmares')->cascadeOnDelete();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->text('message');
            $t->string('statut', 12)->default('ouverte');
            $t->text('reponse')->nullable();
            $t->foreignId('traite_par')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamp('traite_le')->nullable();
            $t->timestamps();
        });
        DB::statement("ALTER TABLE challenge_contestations ADD CONSTRAINT challenge_contestations_statut CHECK (statut IN ('ouverte','acceptee','rejetee'))");

        // ── Sondages et quiz ──
        Schema::create('sondages', function (Blueprint $t) {
            $t->id();
            $t->string('titre');
            $t->text('description')->nullable();
            $t->string('type', 10)->default('sondage');      // sondage | quiz
            $t->boolean('anonyme')->default(false);
            $t->string('resultats', 15)->default('apres_reponse');
            $t->timestamp('ouvert_du')->nullable();
            $t->timestamp('ouvert_au')->nullable();
            $t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamps();
            $t->softDeletes();
        });
        DB::statement("ALTER TABLE sondages ADD CONSTRAINT sondages_type CHECK (type IN ('sondage','quiz'))");
        DB::statement("ALTER TABLE sondages ADD CONSTRAINT sondages_resultats CHECK (resultats IN ('apres_reponse','apres_cloture','organisateur'))");

        Schema::create('sondage_questions', function (Blueprint $t) {
            $t->id();
            $t->foreignId('sondage_id')->constrained()->cascadeOnDelete();
            $t->string('libelle', 500);
            $t->string('type', 10)->default('unique');       // unique | multiple | texte
            $t->boolean('obligatoire')->default(true);
            $t->unsignedSmallInteger('ordre')->default(0);
            $t->timestamps();
        });
        DB::statement("ALTER TABLE sondage_questions ADD CONSTRAINT sondage_questions_type CHECK (type IN ('unique','multiple','texte'))");

        Schema::create('sondage_options', function (Blueprint $t) {
            $t->id();
            $t->foreignId('question_id')->constrained('sondage_questions')->cascadeOnDelete();
            $t->string('libelle', 255);
            $t->boolean('correcte')->default(false);
            $t->unsignedSmallInteger('ordre')->default(0);
        });

        Schema::create('sondage_reponses', function (Blueprint $t) {
            $t->id();
            $t->foreignId('sondage_id')->constrained()->cascadeOnDelete();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->unsignedSmallInteger('score')->nullable();   // quiz : bonnes réponses
            $t->unsignedSmallInteger('total')->nullable();
            $t->timestamps();
            $t->unique(['sondage_id', 'user_id']);
        });

        Schema::create('sondage_reponse_details', function (Blueprint $t) {
            $t->id();
            $t->foreignId('reponse_id')->constrained('sondage_reponses')->cascadeOnDelete();
            $t->foreignId('question_id')->constrained('sondage_questions')->cascadeOnDelete();
            $t->foreignId('option_id')->nullable()->constrained('sondage_options')->cascadeOnDelete();
            $t->text('texte')->nullable();
        });

        // ── Boîte à idées ──
        Schema::create('idees', function (Blueprint $t) {
            $t->id();
            $t->string('titre');
            $t->text('description');
            $t->string('categorie', 40)->nullable();
            $t->string('statut', 12)->default('proposee');
            $t->text('reponse')->nullable();
            $t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $t->foreignId('traite_par')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamp('traite_le')->nullable();
            $t->timestamps();
            $t->softDeletes();
        });
        DB::statement("ALTER TABLE idees ADD CONSTRAINT idees_statut CHECK (statut IN ('proposee','en_etude','validee','realisee','rejetee'))");
    }

    public function down(): void
    {
        foreach (['idees', 'sondage_reponse_details', 'sondage_reponses', 'sondage_options', 'sondage_questions', 'sondages',
                  'challenge_contestations', 'challenge_palmares', 'challenge_declarations', 'challenge_points',
                  'challenge_missions', 'challenge_participations', 'challenges'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
