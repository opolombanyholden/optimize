<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * Challenge « Les plus actifs », sondages / quiz, boîte à idées.
 *  - tout le personnel (rôle user) : voir le challenge, répondre aux sondages, proposer et soutenir des idées ;
 *  - animation (admin) : paramétrer le challenge, publier missions, sondages et quiz ;
 *  - commission de validation : validate:challenge (déclarations ambassadeur, corrections, palmarès) ;
 *  - responsables désignés : validate:idee (étude et décision sur les idées).
 * Sans risque à relancer (firstOrCreate, aucun retrait de droit).
 */
class ChallengePermissionsSeeder extends Seeder
{
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        $toutes = collect([
            'read:challenge', 'update:challenge', 'validate:challenge', 'export:challenge',
            'read:sondage', 'create:sondage', 'update:sondage', 'delete:sondage',
            'read:idee', 'create:idee', 'update:idee', 'delete:idee', 'validate:idee',
        ]);
        $toutes->each(fn($n) => Permission::firstOrCreate(['name' => $n, 'guard_name' => 'web']));

        foreach (Role::whereIn('name', ['super-admin', 'admin'])->get() as $r) $r->givePermissionTo($toutes->all());
        if ($u = Role::where('name', 'user')->first()) $u->givePermissionTo(['read:challenge', 'read:sondage', 'read:idee', 'create:idee']);
        if ($m = Role::where('name', 'manager')->first()) $m->givePermissionTo(['read:challenge', 'read:sondage', 'read:idee', 'create:idee', 'validate:idee']);

        app(PermissionRegistrar::class)->forgetCachedPermissions();
        $this->command?->info('Permissions challenge, sondages et idées en place.');
    }
}
