<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Bloc-notes personnel (Agenda) : dossiers et notes privées de chaque utilisateur. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('intranet_note_dossiers', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $t->string('nom', 80);
            $t->unsignedInteger('ordre')->default(0);
            $t->timestamps();
            $t->index(['user_id', 'ordre']);
        });

        Schema::create('intranet_notes', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $t->foreignId('dossier_id')->nullable()->constrained('intranet_note_dossiers')->nullOnDelete();
            $t->string('titre', 200)->nullable();
            $t->text('contenu')->nullable();          // HTML nettoyé (éditeur)
            $t->string('couleur', 20)->default('jaune');
            $t->boolean('epinglee')->default(false);
            $t->timestamps();
            $t->softDeletes();                         // corbeille personnelle du bloc-notes
            $t->index(['user_id', 'deleted_at', 'updated_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('intranet_notes');
        Schema::dropIfExists('intranet_note_dossiers');
    }
};
