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
        'projet_intranet'    => [Intranet\Projet::class,             ['col:created_by', 'col:chef_projet_id', 'rel:membres'], ['col:created_by', 'col:chef_projet_id']],
        'tache_intranet'     => [Intranet\Tache::class,              ['col:created_by', 'col:responsable_id', 'rel:assignes', 'valideur'], ['col:created_by']],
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
];
