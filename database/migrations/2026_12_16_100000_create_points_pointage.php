<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Points de pointage (un QR par lieu) et contrôle de la distance au moment du scan. */
return new class extends Migration {
    public function up(): void
    {
        Schema::create('points_pointage', function (Blueprint $t) {
            $t->id();
            $t->string('nom', 120);
            $t->string('emplacement', 180)->nullable();          // « Hall d'entrée, à côté de l'accueil »
            $t->foreignId('organisation_id')->nullable()->constrained('organisations')->nullOnDelete();
            $t->string('token', 64)->unique();                   // QR imprimé
            $t->string('ecran_token', 64)->unique();             // adresse de l'affichage plein écran
            $t->text('secret');                            // signe les QR renouvelés de l'écran
            $t->boolean('qr_imprime_actif')->default(true);
            $t->boolean('controle_position')->default(true);
            $t->decimal('latitude', 10, 7)->nullable();
            $t->decimal('longitude', 10, 7)->nullable();
            $t->unsignedInteger('rayon')->default(200);          // mètres
            $t->boolean('actif')->default(true);
            $t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $t->softDeletes();
            $t->timestamps();
        });

        // Seule la distance au point est conservée, jamais la position du téléphone
        Schema::table('pointages', function (Blueprint $t) {
            $t->foreignId('point_entree_id')->nullable()->constrained('points_pointage')->nullOnDelete();
            $t->foreignId('point_sortie_id')->nullable()->constrained('points_pointage')->nullOnDelete();
            $t->string('controle_entree', 12)->nullable();       // ok | loin | absente | sans
            $t->string('controle_sortie', 12)->nullable();
            $t->unsignedInteger('distance_entree')->nullable();
            $t->unsignedInteger('distance_sortie')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('pointages', function (Blueprint $t) {
            $t->dropConstrainedForeignId('point_entree_id');
            $t->dropConstrainedForeignId('point_sortie_id');
            $t->dropColumn(['controle_entree', 'controle_sortie', 'distance_entree', 'distance_sortie']);
        });
        Schema::dropIfExists('points_pointage');
    }
};
