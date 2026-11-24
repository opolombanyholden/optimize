<?php

namespace App\Support;

use App\Models\Intranet;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

/**
 * « M'assigner » : l'auteur d'un contenu qui a oublié de s'y assigner le fait d'un clic.
 * Ne remplace jamais une personne déjà désignée et ne s'applique pas à un contenu terminé, annulé ou verrouillé.
 */
class AutoAssignation
{
    /** Type (adresse) => [modèle, 'rel:<relation>' | 'col:<colonne vide à remplir>', colonnes / relations valant déjà assignation, libellé du bouton] */
    public const TYPES = [
        'tache'       => [Intranet\Tache::class, 'rel:assignes', ['col:responsable_id'], 'M\'assigner cette tâche'],
        'projet'      => [Intranet\Projet::class, 'rel:membres', ['col:chef_projet_id', 'col:sponsor_id'], 'Rejoindre l\'équipe du projet'],
        'evenement'   => [Intranet\Evenement::class, 'rel:participants', [], 'M\'ajouter aux participants'],
        'courrier'    => [Intranet\Courrier::class, 'col:assigne_a', [], 'M\'assigner ce courrier'],
        'opportunite' => [Intranet\Opportunite::class, 'col:responsable_id', [], 'Me désigner responsable'],
        'objectif'    => [Intranet\Objectif::class, 'col:responsable_id', [], 'Me désigner responsable'],
        'plan'        => [Intranet\PlanAction::class, 'col:responsable_id', [], 'Me désigner responsable'],
    ];

    public static function type(Model $m): ?string
    {
        foreach (self::TYPES as $type => [$classe]) if ($m instanceof $classe) return $type;
        return null;
    }

    public static function possible(?User $u, Model $m): bool
    {
        $type = self::type($m);
        if (!$u || !$type || (int) $m->getAttribute('created_by') !== $u->id) return false;
        [, $regle, $deja] = self::TYPES[$type];
        foreach ([$regle, ...$deja] as $r) {
            [$quoi, $nom] = explode(':', $r);
            if ($quoi === 'rel' && $m->{$nom}()->whereKey($u->id)->exists()) return false;
            if ($quoi === 'col' && $m->getAttribute($nom) && ($r === $regle || (int) $m->getAttribute($nom) === $u->id)) return false;
        }
        return !self::termine($m) && !Verrou::estVerrouille($u, $m);
    }

    private static function termine(Model $m): bool
    {
        return match (true) {
            $m instanceof Intranet\Tache       => in_array($m->statut?->libelle, ['Terminé', 'Annulé'], true) || in_array($m->statut_validation, ['soumis', 'approuve'], true),
            $m instanceof Intranet\Projet      => in_array($m->statut?->libelle, ['Terminé', 'Annulé'], true) || in_array($m->statut_cloture, ['soumis', 'approuve'], true),
            $m instanceof Intranet\Evenement   => in_array($m->statut, ['tenu', 'annule'], true) || $m->est_passe
                                                  || ($m->capacite_max && $m->participantsConfirmes()->count() >= $m->capacite_max),
            $m instanceof Intranet\Courrier    => in_array($m->statut, ['traite', 'archive'], true),
            $m instanceof Intranet\Opportunite => $m->statut !== 'ouvert',
            $m instanceof Intranet\Objectif    => $m->statut !== 'actif',
            $m instanceof Intranet\PlanAction  => in_array($m->statut, ['realise', 'annule'], true),
            default => true,
        };
    }

    public static function assigner(User $u, Model $m): void
    {
        [$quoi, $nom] = explode(':', self::TYPES[self::type($m)][1]);
        if ($m instanceof Intranet\Courrier) {
            // Se l'assigner soi-même : pas de notification à soi
            $m->update(['assigne_a' => $u->id, 'assigne_le' => now(), 'assigne_par' => $u->id, 'statut' => $m->statut === 'recu' ? 'en_traitement' : $m->statut]);
            $m->ajouterTraitement('assigne', 'Auto-assignation', ['ancien_assigne' => null, 'nouveau_assigne' => $u->id]);
        } elseif ($quoi === 'rel') {
            $m->{$nom}()->syncWithoutDetaching($m instanceof Intranet\Evenement ? [$u->id => ['statut' => 'confirme', 'repondu_le' => now()]] : [$u->id]);
            if ($m instanceof Intranet\Tache) $m->ajouterHistorique('commentaire', 'Auto-assignation de l\'auteur');
        } else {
            $m->update([$nom => $u->id]);
        }
    }
}
