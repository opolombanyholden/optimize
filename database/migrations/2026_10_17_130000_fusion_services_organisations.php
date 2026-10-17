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
 *  - chaque service existant est rapproché d'une organisation de même nom, ou en devient une
 *  - courriers, objectifs, assignations de dysfonctionnements et listes de diffusion pointent
 *    désormais vers les organisations
 *  - fusion_services_organisations garde la correspondance (retour arrière)
 * La table intranet_services est conservée telle quelle, mais n'est plus utilisée.
 */
return new class extends Migration
{
    private const TYPES = [   // type_entite d'un service → libellé de type d'organisation
        'direction' => 'DIRECTION', 'departement' => 'DIRECTION', 'service' => 'SERVICE',
        'unite' => 'CELLULE/POLE', 'equipe' => 'EQUIPE', 'autre' => 'SERVICE',
    ];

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

        // 1. Correspondance service → organisation (même nom, sinon création)
        $types = DB::table('typesorganisations')->whereNull('deleted_at')->pluck('id', 'label')
            ->mapWithKeys(fn($id, $l) => [mb_strtoupper(trim($l)) => $id]);
        $typeDefaut = $types['SERVICE'] ?? $types->first();
        $services = DB::table('intranet_services')->orderBy('id')->get();
        $map = [];
        foreach ($services as $s) {
            // Même nom, sans tenir compte des majuscules, des accents ni des espaces (« Direction Générale » = « DIRECTION GENERALE »)
            $org = DB::table('organisations')->whereNull('deleted_at')
                ->whereRaw("regexp_replace(translate(lower(trim(label)), 'àâäáãåéèêëíìîïóòôöõúùûüçñ', 'aaaaaaeeeeiiiiooooouuuucn'), '\\s+', ' ', 'g') = ?",
                    [preg_replace('/\s+/', ' ', \Illuminate\Support\Str::lower(\Illuminate\Support\Str::ascii(trim($s->nom))))])
                ->value('id');
            $creee = false;
            if (!$org) {
                if (!$typeDefaut) continue;   // aucune nature d'organisation : rien à rattacher
                $org = DB::table('organisations')->insertGetId([
                    'label' => $s->nom, 'description' => $s->description,
                    'typesorganisation_id' => $types[self::TYPES[$s->type_entite] ?? 'SERVICE'] ?? $typeDefaut,
                    'chefs' => $s->chef_du_service_id, 'statut' => $s->est_actif ? 1 : 0,
                    'created_at' => $s->created_at ?? now(), 'updated_at' => now(),
                    'deleted_at' => $s->deleted_at,
                ]);
                $creee = true;
            }
            // Compléments repris du service quand l'organisation ne les a pas
            $o = DB::table('organisations')->where('id', $org)->first();
            $complements = array_filter([
                'code' => $o->code ?: $s->code, 'email' => $o->email ?: $s->email,
                'telephone' => $o->telephone ?: $s->telephone, 'localisation' => $o->localisation ?: $s->localisation,
                'chefs' => $o->chefs ?: $s->chef_du_service_id,
            ], fn($v) => $v !== null && $v !== '');
            if ($complements) DB::table('organisations')->where('id', $org)->update($complements);
            $map[$s->id] = $org;
            DB::table('fusion_services_organisations')->insert(['service_id' => $s->id, 'organisation_id' => $org, 'creee' => $creee]);
        }
        // Hiérarchie des organisations créées
        foreach ($services as $s) {
            if ($s->parent_id && isset($map[$s->id], $map[$s->parent_id])
                && DB::table('fusion_services_organisations')->where('service_id', $s->id)->value('creee')) {
                DB::table('organisations')->where('id', $map[$s->id])->update(['peres' => $map[$s->parent_id]]);
            }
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
            DB::statement("UPDATE {$table} SET {$colonne} = CASE {$colonne} {$cas} END WHERE {$colonne} IS NOT NULL");
        }
        DB::statement("ALTER TABLE {$table} ADD CONSTRAINT {$table}_{$colonne}_foreign FOREIGN KEY ({$colonne}) REFERENCES {$vers}(id) ON DELETE SET NULL");
    }
};
