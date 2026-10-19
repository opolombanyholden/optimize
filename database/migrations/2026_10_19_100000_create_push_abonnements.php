<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Notifications push : un abonnement par appareil (navigateur ou application installée) et par utilisateur. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('push_abonnements', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $t->text('endpoint');
            $t->char('endpoint_hash', 64)->unique();     // sha256 de l'endpoint (trop long pour un index)
            $t->string('cle_p256dh', 255);
            $t->string('cle_auth', 255);
            $t->string('appareil', 120)->nullable();     // « Chrome · Android », « Safari · iPhone »…
            $t->timestamp('dernier_envoi_at')->nullable();
            $t->timestamps();
            $t->index('user_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('push_abonnements');
    }
};
