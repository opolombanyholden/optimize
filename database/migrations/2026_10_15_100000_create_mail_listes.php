<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Listes de diffusion du Mail pro : membres (collaborateurs, contacts CRM, adresses libres) et partage. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('mail_listes', function (Blueprint $t) {
            $t->id();
            $t->string('nom', 150);
            $t->string('description', 500)->nullable();
            $t->foreignId('proprietaire_id')->constrained('users')->cascadeOnDelete();
            $t->string('visibilite', 20)->default('privee'); // privee | partagee | publique
            $t->timestamps();
            $t->index(['proprietaire_id', 'visibilite']);
        });
        DB::statement("ALTER TABLE mail_listes ADD CONSTRAINT mail_listes_visibilite_check CHECK (visibilite IN ('privee', 'partagee', 'publique'))");

        Schema::create('mail_liste_membres', function (Blueprint $t) {
            $t->id();
            $t->foreignId('liste_id')->constrained('mail_listes')->cascadeOnDelete();
            $t->string('type', 20); // collaborateur | contact | externe
            $t->foreignId('user_id')->nullable()->constrained('users')->cascadeOnDelete();
            $t->foreignId('contact_id')->nullable()->constrained('intranet_contacts')->cascadeOnDelete();
            $t->string('email', 255);
            $t->string('nom', 200)->nullable();
            $t->timestamps();
            $t->unique(['liste_id', 'email']);
        });
        DB::statement("ALTER TABLE mail_liste_membres ADD CONSTRAINT mail_liste_membres_type_check CHECK (type IN ('collaborateur', 'contact', 'externe'))");

        // Partage d'une liste « partagée » : avec des personnes, des entités ou des équipes de l'annuaire
        Schema::create('mail_liste_acces', function (Blueprint $t) {
            $t->id();
            $t->foreignId('liste_id')->constrained('mail_listes')->cascadeOnDelete();
            $t->string('type', 20); // user | entite | equipe
            $t->unsignedBigInteger('cible_id');
            $t->timestamps();
            $t->unique(['liste_id', 'type', 'cible_id']);
        });
        DB::statement("ALTER TABLE mail_liste_acces ADD CONSTRAINT mail_liste_acces_type_check CHECK (type IN ('user', 'entite', 'equipe'))");
    }

    public function down(): void
    {
        Schema::dropIfExists('mail_liste_acces');
        Schema::dropIfExists('mail_liste_membres');
        Schema::dropIfExists('mail_listes');
    }
};
