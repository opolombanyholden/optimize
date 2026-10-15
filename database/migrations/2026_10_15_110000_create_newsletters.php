<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Newsletters de l'intranet : contenu par blocs (JSON), destinataires (groupes / adresses), envoi via Mail pro. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('intranet_newsletters', function (Blueprint $t) {
            $t->id();
            $t->string('titre', 200);
            $t->string('sujet', 255)->nullable();          // objet du mail (titre par défaut)
            $t->string('chapo', 300)->nullable();          // texte d'aperçu (pré-en-tête)
            $t->unsignedInteger('numero')->nullable();     // attribué à la publication
            $t->string('statut', 20)->default('brouillon'); // brouillon | publiee | envoyee
            $t->jsonb('blocs')->nullable();
            $t->jsonb('destinataires')->nullable();         // jetons tous:0 / liste:12 / entite:3 / equipe:5 et adresses
            $t->foreignId('compte_id')->nullable()->constrained('intranet_mail_comptes')->nullOnDelete();
            $t->longText('html_envoye')->nullable();        // version figée au moment de l'envoi
            $t->unsignedInteger('nb_destinataires')->nullable();
            $t->timestamp('publiee_le')->nullable();
            $t->timestamp('envoyee_le')->nullable();
            $t->foreignId('envoyee_par')->nullable()->constrained('users')->nullOnDelete();
            $t->foreignId('created_by')->constrained('users');
            $t->timestamps();
            $t->softDeletes();
            $t->index(['statut', 'publiee_le']);
        });
        DB::statement("ALTER TABLE intranet_newsletters ADD CONSTRAINT intranet_newsletters_statut_check CHECK (statut IN ('brouillon', 'publiee', 'envoyee'))");
    }

    public function down(): void
    {
        Schema::dropIfExists('intranet_newsletters');
    }
};
