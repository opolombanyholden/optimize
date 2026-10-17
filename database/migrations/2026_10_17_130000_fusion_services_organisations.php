<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Une seule structure de l'organisation : les « services » de l'annuaire (intranet_services)
 * sont fusionnés dans les organisations (Système → Organisations).
 *
 *  - organisation_user : collaborateurs rattachés à une entité (ex-intranet_service_user)
 *  - chaque service existant est rapproché de l'organisation de même nom ; sans correspondance, il est
 *    laissé de côté et ses liens sont détachés (aucune entité n'est créée dans l'organigramme)
 *  - courriers, objectifs, assignations de dysfonctionnements et listes de diffusion pointent
 *    désormais vers les organisations
 *  - fusion_services_organisations garde la correspondance (retour arrière)
 * La table intranet_services est conservée telle quelle, mais n'est plus utilisée.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('organisations', function (Blueprint $t) {
            $t->string('code', 20)->nullable();
            $t->string('email')->nullable();
            $t->string('telephone', 50)->nullable();
            $t->string('localisation')->nullable();
        });

        Schema::create('organisation_user', function (Blueprint $t) {
            $t->id();
            $t->foreignId('organisation_id')->constrained('organisations')->cascadeOnDelete();
            $t->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $t->string('poste', 150)->nullable();
            $t->boolean('est_principal')->default(false);
            $t->date('date_arrivee')->nullable();
            $t->date('date_depart')->nullable();
            $t->timestamps();
            $t->unique(['organisation_id', 'user_id']);
            $t->index('user_id');
        });

        Schema::create('fusion_services_organisations', function (Blueprint $t) {
            $t->unsignedBigInteger('service_id')->primary();
            $t->unsignedBigInteger('organisation_id');
            $t->boolean('creee')->default(false);   // organisation créée par la fusion (supprimée au retour arrière)
        });

        // 1. Correspondance service → organisation de même nom (sans tenir compte des majuscules, accents, espaces).
        //    Aucune entité n'est créée et l'organisation existante n'est pas modifiée : la structure officielle
        //    reste celle de Système → Organisations. Un service sans correspondance est laissé de côté
        //    (ses liens sont détachés : membres, objectifs, courriers, assignations, partages).
        $map = [];
        foreach (DB::table('intranet_services')->orderBy('id')->get() as $s) {
            $org = DB::table('organisations')->whereNull('deleted_at')
                ->whereRaw("regexp_replace(translate(lower(trim(label)), 'àâäáãåéèêëíìîïóòôöõúùûüçñ', 'aaaaaaeeeeiiiiooooouuuucn'), '\\s+', ' ', 'g') = ?",
                    [preg_replace('/\s+/', ' ', \Illuminate\Support\Str::lower(\Illuminate\Support\Str::ascii(trim($s->nom))))])
                ->value('id');
            if (!$org) continue;
            $map[$s->id] = $org;
            DB::table('fusion_services_organisations')->insert(['service_id' => $s->id, 'organisation_id' => $org, 'creee' => false]);
        }

        // 2. Membres
        foreach (DB::table('intranet_service_user')->get() as $m) {
            if (!isset($map[$m->service_id])) continue;
            DB::table('organisation_user')->insertOrIgnore([
                'organisation_id' => $map[$m->service_id], 'user_id' => $m->user_id, 'poste' => $m->poste,
                'est_principal' => (bool) $m->est_principal, 'date_arrivee' => $m->date_arrivee, 'date_depart' => $m->date_depart,
                'created_at' => $m->created_at ?? now(), 'updated_at' => now(),
            ]);
        }

        // 3. Clés étrangères : intranet_services → organisations
        $this->repointer($map, 'intranet_courriers', 'service_destinataire_id', 'intranet_services', 'organisations');
        $this->repointer($map, 'intranet_courriers', 'service_expediteur_id', 'intranet_services', 'organisations');
        $this->repointer($map, 'intranet_objectifs', 'service_id', 'intranet_services', 'organisations');

        // 4. Assignations de dysfonctionnements à un « service » → à l'entité correspondante
        foreach (DB::table('dysfonctionnement_assignations')->where('assignable_type', 'App\\Models\\Intranet\\Service')->get(['id', 'assignable_id']) as $a) {
            isset($map[$a->assignable_id])
                ? DB::table('dysfonctionnement_assignations')->where('id', $a->id)->update(['assignable_type' => 'App\\Models\\Organisation', 'assignable_id' => $map[$a->assignable_id]])
                : DB::table('dysfonctionnement_assignations')->where('id', $a->id)->delete();
        }

        // 5. Partage des listes de diffusion avec une entité
        foreach (DB::table('mail_liste_acces')->where('type', 'entite')->get(['id', 'cible_id']) as $a) {
            isset($map[$a->cible_id])
                ? DB::table('mail_liste_acces')->where('id', $a->id)->update(['cible_id' => $map[$a->cible_id]])
                : DB::table('mail_liste_acces')->where('id', $a->id)->delete();
        }
    }

    public function down(): void
    {
        $inverse = DB::table('fusion_services_organisations')->pluck('service_id', 'organisation_id')->all();
        $this->repointer($inverse, 'intranet_courriers', 'service_destinataire_id', 'organisations', 'intranet_services');
        $this->repointer($inverse, 'intranet_courriers', 'service_expediteur_id', 'organisations', 'intranet_services');
        $this->repointer($inverse, 'intranet_objectifs', 'service_id', 'organisations', 'intranet_services');
        foreach (DB::table('dysfonctionnement_assignations')->where('assignable_type', 'App\\Models\\Organisation')->get(['id', 'assignable_id']) as $a) {
            if (isset($inverse[$a->assignable_id])) DB::table('dysfonctionnement_assignations')->where('id', $a->id)
                ->update(['assignable_type' => 'App\\Models\\Intranet\\Service', 'assignable_id' => $inverse[$a->assignable_id]]);
        }
        foreach (DB::table('mail_liste_acces')->where('type', 'entite')->get(['id', 'cible_id']) as $a) {
            isset($inverse[$a->cible_id])
                ? DB::table('mail_liste_acces')->where('id', $a->id)->update(['cible_id' => $inverse[$a->cible_id]])
                : DB::table('mail_liste_acces')->where('id', $a->id)->delete();
        }
        $creees = DB::table('fusion_services_organisations')->where('creee', true)->pluck('organisation_id');
        DB::table('organisations')->whereIn('id', $creees)->update(['peres' => null]);
        DB::table('organisations')->whereIn('peres', $creees)->update(['peres' => null]);
        DB::table('organisations')->whereIn('id', $creees)->delete();
        Schema::dropIfExists('fusion_services_organisations');
        Schema::dropIfExists('organisation_user');
        Schema::table('organisations', function (Blueprint $t) {
            $t->dropColumn(['code', 'email', 'telephone', 'localisation']);
        });
    }

    /** Remplace la clé étrangère d'une colonne (ancienne table → nouvelle) en convertissant les valeurs. */
    private function repointer(array $map, string $table, string $colonne, string $de, string $vers): void
    {
        if (!Schema::hasColumn($table, $colonne)) return;
        foreach (DB::select("SELECT tc.constraint_name FROM information_schema.table_constraints tc
                JOIN information_schema.key_column_usage k ON k.constraint_name = tc.constraint_name AND k.table_name = tc.table_name
                JOIN information_schema.constraint_column_usage c ON c.constraint_name = tc.constraint_name
                WHERE tc.constraint_type = 'FOREIGN KEY' AND tc.table_name = ? AND k.column_name = ? AND c.table_name = ?", [$table, $colonne, $de]) as $fk) {
            DB::statement("ALTER TABLE {$table} DROP CONSTRAINT \"{$fk->constraint_name}\"");
        }
        // Conversion en une passe (CASE) pour éviter les collisions d'identifiants
        $valeurs = DB::table($table)->whereNotNull($colonne)->distinct()->pluck($colonne)->all();
        if ($valeurs) {
            $cas = implode(' ', array_map(fn($v) => 'WHEN '.(int) $v.' THEN '.(isset($map[$v]) ? (int) $map[$v] : 'NULL'), $valeurs));
            DB::statement("UPDATE {$table} SET {$colonne} = CASE {$colonne} {$cas} END::bigint WHERE {$colonne} IS NOT NULL");
        }
        DB::statement("ALTER TABLE {$table} ADD CONSTRAINT {$table}_{$colonne}_foreign FOREIGN KEY ({$colonne}) REFERENCES {$vers}(id) ON DELETE SET NULL");
    }
};
