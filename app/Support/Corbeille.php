<?php

namespace App\Support;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Corbeille : tous les modèles à suppression douce (SoftDeletes).
 * Le journal `corbeille_journal` garde qui a supprimé quoi et quand ; la restauration et
 * la suppression définitive sont réservées aux super-admins (Admin\CorbeilleController).
 */
class Corbeille
{
    /** Noms lisibles des types les plus courants (sinon : nom de la classe). */
    private const NOMS = [
        'User' => 'Utilisateur', 'Employee' => 'Employé', 'Absence' => 'Absence', 'Paie' => 'Bulletin de paie', 'Affilie' => 'Ayant droit',
        'Pointage' => 'Pointage', 'PointPointage' => 'Point de pointage', 'Mission' => 'Mission', 'Formation' => 'Formation', 'Sanction' => 'Sanction', 'Depart' => 'Départ', 'Recrutement' => 'Recrutement',
        'Postulant' => 'Candidat', 'Organisation' => 'Organisation', 'TypeOrganisation' => 'Type d\'organisation',
        'Intranet\\Projet' => 'Projet', 'Intranet\\Tache' => 'Tâche', 'Intranet\\ProjetPhase' => 'Phase de projet', 'Intranet\\Jalon' => 'Jalon', 'Intranet\\ProjetCommission' => 'Commission de projet',
        'Intranet\\Annonce' => 'Annonce', 'Intranet\\News' => 'Actualité', 'Intranet\\Evenement' => 'Événement', 'Intranet\\Courrier' => 'Courrier',
        'Intranet\\Ressource' => 'Document', 'Intranet\\Media' => 'Média', 'Intranet\\Archive' => 'Archive', 'Intranet\\Template' => 'Modèle de document',
        'Intranet\\WikiArticle' => 'Article wiki', 'Intranet\\Contact' => 'Contact CRM', 'Intranet\\ContactOrganisation' => 'Organisation CRM',
        'Intranet\\Opportunite' => 'Opportunité', 'Intranet\\Newsletter' => 'Newsletter', 'Intranet\\MailListe' => 'Liste de diffusion',
        'Intranet\\Kpi' => 'Indicateur (KPI)', 'Intranet\\Objectif' => 'Objectif', 'Intranet\\Rapport' => 'Rapport', 'Intranet\\Groupe' => 'Équipe',
        'Intranet\\Service' => 'Entité de l\'annuaire', 'Facture' => 'Facture', 'Client' => 'Client', 'Fournisseur' => 'Fournisseur',
        'CommandeFournisseur' => 'Commande fournisseur', 'Immobilisation' => 'Immobilisation', 'Dysfonctionnement' => 'Dysfonctionnement',
        'Referentiel\\Poste' => 'Poste', 'Referentiel\\Departement' => 'Département', 'Exercice' => 'Exercice budgétaire', 'Entite' => 'Entité financière',
    ];

    /** Données privées exclues de la corbeille globale (elles ont leur propre corbeille). */
    private const PRIVES = [\App\Models\Intranet\Note::class];

    /** Colonnes essayées, dans l'ordre, pour nommer un enregistrement. */
    private const COLONNES_LIBELLE = ['titre', 'title', 'nom', 'label', 'libelle', 'objet', 'raison_sociale', 'designation', 'reference', 'numero', 'code', 'email', 'name'];

    /** @return array<string, class-string<Model>> clé courte => classe */
    public static function types(): array
    {
        return Cache::remember('corbeille.types', 3600, function () {
            $types = [];
            foreach (new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator(app_path('Models'))) as $f) {
                if ($f->getExtension() !== 'php') continue;
                $relatif = str_replace(['/', '.php'], ['\\', ''], substr($f->getPathname(), strlen(app_path('Models')) + 1));
                $classe = 'App\\Models\\'.$relatif;
                if (!class_exists($classe) || !is_subclass_of($classe, Model::class) || (new \ReflectionClass($classe))->isAbstract()) continue;
                if (!in_array(SoftDeletes::class, class_uses_recursive($classe), true)) continue;
                if (in_array($classe, self::PRIVES, true)) continue;
                $types[self::cle($classe)] = $classe;
            }
            ksort($types);
            return $types;
        });
    }

    public static function cle(string $classe): string
    {
        return Str::kebab(str_replace('\\', '', Str::after($classe, 'App\\Models\\')));
    }

    public static function nomType(string $classe): string
    {
        $court = Str::after($classe, 'App\\Models\\');
        return self::NOMS[$court] ?? Str::headline(class_basename($classe));
    }

    public static function libelle(Model $m): string
    {
        if ($m instanceof \App\Models\User) return trim($m->prenoms.' '.$m->name).' <'.$m->email.'>';
        if (isset($m->prenoms) && (isset($m->nom) || isset($m->noms))) return trim($m->prenoms.' '.($m->nom ?? $m->noms));
        foreach (self::COLONNES_LIBELLE as $c) {
            $v = $m->getAttribute($c);
            if (is_scalar($v) && trim((string) $v) !== '') return Str::limit(trim(strip_tags((string) $v)), 200);
        }
        return self::nomType(get_class($m)).' n°'.$m->getKey();
    }

    /** Colonne de recherche d'un type (première colonne de libellé existante). */
    public static function colonneRecherche(string $classe): ?string
    {
        $colonnes = \Illuminate\Support\Facades\Schema::getColumnListing((new $classe)->getTable());
        foreach (self::COLONNES_LIBELLE as $c) if (in_array($c, $colonnes, true)) return $c;
        return null;
    }

    public static function journaliser(Model $m): void
    {
        DB::table('corbeille_journal')->updateOrInsert(
            ['modele' => get_class($m), 'modele_id' => $m->getKey()],
            ['libelle' => Str::limit(self::libelle($m), 250, ''), 'supprime_par' => auth()->id(), 'supprime_le' => now()],
        );
        Cache::forget('corbeille.total');
    }

    public static function oublier(Model $m): void
    {
        DB::table('corbeille_journal')->where('modele', get_class($m))->where('modele_id', $m->getKey())->delete();
        Cache::forget('corbeille.total');
    }

    /** Nombre total d'éléments en corbeille (badge du menu). */
    public static function total(): int
    {
        return Cache::remember('corbeille.total', 300, function () {
            $n = 0;
            foreach (self::types() as $classe) {
                try { $n += $classe::onlyTrashed()->count(); } catch (\Throwable) {}
            }
            return $n;
        });
    }
}
