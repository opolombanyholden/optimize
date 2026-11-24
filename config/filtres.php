<?php

/**
 * Filtres avancés des listes (App\Support\FiltresListe), à la manière d'un CRM : champ + opérateur + valeurs.
 *
 * Liste => [
 *   'personnes' => clé => [libellé, [règles]]   règles : col:<colonne> | rel:<relation vers users> | via:<relation>.<colonne>
 *   'entites'   => colonnes rattachant directement l'enregistrement à une entité (organisations.id)
 *   'equipes'   => colonnes rattachant directement à une équipe (intranet_groupes.id)
 *   'choix'     => clé => [libellé, colonne, source]   source : [valeur => libellé] | Classe modèle | 'Classe::CONSTANTE'
 *   'dates'     => colonne => libellé
 *   'tris'      => clé => [libellé, colonne | 'personne:<colonne>']
 * ]
 * Les champs « Entité », « Équipe » et « Destinataire » (contenus publiés) sont ajoutés automatiquement.
 * Un filtre ne fait que réduire ce que l'utilisateur voit déjà. Pas de fonction anonyme ici (config:cache).
 */

use App\Models\Intranet;

$auteur = ['auteur' => ['Publié par', ['col:created_by']]];
$resp = ['responsable' => ['Responsable', ['col:responsable_id']]];
$creation = ['created_at' => 'Date de création'];
$maj = ['updated_at' => 'Dernière modification'];
$tri = fn(string $titre = 'titre', array $plus = []) => [
    'creation' => ['Date de création', 'created_at'], 'maj' => ['Dernière modification', 'updated_at'],
    'titre' => ['Titre', $titre], 'auteur' => ['Auteur', 'personne:created_by'],
] + $plus;
$triResp = ['responsable' => ['Responsable', 'personne:responsable_id']];
$cloture = ['ouvert' => 'Ouvert', 'soumis' => 'Soumis à validation', 'approuve' => 'Approuvé', 'rejete' => 'Rejeté', 'revisions' => 'Révisions demandées'];

return ['listes' => [
    // ── Gestion de projet ──
    'tache_intranet' => [
        'personnes' => $auteur + $resp + ['assigne' => ['Assigné à', ['rel:assignes']]],
        'choix' => [
            'statut' => ['Statut', 'statut_id', Intranet\Statut::class], 'priorite' => ['Priorité', 'priorite_id', Intranet\Priorite::class],
            'projet' => ['Projet', 'projet_id', Intranet\Projet::class], 'objectif' => ['Objectif', 'objectif_id', Intranet\Objectif::class],
            'validation' => ['Validation', 'statut_validation', ['non_soumis' => 'Non soumise', 'soumis' => 'Soumise', 'approuve' => 'Approuvée', 'rejete' => 'Rejetée', 'revisions' => 'Révisions demandées']],
        ],
        'dates' => ['date_debut' => 'Date de début', 'date_fin' => 'Échéance'] + $creation + $maj,
        'tris' => $tri('titre', $triResp + ['echeance' => ['Échéance', 'date_fin'], 'priorite' => ['Priorité', 'priorite_id'], 'statut' => ['Statut', 'statut_id'], 'avancement' => ['Avancement', 'avancement']]),
    ],
    'projet_intranet' => [
        'personnes' => $auteur + ['chef' => ['Chef de projet', ['col:chef_projet_id']], 'sponsor' => ['Sponsor', ['col:sponsor_id']], 'membre' => ['Membre', ['rel:membres']]],
        'choix' => ['statut' => ['Statut', 'statut_id', Intranet\Statut::class], 'priorite' => ['Priorité', 'priorite_id', Intranet\Priorite::class],
            'objectif' => ['Objectif', 'objectif_id', Intranet\Objectif::class], 'cloture' => ['Clôture', 'statut_cloture', $cloture]],
        'dates' => ['date_debut' => 'Date de début', 'date_fin' => 'Date de fin'] + $creation + $maj,
        'tris' => $tri('nom', ['chef' => ['Chef de projet', 'personne:chef_projet_id'], 'fin' => ['Date de fin', 'date_fin'], 'avancement' => ['Avancement', 'avancement'], 'statut' => ['Statut', 'statut_id']]),
    ],
    // Pages d'un projet (l'ordre d'affichage est celui de la page)
    'tache_projet' => ['personnes' => $auteur + $resp + ['assigne' => ['Assigné à', ['rel:assignes']]],
        'choix' => ['statut' => ['Statut', 'statut_id', Intranet\Statut::class], 'priorite' => ['Priorité', 'priorite_id', Intranet\Priorite::class], 'commission' => ['Commission', 'commission_id', Intranet\ProjetCommission::class]],
        'dates' => ['date_debut' => 'Date de début', 'date_fin' => 'Échéance'] + $creation, 'tris' => []],
    'jalon' => ['personnes' => $auteur, 'choix' => ['statut' => ['Statut', 'statut', ['prevu' => 'Prévu', 'atteint' => 'Atteint', 'manque' => 'Manqué', 'reporte' => 'Reporté']], 'commission' => ['Commission', 'commission_id', Intranet\ProjetCommission::class], 'cloture' => ['Clôture', 'statut_cloture', $cloture]],
        'dates' => ['date_prevue' => 'Date prévue'] + $creation, 'tris' => []],
    'risque' => ['personnes' => $auteur + $resp, 'choix' => ['statut' => ['Statut', 'statut', ['identifie' => 'Identifié', 'analyse' => 'Analysé', 'traite' => 'Traité', 'surveille' => 'Surveillé', 'clos' => 'Clos']], 'type' => ['Type', 'type_risque', ['menace' => 'Menace', 'opportunite' => 'Opportunité']]],
        'dates' => ['date_identification' => 'Identifié le', 'date_revue' => 'Date de revue'] + $creation, 'tris' => $tri('titre', $triResp + ['score' => ['Score', 'score']])],
    'probleme' => ['personnes' => $auteur + $resp, 'choix' => ['statut' => ['Statut', 'statut', ['ouvert' => 'Ouvert', 'en_cours' => 'En cours', 'resolu' => 'Résolu', 'clos' => 'Clos']], 'priorite' => ['Priorité', 'priorite_id', Intranet\Priorite::class]],
        'dates' => ['date_identification' => 'Identifié le', 'date_resolution' => 'Résolu le'] + $creation, 'tris' => $tri('titre', $triResp)],
    'livrable' => ['personnes' => $auteur + $resp, 'choix' => ['statut' => ['Statut', 'statut', ['planifie' => 'Planifié', 'en_cours' => 'En cours', 'livre' => 'Livré', 'accepte' => 'Accepté', 'rejete' => 'Rejeté']]],
        'dates' => ['date_prevue' => 'Date prévue', 'date_livraison' => 'Livré le'] + $creation, 'tris' => []],
    'changement' => ['personnes' => ['demandeur' => ['Demandeur', ['col:demandeur_id']], 'approbateur' => ['Décidé par', ['col:approuve_par']]] + $auteur,
        'choix' => ['statut' => ['Statut', 'statut', ['soumis' => 'Soumis', 'en_analyse' => 'En analyse', 'approuve' => 'Approuvé', 'rejete' => 'Rejeté', 'implemente' => 'Implémenté', 'annule' => 'Annulé']]],
        'dates' => ['date_soumission' => 'Soumis le', 'date_decision' => 'Décidé le'] + $creation, 'tris' => $tri('titre', ['demandeur' => ['Demandeur', 'personne:demandeur_id']])],
    'lecon' => ['personnes' => $auteur, 'choix' => ['type' => ['Type', 'type', ['succes' => 'Succès', 'echec' => 'Échec', 'amelioration' => 'Amélioration']], 'statut' => ['Statut', 'statut', ['brouillon' => 'Brouillon', 'valide' => 'Validée', 'publie' => 'Publiée']]],
        'dates' => $creation, 'tris' => $tri()],
    'feuille_temps' => ['personnes' => ['auteur' => ['Saisie par', ['col:user_id']], 'approbateur' => ['Approuvée par', ['col:approuve_par']]],
        'choix' => ['statut' => ['Statut', 'statut', ['brouillon' => 'Brouillon', 'soumis' => 'Soumise', 'approuve' => 'Approuvée', 'rejete' => 'Rejetée']]],
        'dates' => ['date' => 'Jour'], 'tris' => ['date' => ['Jour', 'date'], 'auteur' => ['Agent', 'personne:user_id'], 'heures' => ['Heures', 'heures']]],

    // ── Stratégie et gouvernance ──
    'objectif' => ['personnes' => $auteur + $resp, 'entites' => ['service_id'],
        'choix' => ['statut' => ['Statut', 'statut', ['actif' => 'En cours', 'atteint' => 'Atteint', 'non_atteint' => 'Non atteint', 'abandonne' => 'Abandonné']], 'portee' => ['Portée', 'portee', ['organisation' => 'Organisation', 'service' => 'Service', 'equipe' => 'Équipe', 'individuel' => 'Individuel']], 'parent' => ['Objectif parent', 'parent_id', Intranet\Objectif::class]],
        'dates' => ['date_debut' => 'Date de début', 'date_fin' => 'Échéance'] + $creation, 'tris' => $tri('titre', $triResp + ['echeance' => ['Échéance', 'date_fin']])],
    'kpi' => ['personnes' => $auteur + ['responsable' => ['Responsable de l\'objectif', ['via:objectif.responsable_id']]],
        'choix' => ['objectif' => ['Objectif', 'objectif_id', Intranet\Objectif::class], 'tendance' => ['Tendance', 'tendance', ['hausse' => 'Hausse', 'baisse' => 'Baisse', 'stable' => 'Stable']]],
        'dates' => $creation + $maj, 'tris' => $tri()],
    'evaluation' => ['personnes' => ['evalue' => ['Agent évalué', ['col:user_id']], 'evaluateur' => ['Évaluateur', ['col:evaluateur_id']]],
        'choix' => ['statut' => ['Statut', 'statut', ['brouillon' => 'Brouillon', 'finalise' => 'Finalisée', 'valide' => 'Validée']], 'objectif' => ['Objectif', 'objectif_id', Intranet\Objectif::class]],
        'dates' => ['date_evaluation' => 'Date d\'évaluation'] + $creation, 'tris' => ['date' => ['Date d\'évaluation', 'date_evaluation'], 'evalue' => ['Agent évalué', 'personne:user_id'], 'evaluateur' => ['Évaluateur', 'personne:evaluateur_id'], 'score' => ['Score', 'score']]],
    'plan_action' => ['personnes' => $auteur + $resp,
        'choix' => ['statut' => ['Statut', 'statut', ['planifie' => 'Planifié', 'en_cours' => 'En cours', 'realise' => 'Réalisé', 'reporte' => 'Reporté', 'annule' => 'Annulé']], 'priorite' => ['Priorité', 'priorite', ['basse' => 'Basse', 'normale' => 'Normale', 'haute' => 'Haute', 'urgente' => 'Urgente']], 'objectif' => ['Objectif', 'objectif_id', Intranet\Objectif::class]],
        'dates' => ['date_debut' => 'Date de début', 'date_echeance' => 'Échéance'] + $creation, 'tris' => $tri('titre', $triResp + ['echeance' => ['Échéance', 'date_echeance'], 'avancement' => ['Avancement', 'avancement']])],

    // ── Intranet ──
    'annonce' => ['personnes' => $auteur, 'dates' => $creation + $maj, 'tris' => $tri('title')],
    'news' => ['personnes' => $auteur, 'dates' => $creation + $maj, 'tris' => $tri('title')],
    'evenement' => ['personnes' => ['auteur' => ['Organisé par', ['col:created_by']], 'participant' => ['Participant', ['rel:participants']]],
        'choix' => ['type' => ['Type', 'type_evenement_id', Intranet\TypeEvenement::class], 'statut' => ['Déroulement', 'statut', ['prevu' => 'Prévu', 'tenu' => 'Tenu', 'reporte' => 'Reporté', 'annule' => 'Annulé']], 'portee' => ['Portée', 'portee', ['interne' => 'Interne', 'externe' => 'Externe']]],
        'dates' => ['date_debut' => 'Date de l\'événement'] + $creation, 'tris' => $tri('titre', ['date' => ['Date de l\'événement', 'date_debut']])],
    'courrier' => ['personnes' => ['auteur' => ['Enregistré par', ['col:created_by']], 'assigne' => ['Assigné à', ['col:assigne_a']], 'traite_par' => ['Traité par', ['col:traite_par']]],
        'entites' => ['service_destinataire_id', 'service_expediteur_id'],
        'choix' => ['type' => ['Type', 'type', ['entrant' => 'Entrant', 'sortant' => 'Sortant', 'interne' => 'Interne']], 'priorite' => ['Priorité', 'priorite', ['normale' => 'Normale', 'urgente' => 'Urgente']]],
        'dates' => ['date_reception' => 'Date de réception', 'date_expedition' => 'Date d\'expédition', 'echeance_traitement' => 'Échéance'] + $creation,
        'tris' => $tri('objet', ['assigne' => ['Assigné à', 'personne:assigne_a'], 'echeance' => ['Échéance', 'echeance_traitement'], 'reception' => ['Date de réception', 'date_reception']])],
    'ressource' => ['personnes' => $auteur, 'entites' => ['organisation_id'], 'equipes' => ['groupe_id'],
        'choix' => ['type' => ['Type', 'type', ['dossier' => 'Dossier', 'fichier' => 'Fichier']]], 'dates' => $creation + $maj, 'tris' => $tri('titre', ['taille' => ['Taille', 'taille']])],
    'media' => ['personnes' => $auteur, 'choix' => ['type' => ['Type', 'type', ['image' => 'Image', 'video' => 'Vidéo', 'audio' => 'Audio', 'document' => 'Document', 'autre' => 'Autre']]], 'dates' => $creation, 'tris' => $tri()],
    'archive' => ['personnes' => $auteur, 'choix' => ['statut' => ['Statut', 'statut', ['actif' => 'Actif', 'semi_actif' => 'Semi-actif', 'inactif' => 'Inactif', 'a_detruire' => 'À détruire']]],
        'dates' => ['date_document' => 'Date du document', 'date_archivage' => 'Date d\'archivage'] + $creation, 'tris' => $tri('titre', ['archivage' => ['Date d\'archivage', 'date_archivage']])],
    'wiki' => ['personnes' => $auteur + ['editeur' => ['Modifié par', ['col:updated_by']]], 'choix' => ['categorie' => ['Catégorie', 'categorie_id', Intranet\WikiCategorie::class]], 'dates' => $creation + $maj, 'tris' => $tri()],
    'template' => ['personnes' => $auteur, 'choix' => ['categorie' => ['Catégorie', 'categorie_id', Intranet\TemplateCategorie::class]], 'dates' => $creation + $maj, 'tris' => $tri()],
    'rapport' => ['personnes' => $auteur + ['valideur' => ['Valideur', ['col:valideur_id']]],
        'choix' => ['type' => ['Type', 'type', 'App\Models\Intranet\Rapport::TYPES'], 'validation' => ['Validation', 'statut_validation', ['en_attente' => 'En attente', 'approuve' => 'Approuvé', 'rejete' => 'Rejeté', 'revisions_demandees' => 'Révisions demandées']], 'projet' => ['Projet', 'projet_id', Intranet\Projet::class]],
        'dates' => ['date_document' => 'Date du document'] + $creation, 'tris' => $tri('titre', ['date' => ['Date du document', 'date_document']])],
    'contact' => ['personnes' => ['auteur' => ['Créé par', ['col:created_by']]], 'dates' => $creation + $maj, 'tris' => $tri('nom')],
    'organisation_crm' => ['personnes' => ['auteur' => ['Créée par', ['col:created_by']]], 'dates' => $creation + $maj, 'tris' => $tri('nom')],
    'opportunite' => ['personnes' => ['auteur' => ['Créée par', ['col:created_by']]] + $resp,
        'choix' => ['etape' => ['Étape', 'etape_id', Intranet\CrmEtape::class], 'statut' => ['Statut', 'statut', ['ouvert' => 'Ouverte', 'gagnee' => 'Gagnée', 'perdue' => 'Perdue', 'abandonnee' => 'Abandonnée']]],
        'dates' => ['date_echeance' => 'Échéance', 'date_cloture_reelle' => 'Date de clôture'] + $creation, 'tris' => $tri('titre', $triResp + ['valeur' => ['Valeur', 'valeur'], 'echeance' => ['Échéance', 'date_echeance']])],
    'sondage' => ['personnes' => $auteur, 'choix' => ['type' => ['Type', 'type', ['sondage' => 'Sondage', 'quiz' => 'Quiz']]], 'dates' => $creation, 'tris' => $tri()],
    'idee' => ['personnes' => ['auteur' => ['Proposée par', ['col:created_by']], 'traite_par' => ['Tranchée par', ['col:traite_par']]], 'choix' => ['categorie' => ['Catégorie', 'categorie', 'App\Models\Intranet\Idee::CATEGORIES']], 'dates' => $creation, 'tris' => $tri()],
    'newsletter' => ['personnes' => $auteur, 'dates' => ['publiee_le' => 'Publiée le'] + $creation, 'tris' => $tri()],
]];
