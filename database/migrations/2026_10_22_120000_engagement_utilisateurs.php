<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Implication des utilisateurs : journal des connexions, activité par jour (pages consultées,
 * minutes actives), récompenses (badges automatiques et gifts décernés par l'administration).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('journal_connexions', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $t->string('ip', 45)->nullable();
            $t->string('appareil', 120)->nullable();
            $t->timestamp('created_at')->useCurrent()->index();
            $t->index(['user_id', 'created_at']);
        });

        Schema::create('activites_jours', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $t->date('jour');
            $t->unsignedInteger('pages')->default(0);
            $t->unsignedInteger('minutes')->default(0);
            $t->timestamp('derniere_activite')->nullable();
            $t->unique(['user_id', 'jour']);
            $t->index('jour');
        });

        Schema::create('recompenses', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $t->string('type', 10);                 // badge | gift
            $t->string('code', 50)->nullable();     // badges : top3, assidu, plume, moteur
            $t->string('titre', 150);
            $t->text('motif')->nullable();
            $t->string('icone', 40)->default('fa-award');
            $t->char('periode', 7)->nullable();     // AAAA-MM
            $t->foreignId('decernee_par')->nullable()->constrained('users')->nullOnDelete();
            $t->unsignedBigInteger('post_id')->nullable();
            $t->timestamps();
            $t->index(['user_id', 'periode']);
        });
        DB::statement("ALTER TABLE recompenses ADD CONSTRAINT recompenses_type_check CHECK (type IN ('badge','gift'))");
        // Un badge automatique n'est attribué qu'une fois par personne et par mois
        DB::statement("CREATE UNIQUE INDEX recompenses_badge_unique ON recompenses (user_id, code, periode) WHERE type = 'badge'");
    }

    public function down(): void
    {
        Schema::dropIfExists('recompenses');
        Schema::dropIfExists('activites_jours');
        Schema::dropIfExists('journal_connexions');
    }
};
