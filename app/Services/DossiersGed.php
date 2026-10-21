<?php

namespace App\Services;

use App\Models\Intranet\Groupe;
use App\Models\Intranet\Ressource;
use App\Models\Organisation;
use App\Models\User;

/**
 * Dossier GED (Intranet › Ressources) d'une entité de l'organigramme ou d'une équipe de travail.
 * Le dossier d'une entité est rangé dans celui de son entité parente quand il existe.
 */
class DossiersGed
{
    public static function dossierEntite(Organisation $o): ?Ressource
    {
        return Ressource::where('organisation_id', $o->id)->first();
    }

    public static function dossierEquipe(Groupe $g): ?Ressource
    {
        return Ressource::where('groupe_id', $g->id)->first();
    }

    public static function creerPourEntite(Organisation $o): ?Ressource
    {
        if ($d = self::dossierEntite($o)) return $d;
        $auteur = self::auteur($o->chefs);
        if (!$auteur) return null;
        $dossier = Ressource::create([
            'titre' => $o->label,
            'description' => "Documents de l'entité « {$o->label} ».",
            'type' => 'dossier',
            'icone' => 'fa-sitemap',
            'categorie' => 'Entités',
            'parent_id' => $o->peres ? Ressource::where('organisation_id', $o->peres)->value('id') : null,
            'organisation_id' => $o->id,
            'created_by' => $auteur,
        ]);
        $dossier->publier('prive', [['type' => 'entite', 'id' => $o->id]], ['publie_le' => now(), 'created_by' => $auteur, 'silencieux' => true]);   // auteur explicite : création possible sans utilisateur connecté (import)
        return $dossier;
    }

    public static function creerPourEquipe(Groupe $g): ?Ressource
    {
        if ($d = self::dossierEquipe($g)) return $d;
        $auteur = self::auteur($g->created_by);
        if (!$auteur) return null;
        $dossier = Ressource::create([
            'titre' => $g->nom,
            'description' => "Documents de l'équipe « {$g->nom} ».",
            'type' => 'dossier',
            'icone' => 'fa-people-group',
            'categorie' => 'Équipes',
            'groupe_id' => $g->id,
            'created_by' => $auteur,
        ]);
        $dossier->publier('prive', [['type' => 'groupe', 'id' => $g->id]], ['publie_le' => now(), 'created_by' => $auteur, 'silencieux' => true]);
        return $dossier;
    }

    /** Entité renommée ou déplacée dans l'organigramme : le dossier suit. */
    public static function suivreEntite(Organisation $o): void
    {
        $d = self::dossierEntite($o);
        if (!$d) return;
        $maj = [];
        if ($o->wasChanged('label') && $d->titre === $o->getOriginal('label')) $maj['titre'] = $o->label;
        if ($o->wasChanged('peres')) {
            $ancienParent = $o->getOriginal('peres') ? Ressource::where('organisation_id', $o->getOriginal('peres'))->value('id') : null;
            if ($d->parent_id === $ancienParent) {   // rangé par OptimiZe, pas déplacé à la main
                $maj['parent_id'] = $o->peres ? Ressource::where('organisation_id', $o->peres)->value('id') : null;
            }
        }
        if ($maj) $d->update($maj);
    }

    /** Auteur du dossier : la personne connectée, sinon le responsable / créateur, sinon un super-administrateur. */
    private static function auteur(?int $repli): ?int
    {
        return auth()->id()
            ?? ($repli && User::whereKey($repli)->exists() ? $repli : null)
            ?? User::role('super-admin')->orderBy('id')->value('id');
    }
}
