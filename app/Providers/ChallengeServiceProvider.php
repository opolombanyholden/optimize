<?php

namespace App\Providers;

use App\Models\Intranet\Idee;
use App\Services\Challenge\Points;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\ServiceProvider;

/**
 * Challenge : les actions utiles de la plateforme rapportent des points automatiquement
 * (parcours interne). La connexion active est notée par le middleware SuiviActivite,
 * les sondages / quiz et les idées validées par leurs contrôleurs.
 */
class ChallengeServiceProvider extends ServiceProvider
{
    /** Contenus publiés et commentaires : « commentaire ou contribution » (auteur, colonne). */
    private const CONTRIBUTIONS = [
        \App\Models\Intranet\Commentaire::class => 'user_id',
        \App\Models\Intranet\Annonce::class     => 'created_by',
        \App\Models\Intranet\News::class        => 'created_by',
        \App\Models\Social\Post::class          => 'created_by',
        \App\Models\Intranet\WikiArticle::class => 'created_by',
        \App\Models\Intranet\Rapport::class     => 'created_by',
        \App\Models\Intranet\Ressource::class   => 'created_by',
        \App\Models\Intranet\Archive::class     => 'created_by',
        \App\Models\Intranet\Media::class       => 'created_by',
        \App\Models\Intranet\Evenement::class   => 'created_by',
        Idee::class                             => 'created_by',
    ];

    /** Démarches métier faites dans la plateforme : « usage d'un service ou processus ». */
    private const SERVICES = [
        \App\Models\ReservationSalle::class   => ['demandeur_id', 'Demande de salle'],
        \App\Models\Approvisionnement::class  => ['demandeur_id', "Demande d'approvisionnement"],
        \App\Models\Dysfonctionnement::class  => ['declarant_id', 'Signalement aux Moyens généraux'],
    ];

    public function boot(): void
    {
        foreach (self::CONTRIBUTIONS as $classe => $col) {
            if (!class_exists($classe)) continue;
            $classe::created(fn(Model $m) => Points::noter((int) $m->getAttribute($col), 'contribution', $m, null, self::libelle($m)));
            $classe::deleted(fn(Model $m) => Points::retirer('contribution', $m));
        }
        foreach (self::SERVICES as $classe => [$col, $lib]) {
            if (!class_exists($classe)) continue;
            $classe::created(fn(Model $m) => Points::noter((int) $m->getAttribute($col), 'service', $m, null, $lib));
        }

        // Consultation de contenus distincts : première ouverture d'un contenu (une ligne par personne et contenu)
        \App\Models\Intranet\Vue::created(function (Model $v) {
            Points::noter((int) $v->user_id, 'consultation', $v->viewable_type, (int) $v->viewable_id, 'Consultation');
        });

        // Demande d'absence : l'agent lié à la fiche employé
        if (class_exists(\App\Models\Absence::class)) {
            \App\Models\Absence::created(function (Model $a) {
                $u = DB::table('employees')->where('id', $a->employee_id)->value('user_id');
                Points::noter($u ? (int) $u : null, 'service', $a, null, "Demande d'absence");
            });
        }
        // Courrier traité
        \App\Models\Intranet\Courrier::updated(function (Model $c) {
            if ($c->wasChanged('traite_par') && $c->traite_par) Points::noter((int) $c->traite_par, 'service', $c, null, 'Courrier traité');
        });
        // Tâche terminée : responsable et personnes assignées
        \App\Models\Intranet\Tache::updated(function (Model $t) {
            if (!$t->wasChanged('statut_id')) return;
            $termine = DB::table('intranet_statuts')->where('id', $t->statut_id)->value('libelle');
            if ($termine !== 'Terminé') return;
            $ids = DB::table('intranet_tache_user')->where('tache_id', $t->id)->pluck('user_id')->push($t->responsable_id)->filter()->unique();
            foreach ($ids as $u) Points::noter((int) $u, 'service', $t, null, 'Tâche terminée');
        });
        // Idée retenue par un responsable
        Idee::updated(function (Idee $i) {
            if (!$i->wasChanged('statut')) return;
            $retenue = in_array($i->statut, Idee::RETENUES, true);
            $etaitRetenue = in_array($i->getOriginal('statut'), Idee::RETENUES, true);
            if ($retenue) Points::noter((int) $i->created_by, 'idee', $i, null, 'Idée retenue : '.$i->titre);
            elseif ($etaitRetenue) Points::retirer('idee', $i);
        });
    }

    private static function libelle(Model $m): string
    {
        $titre = $m->getAttribute('titre') ?? $m->getAttribute('title') ?? $m->getAttribute('nom');
        $type = match (class_basename($m)) {
            'Commentaire' => 'Commentaire', 'Annonce' => 'Annonce', 'News' => 'Actualité', 'Post' => 'Publication',
            'WikiArticle' => 'Article wiki', 'Rapport' => 'Compte rendu / rapport', 'Ressource', 'Archive', 'Media' => 'Document',
            'Evenement' => 'Événement', 'Idee' => 'Idée proposée', default => 'Contribution',
        };
        return $titre ? $type.' : '.$titre : $type;
    }
}
