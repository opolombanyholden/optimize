<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Commissions d'un projet (groupes de travail de circonstance) et éléments qui leur sont confiés. */
return new class extends Migration
{
    private const ELEMENTS = ['intranet_projet_phases', 'intranet_jalons', 'intranet_taches'];

    public function up(): void
    {
        Schema::create('intranet_projet_commissions', function (Blueprint $t) {
            $t->id();
            $t->foreignId('projet_id')->constrained('intranet_projets')->cascadeOnDelete();
            $t->string('nom', 150);
            $t->text('mission')->nullable();
            $t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamps();
            $t->softDeletes();
        });
        Schema::create('intranet_projet_commission_user', function (Blueprint $t) {
            $t->foreignId('commission_id')->constrained('intranet_projet_commissions')->cascadeOnDelete();
            $t->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $t->string('role', 20)->default('membre');   // responsable | adjoint | membre
            $t->primary(['commission_id', 'user_id']);
            $t->index('user_id');
        });
        foreach (self::ELEMENTS as $table) {
            Schema::table($table, fn(Blueprint $t) => $t->foreignId('commission_id')->nullable()->index()->constrained('intranet_projet_commissions')->nullOnDelete());
        }
    }

    public function down(): void
    {
        foreach (self::ELEMENTS as $table) {
            Schema::table($table, fn(Blueprint $t) => $t->dropConstrainedForeignId('commission_id'));
        }
        Schema::dropIfExists('intranet_projet_commission_user');
        Schema::dropIfExists('intranet_projet_commissions');
    }
};
