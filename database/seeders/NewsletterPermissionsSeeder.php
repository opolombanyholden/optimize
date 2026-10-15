<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * Droits du module Newsletter (`action:newsletter` et leurs versions « propres »).
 * Additif et ré-exécutable : donnés à super-admin et admin ; les autres rôles se règlent
 * dans Administration → Rôles.
 */
class NewsletterPermissionsSeeder extends Seeder
{
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        $noms = [];
        foreach (['create', 'read', 'update', 'delete', 'validate', 'export', 'publish', 'assign', 'process'] as $action) {
            $noms[] = "{$action}:newsletter";
            Permission::firstOrCreate(['name' => "{$action}:newsletter", 'guard_name' => 'web']);
        }
        foreach (['super-admin', 'admin'] as $nom) {
            Role::where('name', $nom)->where('guard_name', 'web')->first()?->givePermissionTo($noms);
        }
        // Versions « sur ses propres newsletters » (config/proprietes.php)
        $this->call(PermissionsPropresSeeder::class);
    }
}
