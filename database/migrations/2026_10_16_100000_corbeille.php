<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Corbeille :
 *  1. suppression « douce » (deleted_at) pour des contenus encore supprimés définitivement ;
 *  2. journal de corbeille (qui a supprimé quoi, quand) ;
 *  3. contraintes d'unicité limitées aux enregistrements actifs (WHERE deleted_at IS NULL) :
 *     un email, un code, un matricule… redevient disponible dès que l'enregistrement est en corbeille.
 */
return new class extends Migration
{
    private const NOUVELLES_CORBEILLES = [
        'intranet_kpi', 'intranet_jalons', 'intranet_projet_risques', 'intranet_projet_problemes',
        'intranet_projet_changements', 'intranet_projet_lecons', 'intranet_projet_livrables',
        'intranet_projet_parties_prenantes', 'intranet_projet_couts', 'mail_listes',
        'plannings', 'conges_soldes', 'avancements',
    ];

    public function up(): void
    {
        foreach (self::NOUVELLES_CORBEILLES as $table) {
            if (Schema::hasTable($table) && !Schema::hasColumn($table, 'deleted_at')) {
                Schema::table($table, fn(Blueprint $t) => $t->softDeletes());
            }
        }

        Schema::create('corbeille_journal', function (Blueprint $t) {
            $t->id();
            $t->string('modele', 191);                 // classe du modèle
            $t->unsignedBigInteger('modele_id');
            $t->string('libelle', 255)->nullable();     // nom lisible au moment de la suppression
            $t->foreignId('supprime_par')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamp('supprime_le')->useCurrent();
            $t->unique(['modele', 'modele_id']);
            $t->index('supprime_le');
        });

        $this->unicitesPartielles();
    }

    /** Transforme les contraintes / index uniques des tables à corbeille en index partiels (actifs seulement). */
    private function unicitesPartielles(): void
    {
        $uniques = DB::select(<<<'SQL'
            SELECT t.relname AS table_nom, i.relname AS index_nom, pg_get_indexdef(ix.indexrelid) AS def, c.conname AS contrainte
            FROM pg_index ix
            JOIN pg_class i ON i.oid = ix.indexrelid
            JOIN pg_class t ON t.oid = ix.indrelid
            JOIN pg_namespace n ON n.oid = t.relnamespace AND n.nspname = 'public'
            LEFT JOIN pg_constraint c ON c.conindid = ix.indexrelid AND c.contype = 'u'
            WHERE ix.indisunique AND NOT ix.indisprimary AND ix.indpred IS NULL
              AND EXISTS (SELECT 1 FROM information_schema.columns col WHERE col.table_schema = 'public' AND col.table_name = t.relname AND col.column_name = 'deleted_at')
              -- index utilisé par une clé étrangère : on n'y touche pas
              AND NOT EXISTS (SELECT 1 FROM pg_constraint fk WHERE fk.contype = 'f' AND fk.conindid = ix.indexrelid)
        SQL);

        foreach ($uniques as $u) {
            $def = $u->def.' WHERE (deleted_at IS NULL)';
            DB::transaction(function () use ($u, $def) {
                $u->contrainte
                    ? DB::statement("ALTER TABLE \"{$u->table_nom}\" DROP CONSTRAINT \"{$u->contrainte}\"")
                    : DB::statement("DROP INDEX \"{$u->index_nom}\"");
                DB::statement($def);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('corbeille_journal');
        // Index partiels conservés : les rendre de nouveau globaux échouerait dès qu'un doublon existe en corbeille.
    }
};
