<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Enregistrements audio des discussions, attachés à une note du bloc-notes (stockage privé). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('intranet_note_audios', function (Blueprint $t) {
            $t->id();
            $t->foreignId('note_id')->constrained('intranet_notes')->cascadeOnDelete();
            $t->string('chemin', 255);                 // disque « local » (privé)
            $t->string('mime', 60);
            $t->unsignedInteger('taille');             // octets
            $t->unsignedInteger('duree')->nullable();  // secondes
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('intranet_note_audios');
    }
};
