<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

/**
 * « Mon profil » : chaque collaborateur complète lui-même son profil.
 *  - validation des photos de profil par les RH / administrateurs (users.photo_*)
 *  - contact en cas d'urgence = affilié RH marqué (affilies.contact_urgence)
 *  - expériences professionnelles et expertises, avec preuves (profil_experiences + pièces jointes)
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

        Schema::create('profil_experiences', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $t->string('type', 20);                       // experience | expertise
            $t->string('intitule', 200);                  // poste occupé, ou domaine d'expertise
            $t->string('organisme', 200)->nullable();     // employeur, client, institution
            $t->date('debut')->nullable();
            $t->date('fin')->nullable();
            $t->boolean('en_cours')->default(false);
            $t->string('niveau', 20)->nullable();         // expertise : debutant | intermediaire | avance | expert
            $t->text('description')->nullable();
            $t->string('preuve_nom', 150)->nullable();    // référent à contacter
            $t->string('preuve_fonction', 150)->nullable();
            $t->string('preuve_contact', 150)->nullable(); // téléphone ou email du référent
            $t->unsignedInteger('ordre')->default(0);
            $t->timestamps();
            $t->index(['user_id', 'type']);
        });
        DB::statement("ALTER TABLE profil_experiences ADD CONSTRAINT profil_experiences_type_check CHECK (type IN ('experience', 'expertise'))");
        DB::statement("ALTER TABLE profil_experiences ADD CONSTRAINT profil_experiences_niveau_check CHECK (niveau IS NULL OR niveau IN ('debutant', 'intermediaire', 'avance', 'expert'))");

        $p = Permission::firstOrCreate(['name' => 'validate:photo', 'guard_name' => 'web']);
        foreach (['super-admin', 'admin', 'rh-admin'] as $r) {
            if ($role = Role::where('name', $r)->where('guard_name', 'web')->first()) $role->givePermissionTo($p);
        }
        app(\Spatie\Permission\PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        Permission::where('name', 'validate:photo')->delete();
        Schema::dropIfExists('profil_experiences');
        Schema::table('affilies', fn(Blueprint $t) => $t->dropColumn('contact_urgence'));
        DB::statement('ALTER TABLE users DROP CONSTRAINT IF EXISTS users_photo_statut_check');
        Schema::table('users', function (Blueprint $t) {
            $t->dropConstrainedForeignId('photo_controle_par');
            $t->dropColumn(['photo_statut', 'photo_motif', 'photo_controle_le']);
        });
    }
};
