<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Salles de réunion (Moyens généraux) et demandes d'occupation.
 * Une demande en attente bloque provisoirement le créneau ; le service MG la valide ou la refuse.
 * Une réunion (événement) peut être liée à une demande.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('mg_salles', function (Blueprint $t) {
            $t->id();
            $t->string('nom', 150);
            $t->unsignedSmallInteger('capacite')->nullable();
            $t->string('batiment', 100)->nullable();
            $t->string('etage', 50)->nullable();
            $t->string('localisation', 255)->nullable();
            $t->json('equipements')->nullable();
            $t->text('description')->nullable();
            $t->string('couleur', 9)->default('#0D9488');
            $t->boolean('actif')->default(true);
            $t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamps();
            $t->softDeletes();
        });
        // Nom unique hors corbeille (index partiel, voir CLAUDE.md « Corbeille et unicité »)
        DB::statement('CREATE UNIQUE INDEX mg_salles_nom_unique ON mg_salles (lower(nom)) WHERE deleted_at IS NULL');

        Schema::create('mg_reservations_salles', function (Blueprint $t) {
            $t->id();
            $t->foreignId('salle_id')->constrained('mg_salles')->cascadeOnDelete();
            $t->foreignId('evenement_id')->nullable()->constrained('intranet_evenements')->nullOnDelete();
            $t->string('objet', 255);
            $t->dateTime('debut');
            $t->dateTime('fin');
            $t->unsignedSmallInteger('nb_participants')->nullable();
            $t->text('besoins')->nullable();
            $t->foreignId('demandeur_id')->constrained('users')->cascadeOnDelete();
            $t->string('statut', 20)->default('en_attente');
            $t->foreignId('traite_par')->nullable()->constrained('users')->nullOnDelete();
            $t->dateTime('traite_le')->nullable();
            $t->string('motif', 500)->nullable();
            $t->timestamps();
            $t->index(['salle_id', 'debut', 'fin']);
            $t->index('statut');
        });
        DB::statement("ALTER TABLE mg_reservations_salles ADD CONSTRAINT mg_reservations_salles_statut_check CHECK (statut IN ('en_attente','validee','refusee','annulee'))");
        DB::statement('ALTER TABLE mg_reservations_salles ADD CONSTRAINT mg_reservations_salles_periode_check CHECK (fin > debut)');
    }

    public function down(): void
    {
        Schema::dropIfExists('mg_reservations_salles');
        Schema::dropIfExists('mg_salles');
    }
};
