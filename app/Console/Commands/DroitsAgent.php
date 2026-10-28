<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

/**
 * Droits du rôle « agent » (par défaut `user`) :
 *  - son propre contenu : il le crée, le consulte, le modifie, le publie et le met à la corbeille ;
 *  - le contenu des autres : seulement ce qui lui est visible (publié pour tous, ciblé, ou qui le concerne :
 *    tâche confiée, projet dont il est membre, rapport à valider…), en lecture ;
 *  - les actions liées à son rôle sur un contenu (soumettre sa tâche, valider en tant que valideur désigné)
 *    sont vérifiées par les contrôleurs.
 * Les permissions absentes de la liste sont retirées du rôle.
 *   php artisan droits:agent --essai   → affiche ce qui changerait, sans rien modifier
 *   php artisan droits:agent           → applique
 */
class DroitsAgent extends Command
{
    protected $signature = 'droits:agent {role=user : rôle à régler} {--essai : affiche les changements sans les enregistrer}';
    protected $description = 'Règle les droits du rôle agent : son contenu, et en lecture ce qui lui est visible';

    /** Publications : il lit ce qui est publié pour lui (App\Support\Visibilite) et gère les siennes. */
    private const PUBLICATIONS = ['annonce', 'evenement', 'courrier', 'ressource', 'media', 'archive', 'wiki', 'rapport'];

    /** Travail et suivi : il voit ce qu'il a créé ou ce qui le concerne, et gère ce qu'il a créé. */
    private const TRAVAIL = ['tache_intranet', 'projet_intranet', 'plan_action', 'planning', 'opportunite', 'contact', 'client', 'dysfonctionnement'];

    /** Dossier RH qu'il renseigne lui-même. */
    private const DOSSIER_DECLARE = ['competence', 'experience', 'affilie'];

    /** Données qui le concernent, en lecture seule. */
    private const CONSULTATION_PROPRE = [
        'employee', 'absence', 'qualification', 'formation', 'mission', 'evenement_carriere', 'depart', 'performance',
        'evaluation', 'objectif', 'organisation_crm', 'approvisionnement',
    ];

    /** Lecture commune : actualités, modèles de documents, challenge, sondages et idées. */
    private const LECTURE = ['read:news', 'read:template', 'read:challenge', 'read:sondage', 'read:idee', 'create:idee'];

    /** Validation : seul le valideur désigné du contenu peut agir (contrôle dans le contrôleur). */
    private const VALIDATION = ['validate:tache_intranet', 'validate:rapport'];

    public static function permissions(): array
    {
        $p = self::LECTURE;
        foreach (self::PUBLICATIONS as $e) array_push($p, "read:$e", "create:$e", "update:$e:propre", "publish:$e:propre", "delete:$e:propre");
        foreach (self::TRAVAIL as $e) array_push($p, "read:$e:propre", "create:$e", "update:$e:propre", "publish:$e:propre", "delete:$e:propre");
        foreach (self::DOSSIER_DECLARE as $e) array_push($p, "read:$e:propre", "create:$e", "update:$e:propre", "delete:$e:propre");
        foreach (self::CONSULTATION_PROPRE as $e) $p[] = "read:$e:propre";
        $p[] = 'update:qualification:propre';
        return array_values(array_unique([...$p, ...self::VALIDATION]));
    }

    public function handle(): int
    {
        $role = Role::where('name', $this->argument('role'))->where('guard_name', 'web')->first();
        if (!$role) { $this->error('Rôle « '.$this->argument('role').' » introuvable.'); return self::FAILURE; }

        $voulues = collect(self::permissions())->sort()->values();
        $actuelles = $role->permissions->pluck('name')->sort()->values();
        $ajouts = $voulues->diff($actuelles)->values();
        $retraits = $actuelles->diff($voulues)->values();

        $this->info("Rôle « {$role->name} » : {$actuelles->count()} permissions aujourd'hui, {$voulues->count()} après réglage.");
        $this->line('');
        $this->line("<fg=green>À ajouter ({$ajouts->count()})</> : ".($ajouts->implode(', ') ?: '—'));
        $this->line('');
        $this->line("<fg=red>À retirer ({$retraits->count()})</> : ".($retraits->implode(', ') ?: '—'));
        $this->line('');

        if ($this->option('essai')) { $this->comment('Essai : rien n\'a été modifié. Relancez sans --essai pour appliquer.'); return self::SUCCESS; }

        $role->syncPermissions($voulues->map(fn($n) => Permission::findOrCreate($n, 'web'))->all());
        app(\Spatie\Permission\PermissionRegistrar::class)->forgetCachedPermissions();
        $this->info('Droits appliqués.');
        return self::SUCCESS;
    }
}
