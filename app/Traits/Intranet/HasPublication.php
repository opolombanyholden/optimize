<?php

namespace App\Traits\Intranet;

use App\Models\Intranet\Publication;
use App\Models\Intranet\PublicationCible;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

/**
 * Trait HasPublication
 *
 * À ajouter sur tout modèle intranet publiable.
 * Gère : visibilité (public / privé / brouillon),
 * ciblage (users / groupes / entités), options sociales.
 */
trait HasPublication
{
    // ── Relation polymorphique vers Publication ──────────────
    /** Listes : seuls les contenus visibles par l'utilisateur (App\Support\Visibilite, actif sur les pages de liste). */
    public static function bootHasPublication(): void
    {
        static::addGlobalScope('visibilite', new \App\Support\Visibilite());
    }

    public function publication()
    {
        return $this->morphOne(Publication::class, 'publishable');
    }

    // ── Accès rapide aux cibles ──────────────────────────────
    public function ciblesPublication()
    {
        return $this->publication?->cibles ?? collect();
    }

    // ── Publication rapide ───────────────────────────────────
    /**
     * Publie le contenu avec la visibilité et les cibles données.
     *
     * @param string       $visibilite  'public' | 'prive' | 'brouillon'
     * @param array        $cibles      [['type'=>'user','id'=>1], ['type'=>'groupe','id'=>2], …]
     * @param array        $options     ['likes_actifs'=>true, 'commentaires_actifs'=>true, …]
     */
    public function publier(string $visibilite = 'public', array $cibles = [], array $options = []): Publication
    {
        // « silencieux » : pas de notification (dossiers créés automatiquement, imports…)
        $silencieux = (bool) ($options['silencieux'] ?? false);
        unset($options['silencieux']);

        // Personnes qui voyaient déjà ce contenu privé : elles ne sont pas prévenues une seconde fois
        $avant = $this->publication()->with('cibles')->first();
        $dejaPrevenus = $avant && $avant->visibilite === 'prive'
            ? \App\Services\Notifier::personnes($avant->cibles->map(fn($c) => ['type' => $c->cible_type, 'id' => $c->cible_id])->all())
            : collect();

        $pub = $this->publication()->updateOrCreate(
            ['publishable_id' => $this->id, 'publishable_type' => static::class],
            array_merge([
                'visibilite'           => $visibilite,
                'likes_actifs'         => $options['likes_actifs'] ?? false,
                'commentaires_actifs'  => $options['commentaires_actifs'] ?? true,   // commentaires ouverts par défaut
                'partage_actif'        => $options['partage_actif'] ?? false,
                'publie_le'            => $options['publie_le'] ?? now(),
                'expire_le'            => $options['expire_le'] ?? null,
                'created_by'           => auth()->id(),
            ], $options)
        );

        // Entités de l'organigramme choisies dans « Groupes ciblés » (voir le middleware CiblesEntites)
        if (app()->bound('request') && is_array($ids = request()->input('cibles_entites'))) {
            $valides = \App\Models\Organisation::whereIn('id', array_map('intval', $ids))->pluck('id');
            foreach ($valides as $id) {
                if (!collect($cibles)->contains(fn($c) => $c['type'] === 'entite' && (int) $c['id'] === $id)) $cibles[] = ['type' => 'entite', 'id' => $id];
            }
        }

        // Remplacer les cibles
        PublicationCible::where('publication_id', $pub->id)->delete();
        foreach ($cibles as $cible) {
            PublicationCible::create([
                'publication_id' => $pub->id,
                'cible_type'     => $cible['type'],   // user | groupe | entite
                'cible_id'       => $cible['id'],
            ]);
        }

        // Contenu destiné à des personnes précises : elles sont prévenues (intranet, mail, téléphone)
        if ($visibilite === 'prive' && !$silencieux && $cibles) {
            $nouveaux = \App\Services\Notifier::personnes($cibles)->diff($dejaPrevenus);
            if ($nouveaux->isNotEmpty()) \App\Services\Notifier::contenuPartage($this, $nouveaux);
        }

        return $pub;
    }

    // ── Vérifications ────────────────────────────────────────
    public function estPublic(): bool
    {
        return $this->publication?->visibilite === 'public';
    }

    public function estBrouillon(): bool
    {
        return !$this->publication || $this->publication->visibilite === 'brouillon';
    }

    public function likesActifs(): bool
    {
        return (bool) $this->publication?->likes_actifs;
    }

    public function commentairesActifs(): bool
    {
        return (bool) ($this->publication?->commentaires_actifs ?? true);   // ouverts par défaut
    }

    /**
     * Vérifie si un utilisateur peut voir ce contenu.
     */
    public function estVisiblePar(User $user): bool
    {
        if (!$this->publication) return false;
        return $this->publication->estVisible($user);
    }

    // ── Scope : contenus visibles pour un utilisateur ────────
    public function scopeVisiblePar(Builder $query, User $user): Builder
    {
        // Le super-admin voit tout ce qui est publié (public ou privé), pas les brouillons
        if (\App\Support\FiltreCollaborateur::estSuperviseur($user)) {
            return $query->whereHas('publication', fn($q) => $q->where('visibilite', '!=', 'brouillon'));
        }
        return $query->whereHas('publication', function ($q) use ($user) {
            $q->where(function ($inner) use ($user) {
                // Publics
                $inner->where('visibilite', 'public')
                      ->orWhere(function ($priv) use ($user) {
                          // Privés + cible = user
                          $priv->where('visibilite', 'prive')
                               ->whereHas('cibles', fn($c) =>
                                   $c->where('cible_type', 'user')->where('cible_id', $user->id)
                               );
                      })
                      ->orWhere(function ($grp) use ($user) {
                          // Privés + cible = groupe dont l'user est membre
                          $groupeIds = $user->groupesIntranet()->pluck('intranet_groupes.id');
                          $grp->where('visibilite', 'prive')
                              ->whereHas('cibles', fn($c) =>
                                  $c->where('cible_type', 'groupe')->whereIn('cible_id', $groupeIds)
                              );
                      })
                      ->orWhere(function ($ent) use ($user) {
                          // Privés + cible = une entité de l'user (ou une entité parente)
                          $ent->where('visibilite', 'prive')
                              ->whereHas('cibles', fn($c) =>
                                  $c->where('cible_type', 'entite')->whereIn('cible_id', $user->idsEntitesVisibles() ?: [0])
                              );
                      });
            });
        });
    }

    // ── Scope : publiés (pas brouillon, pas expiré) ──────────
    public function scopePublies(Builder $query): Builder
    {
        return $query->whereHas('publication', function ($q) {
            $q->whereIn('visibilite', ['public', 'prive'])
              ->where(fn($d) => $d->whereNull('publie_le')->orWhere('publie_le', '<=', now()))
              ->where(fn($e) => $e->whereNull('expire_le')->orWhere('expire_le', '>=', now()));
        });
    }
}
