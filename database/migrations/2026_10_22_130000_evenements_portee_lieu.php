<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Événement interne ou externe. Interne : bureau privé, ou salle des Moyens généraux (réservation
 * soumise à validation). Les événements existants deviennent « interne » ; ceux qui ont déjà une
 * demande de salle passent en « salle », les autres sont à préciser à leur prochaine modification.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('intranet_evenements', function (Blueprint $t) {
            $t->string('portee', 10)->default('interne');
            $t->string('lieu_type', 10)->nullable();
        });
        DB::statement("ALTER TABLE intranet_evenements ADD CONSTRAINT intranet_evenements_portee_check CHECK (portee IN ('interne','externe'))");
        DB::statement("ALTER TABLE intranet_evenements ADD CONSTRAINT intranet_evenements_lieu_type_check CHECK (lieu_type IS NULL OR lieu_type IN ('bureau','salle'))");
        DB::statement("UPDATE intranet_evenements e SET lieu_type = 'salle' WHERE EXISTS (SELECT 1 FROM mg_reservations_salles r WHERE r.evenement_id = e.id AND r.statut IN ('en_attente','validee'))");
    }

    public function down(): void
    {
        DB::statement('ALTER TABLE intranet_evenements DROP CONSTRAINT IF EXISTS intranet_evenements_lieu_type_check');
        DB::statement('ALTER TABLE intranet_evenements DROP CONSTRAINT IF EXISTS intranet_evenements_portee_check');
        Schema::table('intranet_evenements', fn(Blueprint $t) => $t->dropColumn(['portee', 'lieu_type']));
    }
};
