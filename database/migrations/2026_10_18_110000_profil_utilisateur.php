<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

/**
 * « Mon profil » : chaque collaborateur complète lui-même son profil, directement dans la GRH.
 *  - validation des photos de profil par les RH / administrateurs (users.photo_*)
 *  - contact en cas d'urgence = affilié RH marqué (affilies.contact_urgence)
 *  - compétences et qualifications GRH : preuves (référent) + saisie par le collaborateur
 *  - nouvelle entité GRH : expériences professionnelles (droits calqués sur les compétences)
 *  - droit validate:photo (super-admin, admin, rh-admin)
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $t) {
            $t->string('photo_statut', 20)->nullable();
            $t->string('photo_motif', 255)->nullable();
            $t->foreignId('photo_controle_par')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamp('photo_controle_le')->nullable();
        });
        DB::statement("ALTER TABLE users ADD CONSTRAINT users_photo_statut_check CHECK (photo_statut IN ('en_attente', 'validee', 'refusee'))");
        // Photos déjà présentes : considérées comme validées (déposées par les RH)
        DB::table('users')->whereNotNull('profile_photo_path')->update(['photo_statut' => 'validee']);

        Schema::table('affilies', function (Blueprint $t) {
            $t->boolean('contact_urgence')->default(false);
        });

        foreach (['competences', 'qualifications'] as $table) {
            Schema::table($table, function (Blueprint $t) {
                $t->string('preuve_nom', 150)->nullable();       // référent à contacter
                $t->string('preuve_fonction', 150)->nullable();
                $t->string('preuve_contact', 150)->nullable();   // téléphone ou email du référent
                $t->boolean('declare_par_employe')->default(false);
            });
        }

        Schema::create('experiences_professionnelles', function (Blueprint $t) {
            $t->id();
            $t->foreignId('employee_id')->constrained('employees')->cascadeOnDelete();
            $t->string('poste', 200);
            $t->string('employeur', 200);
            $t->string('lieu', 150)->nullable();
            $t->date('debut')->nullable();
            $t->date('fin')->nullable();
            $t->boolean('en_cours')->default(false);
            $t->text('description')->nullable();
            $t->string('preuve_nom', 150)->nullable();
            $t->string('preuve_fonction', 150)->nullable();
            $t->string('preuve_contact', 150)->nullable();
            $t->boolean('declare_par_employe')->default(false);
            $t->integer('statut')->default(1);
            $t->json('extra_attributes')->nullable();
            $t->softDeletes();
            $t->timestamps();
            $t->index('employee_id');
        });

        // Droits « experience » : chaque rôle reçoit l'équivalent de ce qu'il a sur « competence »
        foreach (Role::where('guard_name', 'web')->with('permissions')->get() as $role) {
            $equivalents = $role->permissions->pluck('name')
                ->filter(fn($n) => preg_match('/^[a-z_]+:competence(:propre)?$/', $n))
                ->map(fn($n) => str_replace(':competence', ':experience', $n));
            foreach ($equivalents as $nom) {
                $role->givePermissionTo(Permission::firstOrCreate(['name' => $nom, 'guard_name' => 'web']));
            }
        }

        $p = Permission::firstOrCreate(['name' => 'validate:photo', 'guard_name' => 'web']);
        foreach (['super-admin', 'admin', 'rh-admin'] as $r) {
            if ($role = Role::where('name', $r)->where('guard_name', 'web')->first()) $role->givePermissionTo($p);
        }
        app(\Spatie\Permission\PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        Permission::where('name', 'validate:photo')->orWhere('name', 'like', '%:experience')->orWhere('name', 'like', '%:experience:propre')->delete();
        app(\Spatie\Permission\PermissionRegistrar::class)->forgetCachedPermissions();
        Schema::dropIfExists('experiences_professionnelles');
        foreach (['competences', 'qualifications'] as $table) {
            Schema::table($table, fn(Blueprint $t) => $t->dropColumn(['preuve_nom', 'preuve_fonction', 'preuve_contact', 'declare_par_employe']));
        }
        Schema::table('affilies', fn(Blueprint $t) => $t->dropColumn('contact_urgence'));
        DB::statement('ALTER TABLE users DROP CONSTRAINT IF EXISTS users_photo_statut_check');
        Schema::table('users', function (Blueprint $t) {
            $t->dropConstrainedForeignId('photo_controle_par');
            $t->dropColumn(['photo_statut', 'photo_motif', 'photo_controle_le']);
        });
    }
};
