<?php

/**
 * Droits « sur ses propres données » : pour chaque entité de permission (`action:entite`),
 * le modèle concerné et la façon de reconnaître le propriétaire d'un enregistrement.
 *
 * Permission créée : `{action}:{entite}:propre` pour chaque action de `actions`.
 * Un utilisateur qui n'a que la version « propre » ne voit / ne modifie que ses enregistrements.
 *
 * Règles de propriété (une seule suffit) :
 *   'employe'        → enregistrement de la fiche employé liée au compte (employee_id → employees.user_id)
 *   'col:<colonne>'  → la colonne vaut l'id de l'utilisateur (created_by, user_id, demandeur_id…)
 *   'soi'            → l'enregistrement est le compte lui-même (users.id)
 *   'rel:<relation>' → l'utilisateur figure dans la relation many-to-many (ex. assignés d'une tâche)
 *   'commission'     → l'utilisateur est dans une commission du projet / de la tâche (dansCommission, scope dansCommissionDe)
 *   'valideur'       → l'utilisateur (ou une de ses équipes) est valideur désigné (relation `valideurs`)
 *
 * Troisième élément facultatif : règles réservées aux écritures (update, publish, delete). Les personnes
 * seulement concernées (assignés, responsable, membres, valideur) voient l'enregistrement, mais seul
 * son auteur le modifie, le publie ou le met à la corbeille ; leurs actions propres (soumettre, valider)
 * sont contrôlées par le contrôleur.
 */

use App\Models;
use App\Models\Intranet;

return [
    'actions' => ['read', 'update', 'publish', 'delete'],

    'entites' => [
        // ── RH : données de l'employé lié au compte ──
        'employee'           => [Models\Employee::class,             ['col:user_id']],
        'absence'            => [Models\Absence::class,              ['employe']],
        'paie'               => [Models\Paie::class,                 ['employe']],
        'competence'         => [Models\Competence::class,           ['employe']],
        'qualification'      => [Models\Qualification::class,        ['employe']],
        'experience'         => [Models\ExperienceProfessionnelle::class, ['employe']],
        'formation'          => [Models\Formation::class,            ['employe']],
        'mission'            => [Models\Mission::class,              ['employe']],
        'affilie'            => [Models\Affilie::class,              ['employe']],
        'embauche'           => [Models\Embauche::class,             ['employe']],
        'evenement_carriere' => [Models\EvenementCarriere::class,    ['employe']],
        'sanction'           => [Models\Sanction::class,             ['employe']],
        'depart'             => [Models\Depart::class,               ['employe']],
        'performance'        => [Models\EvaluationPerformance::class, ['employe']],
        'conge_solde'        => [Models\CongeSolde::class,           ['employe']],
        'planning'           => [Models\Planning::class,             ['employe']],
        'payement'           => [Models\Payement::class,             ['employe']],

        // ── Finance / Achat / MG : auteur ou demandeur ──
        'client'             => [Models\Client::class,               ['col:created_by']],
        'facture'            => [Models\Facture::class,              ['col:created_by']],
        'operation'          => [Models\OperationFinanciere::class,  ['col:created_by']],
        'rubrique_operation' => [Models\RubriqueOperation::class,    ['col:created_by']],
        'commande'           => [Models\CommandeFournisseur::class,  ['col:created_by']],
        'approvisionnement'  => [Models\Approvisionnement::class,    ['col:demandeur_id']],
        'dysfonctionnement'  => [Models\Dysfonctionnement::class,    ['col:declarant_id']],

        // ── Système ──
        'user'               => [Models\User::class,                 ['soi']],

        // ── Intranet : auteur ; voient aussi les personnes concernées (assignés, responsable, membres, valideur) ──
        'annonce'            => [Intranet\Annonce::class,            ['col:created_by']],
        'news'               => [Intranet\News::class,               ['col:created_by']],
        'evenement'          => [Intranet\Evenement::class,          ['col:created_by']],
        'courrier'           => [Intranet\Courrier::class,           ['col:created_by', 'col:assigne_a'], ['col:created_by']],
        'ressource'          => [Intranet\Ressource::class,          ['col:created_by']],
        'media'              => [Intranet\Media::class,              ['col:created_by']],
        'archive'            => [Intranet\Archive::class,            ['col:created_by']],
        'template'           => [Intranet\Template::class,           ['col:created_by']],
        'projet_intranet'    => [Intranet\Projet::class,             ['col:created_by', 'col:chef_projet_id', 'rel:membres', 'commission'], ['col:created_by', 'col:chef_projet_id']],
        'tache_intranet'     => [Intranet\Tache::class,              ['col:created_by', 'col:responsable_id', 'rel:assignes', 'valideur', 'commission'], ['col:created_by']],
        'rapport'            => [Intranet\Rapport::class,            ['col:created_by', 'col:valideur_id'], ['col:created_by']],
        'objectif'           => [Intranet\Objectif::class,           ['col:created_by', 'col:responsable_id'], ['col:created_by']],
        'kpi'                => [Intranet\Kpi::class,                ['col:created_by']],
        'evaluation'         => [Intranet\Evaluation::class,         ['col:user_id']],
        'plan_action'        => [Intranet\PlanAction::class,         ['col:created_by', 'col:responsable_id'], ['col:created_by']],
        'wiki'               => [Intranet\WikiArticle::class,        ['col:created_by']],
        'contact'            => [Intranet\Contact::class,            ['col:created_by']],
        'organisation_crm'   => [Intranet\ContactOrganisation::class, ['col:created_by']],
        'opportunite'        => [Intranet\Opportunite::class,        ['col:created_by', 'col:responsable_id'], ['col:created_by']],
        'groupe'             => [Intranet\Groupe::class,             ['col:created_by']],
        'newsletter'         => [Intranet\Newsletter::class,         ['col:created_by']],
    ],

    /*
     * Verrous : l'auteur modifie et supprime ce qu'il a enregistré tant que ce n'est ni validé ni pris en main
     * par quelqu'un d'autre (App\Support\Verrou). Ne s'applique qu'aux droits « propres » : un droit global
     * (update:x, delete:x) n'est pas concerné. Les actions de suivi (soumettre, clôturer, accuser réception…)
     * restent possibles ; seules la modification (edit/update) et la suppression (destroy) sont bloquées.
     *
     * Chaque entité : liste de cas, un seul suffit ; dans un cas, toutes les conditions doivent être vraies.
     *   'colonne' => [valeurs]            la colonne vaut l'une de ces valeurs
     *   'colonne' => ['sauf' => [valeurs]] la colonne est renseignée et ne vaut aucune de ces valeurs
     *   'colonne' => '!null'              la colonne est renseignée
     *   'colonne' => '!auteur'            la colonne désigne une autre personne que l'auteur
     *   '_motif'  => texte affiché à l'utilisateur
     */
    'verrous' => [
        'tache_intranet'    => [
            ['statut_validation' => ['soumis'], '_motif' => 'la tâche est en cours de validation'],
            ['statut_validation' => ['approuve'], '_motif' => 'la tâche a été validée'],
        ],
        'projet_intranet'   => [
            ['statut_cloture' => ['soumis'], '_motif' => 'la clôture du projet est en cours de validation'],
            ['statut_cloture' => ['approuve'], '_motif' => 'la clôture du projet a été validée'],
        ],
        'rapport'           => [
            ['statut_validation' => ['en_attente'], 'soumis_le' => '!null', '_motif' => 'le rapport est en cours de validation'],
            ['statut_validation' => ['approuve'], '_motif' => 'le rapport a été validé'],
        ],
        'courrier'          => [
            ['traite_par' => '!auteur', '_motif' => 'le courrier a été traité par une autre personne'],
            ['statut' => ['en_traitement'], 'assigne_a' => '!auteur', '_motif' => 'le courrier est en cours de traitement par une autre personne'],
        ],
        'dysfonctionnement' => [
            ['statut' => [1], '_motif' => 'le signalement a été pris en charge'],
            ['statut' => [2, 3], '_motif' => 'le signalement a été résolu'],
        ],
        'plan_action'       => [
            ['statut' => ['en_cours', 'realise'], 'responsable_id' => '!auteur', '_motif' => 'le plan d\'action est mis en œuvre par son responsable'],
        ],
        'opportunite'       => [
            ['statut' => ['gagnee', 'perdue', 'abandonnee'], 'responsable_id' => '!auteur', '_motif' => 'l\'opportunité a été clôturée par son responsable'],
        ],
        'absence'           => [
            ['statut' => ['sauf' => [0]], '_motif' => 'la demande d\'absence a déjà été traitée'],
        ],
        'approvisionnement' => [
            ['statut' => ['sauf' => [0]], '_motif' => 'la demande d\'approvisionnement a déjà été transmise ou traitée'],
        ],
    ],
];
