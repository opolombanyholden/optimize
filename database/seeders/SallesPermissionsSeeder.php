<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * Salles de réunion : permissions de gestion (Moyens généraux).
 * Réservé à : super-admin, admin et rôles qui gèrent déjà les immobilisations.
 * Faire une demande ou consulter les disponibilités ne demande aucune permission.
 * Sans risque à relancer (firstOrCreate, aucun retrait de droit).
 */
class SallesPermissionsSeeder extends Seeder
{
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        $noms = collect(['read', 'create', 'update', 'delete', 'validate'])->map(fn($a) => "{$a}:salle");
        $noms->each(fn($n) => Permission::firstOrCreate(['name' => $n, 'guard_name' => 'web']));

        $roles = Role::whereIn('name', ['super-admin', 'admin'])->get()
            ->merge(Role::whereHas('permissions', fn($q) => $q->where('name', 'update:immobilisation'))->get())
            ->unique('id');
        foreach ($roles as $r) $r->givePermissionTo($noms->all());
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        $this->command?->info('Permissions salles : '.$roles->pluck('name')->implode(', '));
    }
}
