<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('filtres_enregistres', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $t->string('liste', 40);
            $t->string('nom', 60);
            $t->json('parametres');
            $t->timestamps();
            $t->unique(['user_id', 'liste', 'nom']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('filtres_enregistres');
    }
};
