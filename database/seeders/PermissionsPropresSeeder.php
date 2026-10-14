<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * Crée les droits « sur ses propres données » : `{action}:{entite}:propre`
 * pour les entités et actions de config/proprietes.php.
 *
 * Additif et ré-exécutable : ne retire aucun droit existant. Les nouveaux droits sont
 * donnés à super-admin et admin uniquement ; les autres rôles se règlent dans
 * Administration → Rôles.
 */
class PermissionsPropresSeeder extends Seeder
{
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $noms = [];
        foreach (array_keys(config('proprietes.entites')) as $entite) {
            foreach (config('proprietes.actions') as $action) {
                $noms[] = "{$action}:{$entite}:propre";
                Permission::firstOrCreate(['name' => "{$action}:{$entite}:propre", 'guard_name' => 'web']);
            }
        }

        foreach (['super-admin', 'admin'] as $nom) {
            Role::where('name', $nom)->where('guard_name', 'web')->first()?->givePermissionTo($noms);
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
        $this->command?->info(count($noms).' droits « propres » en place.');
    }
}
