<?php

namespace Database\Seeders;

use App\Models\Referentiel\Poste;
use Illuminate\Database\Seeder;

/**
 * Postes de l'ANPI-Gabon, repris de l'état des effectifs au 20/02/2026
 * (intitulés dédoublonnés et orthographe harmonisée). L'ordre suit l'organigramme.
 * Ré-exécutable : met à jour les postes existants par leur code.
 */
class PostesAnpiSeeder extends Seeder
{
    public function run(): void
    {
        $postes = [
            ['PRESIDENT_DU_CONSEIL_DADMINISTRATION', 'Président du Conseil d\'Administration'],
            ['CHARGE_DETUDES_PCA', 'Chargé d\'Études PCA'],
            ['SECRETAIRE_PARTICULIERE_PCA', 'Secrétaire Particulière PCA'],
            ['DIRECTEUR_GENERAL', 'Directeur Général'],
            ['CHARGE_DETUDES_DG', 'Chargé d\'Études DG'],
            ['GESTIONNAIRE_ACCUEIL_COURRIER', 'Gestionnaire Accueil Courrier'],
            ['AGENT_DACCUEIL', 'Agent d\'accueil'],
            ['ASSISTANTE_EXECUTIVE_DU_DG', 'Assistante Exécutive du DG'],
            ['GESTIONNAIRE_DE_PROJETS', 'Gestionnaire de projets'],
            ['CHARGE_DU_PROTOCOLE', 'Chargé du Protocole'],
            ['CADRE_ADMINISTRATIF', 'Cadre Administratif'],
            ['CHARGE_DETUDES_AUPRES_DES_CONSEILLERS_DU_DG', 'Chargé d\'Études auprès des Conseillers du DG'],
            ['DIRECTEUR_GENERAL_ADJOINT', 'Directeur Général Adjoint'],
            ['CHARGE_DETUDES_DGA', 'Chargé d\'Études DGA'],
            ['ASSISTANTE_DGA', 'Assistante DGA'],
            ['ASSISTANT_DE_DIRECTION', 'Assistant de Direction'],
            ['CONSEILLER_TECHNIQUE_ATTRACTIVITE_DES_INVESTIS', 'Conseiller Technique Attractivité des Investissements et Réinvestissements'],
            ['CONSEILLER_TECHNIQUE_OPTIMISATION_DU_PROCESSUS', 'Conseiller Technique Optimisation du processus de formalisation des entreprises'],
            ['CONSEILLER_TECHNIQUE_COORDINATION_DES_PROGRAMM', 'Conseiller Technique Coordination des Programmes et Partenariats'],
            ['CONSEILLER_DU_DG_CHARGE_DE_LA_PROMOTION_DES_IN', 'Conseiller du DG chargé de la Promotion des Investissements'],
            ['CONSEILLER_DU_DIRECTEUR_GENERAL_CHARGE_DE_LA_C', 'Conseiller du Directeur Général chargé de la Communication'],
            ['CONSEILLER_TECHNIQUE_CHARGE_DES_REFORMES', 'Conseiller Technique chargé des Réformes'],
            ['CHEF_DE_SERVICE_JURIDIQUE_ET_GESTION_DES_ACTES', 'Chef de Service Juridique et Gestion des Actes'],
            ['COMMISSAIRE_HCI', 'Commissaire HCI'],
            ['JURISTE_EN_CHARGE_DE_LA_GOUVERNANCE', 'Juriste en charge de la Gouvernance'],
            ['JURISTE_EN_CHARGE_DE_LA_CONFORMITE', 'Juriste en charge de la Conformité'],
            ['CHEF_DE_BUREAU', 'Chef de Bureau'],
            ['INTERLOCUTEUR_GESTIONNAIRE_UNIQUE', 'Interlocuteur Gestionnaire Unique'],
            ['DELEGUE_PROVINCIAL', 'Délégué Provincial'],
            ['RESPONSABLE_ACCOMPAGNEMENT_DES_OPERATEURS', 'Responsable Accompagnement des opérateurs'],
            ['GESTIONNAIRE_ADMINISTRATIVE', 'Gestionnaire Administrative'],
            ['GESTIONNAIRE_ACCOMPAGNEMENT', 'Gestionnaire Accompagnement'],
            ['TECHNICIEN_INFORMATIQUE', 'Technicien Informatique'],
            ['AGENT_ADMINISTRATIF', 'Agent Administratif'],
            ['CHAUFFEUR_COURSIER', 'Chauffeur Coursier'],
            ['REPRESENTANTE_ANTENNE_FRANCEVILLE', 'Représentante Antenne Franceville'],
            ['GESTIONNAIRE_CAISSE', 'Gestionnaire Caisse'],
            ['SECRETAIRE', 'Secrétaire'],
            ['TECHNICIENNE_DE_SURFACE', 'Technicienne de Surface'],
            ['REPRESENTANT_OGOOUE_MARITIME', 'Représentant Ogooué Maritime'],
            ['REPRESENTANTE_WOLEU_NTEM', 'Représentante Woleu Ntem'],
            ['REPRESENTANT_NGOUNIE', 'Représentant Ngounié'],
            ['DIRECTEUR', 'Directeur'],
            ['CHEF_DE_SERVICE_COMPTABILITE', 'Chef de Service Comptabilité'],
            ['GESTIONNAIRE_COMPTABILITE_GENERALE', 'Gestionnaire Comptabilité Générale'],
            ['CAISSIERE', 'Caissière'],
            ['COMPTABLE', 'Comptable'],
            ['SECRETAIRE_COMPTABLE', 'Secrétaire Comptable'],
            ['CHEF_DE_SERVICE_ACHAT_ET_MOYENS_GENERAUX', 'Chef de Service Achat et Moyens Généraux'],
            ['APPROVISIONNEUR', 'Approvisionneur'],
            ['GESTIONNAIRE_ARCHIVES', 'Gestionnaire Archives'],
            ['ARCHIVISTE', 'Archiviste'],
            ['CHAUFFEUR_COURSIER_CHARGE_DES_MOYENS_GENERAUX', 'Chauffeur Coursier chargé des Moyens Généraux'],
            ['CHAUFFEUR_COURSIER_DG', 'Chauffeur Coursier DG'],
            ['CHAUFFEUR_COURSIER_DGA', 'Chauffeur Coursier DGA'],
            ['AGENT_MOYENS_GENERAUX', 'Agent Moyens Généraux'],
            ['CHEF_DE_SERVICE_SIT', 'Chef de Service SIT'],
            ['ADMINISTRATEUR_RESEAUX_ET_MAINTENANCE', 'Administrateur Réseaux et Maintenance'],
            ['ADMINISTRATEUR_SYSTEME_ET_SECURITE', 'Administrateur Système et Sécurité'],
            ['DEVELOPPEUR_APPLICATIF', 'Développeur Applicatif'],
            ['INFORMATICIEN', 'Informaticien'],
            ['DIRECTEUR_DES_RESSOURCES_HUMAINES_ET_DU_MANAGE', 'Directeur des Ressources Humaines et du Management de la Qualité'],
            ['CHEF_DE_SERVICE_GESTION_ADMINISTRATIVE_ET_PAIE', 'Chef de Service Gestion Administrative et Paie'],
            ['GESTIONNAIRE_ADMINISTRATIF_ET_PAIE', 'Gestionnaire Administratif et Paie'],
            ['TECHNICIEN_ADMINISTRATIF', 'Technicien administratif'],
            ['CHEF_DE_SERVICE_GPEC', 'Chef de Service GPEC'],
            ['GESTIONNAIRE_GPEC', 'Gestionnaire GPEC'],
            ['GESTIONNAIRE_RH_EN_CHARGE_DE_LA_FORMATION', 'Gestionnaire RH en charge de la Formation'],
            ['AUDITEUR_QUALITE', 'Auditeur Qualité'],
            ['ASSISTANTE_QUALITE', 'Assistante Qualité'],
            ['CHEF_DE_SERVICE_GESTION_RELATION_CLIENT', 'Chef de Service Gestion Relation Client'],
            ['GESTIONNAIRE_RELATION_CLIENT', 'Gestionnaire Relation Client'],
            ['AGENT_DACCUEIL_MEZZANINE', 'Agent d\'accueil Mezzanine'],
            ['DIRECTEUR_DU_GUICHET_DE_LINVESTISSEMENT', 'Directeur du Guichet de l\'Investissement'],
            ['COORDONNATEUR_GNI', 'Coordonnateur GNI'],
            ['INTERLOCUTEUR_GESTIONNAIRE_UNIQUE_GNI', 'Interlocuteur Gestionnaire Unique GNI'],
            ['GESTIONNAIRE_FORMALISATION', 'Gestionnaire Formalisation'],
            ['INTERLOCUTEUR_GESTIONNAIRE_UNIQUE_ZIS_BAIE_DES', 'Interlocuteur Gestionnaire Unique ZIS Baie des Rois'],
            ['INTERLOCUTEUR_GESTIONNAIRE_UNIQUE_PROVINCES', 'Interlocuteur Gestionnaire Unique Provinces'],
            ['INTERLOCUTEUR_GESTIONNAIRE_UNIQUE_COULOIR_CABI', 'Interlocuteur Gestionnaire Unique couloir Cabinet'],
            ['CHEF_DE_SERVICE_TRANSMISSION', 'Chef de Service Transmission'],
            ['GESTIONNAIRE_TRANSMISSION', 'Gestionnaire Transmission'],
            ['CHEF_DE_SERVICE_SUIVI_DES_ENTREPRISES', 'Chef de Service suivi des entreprises'],
            ['GESTIONNAIRE_SUIVI_DES_ENTREPRISES', 'Gestionnaire suivi des entreprises'],
            ['GESTIONNAIRE_SUIVI_DES_OPERATEURS', 'Gestionnaire suivi des opérateurs'],
            ['CHEF_DE_SERVICE_PROMOTION_DES_INVESTISSEMENTS', 'Chef de Service Promotion des Investissements et des Exportations'],
            ['CHARGE_DAFFAIRES', 'Chargé d\'Affaires'],
            ['ASSISTANTE_CHARGEE_DAFFAIRES', 'Assistante Chargée d\'Affaires'],
            ['CHEF_DE_SERVICE_FACILITATION_ET_APPUI_A_LA_DIP', 'Chef de Service Facilitation et Appui à la Diplomatie'],
            ['GESTIONNAIRE_ZONE_AFRIQUE', 'Gestionnaire Zone Afrique'],
            ['CHEF_DE_SERVICE_ACCOMPAGNEMENT_ET_ENCADREMENT', 'Chef de Service Accompagnement et Encadrement'],
            ['CONSEILLER_DENTREPRISE', 'Conseiller d\'entreprise'],
            ['AGENT_ACCOMPAGNEMENT', 'Agent Accompagnement'],
            ['CHEF_DE_PROJET_EN_CHARGE_DES_ETUDES', 'Chef de Projet en charge des Études'],
            ['CHEF_DE_PROJET_EN_CHARGE_DES_PARTENARIATS', 'Chef de Projet en charge des Partenariats'],
            ['ASSISTANTE_PROJETS', 'Assistante Projets'],
            ['AGENT_LABELLISATION_DES_PME', 'Agent Labellisation des PME'],
            ['CHEF_DE_SERVICE_COMMUNICATION', 'Chef de Service Communication'],
            ['GESTIONNAIRE_DIGITAL', 'Gestionnaire Digital'],
            ['GESTIONNAIRE_MARKETING', 'Gestionnaire Marketing'],
            ['CHEF_DE_SERVICE_VEILLE_ET_INTELLIGENCE_ECONOMI', 'Chef de Service Veille et Intelligence Économique'],
            ['GESTIONNAIRE_VIE', 'Gestionnaire VIE'],
            ['ANALYSTE_INTELLIGENCE_ECONOMIQUE', 'Analyste intelligence économique'],
            ['SECRETAIRE_PERMANENT_ADJOINT_HCI', 'Secrétaire Permanent Adjoint HCI'],
            ['CHEF_DE_SERVICE_MARKETING', 'Chef de Service Marketing'],
            ['INFOGRAPHE', 'Infographe'],
            ['MONTEUR_VIDEO_ET_CINEASTE', 'Monteur Vidéo et Cinéaste'],
        ];

        foreach ($postes as $i => [$code, $libelle]) {
            Poste::withTrashed()->updateOrCreate(
                ['code' => $code],
                ['libelle' => $libelle, 'ordre' => ($i + 1) * 10, 'statut' => 1, 'deleted_at' => null]
            );
        }
    }
}
