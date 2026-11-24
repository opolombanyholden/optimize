<?php

namespace App\Models\Intranet;

use App\Models\User;
use App\Traits\Intranet\HasCommentaires;
use App\Traits\Intranet\HasCommission;
use App\Traits\Intranet\HasLikes;
use App\Traits\Intranet\HasPiecesJointes;
use App\Traits\Intranet\HasPublication;
use App\Traits\Intranet\HasProtection;
use App\Traits\Intranet\HasVues;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class Tache extends Model
{
    use HasPublication, HasLikes, HasCommentaires, HasVues, HasPiecesJointes, HasProtection, HasCommission, SoftDeletes;

    protected $table = 'intranet_taches';

    protected $fillable = [
        'titre', 'slug', 'description', 'resume', 'besoins',
        'projet_id', 'phase_id', 'jalon_id', 'objectif_id', 'priorite_id', 'statut_id',
        'responsable_id', 'commission_id', 'created_by',
        'date_debut', 'date_fin', 'date_debut_reelle', 'date_fin_reelle',
        'heures_estimees', 'heures_reelles', 'temps_reel_heures',
        'avancement', 'ordre', 'est_jalon',
        'cout_execution', 'devise_cout', 'ponderation',
        'statut_validation', 'soumis_le', 'valide_le', 'motif_rejet',
        'note_evaluation', 'appreciation', 'evalue_par', 'evalue_le',
        'media_principal', 'media_principal_type', 'vues_count',
        'deadline_alerted_at',
    ];

    protected $casts = [
        'description' => \App\Casts\HtmlNettoye::class,   // texte riche nettoyé (affiché sans échappement)
        'besoins' => \App\Casts\HtmlNettoye::class,   // texte riche nettoyé (affiché sans échappement)
        'date_debut'        => 'date',
        'date_fin'          => 'date',
        'date_debut_reelle' => 'date',
        'date_fin_reelle'   => 'date',
        'est_jalon'         => 'boolean',
        'avancement'        => 'integer',
        'heures_estimees'   => 'decimal:2',
        'heures_reelles'    => 'decimal:2',
        'temps_reel_heures' => 'decimal:2',
        'cout_execution'    => 'decimal:2',
        'ponderation'       => 'decimal:2',
        'note_evaluation'   => 'integer',
        'soumis_le'         => 'datetime',
        'valide_le'         => 'datetime',
        'evalue_le'         => 'datetime',
        'vues_count'        => 'integer',
        'deadline_alerted_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::creating(function (Tache $t) {
            if (empty($t->slug)) {
                $base = Str::slug($t->titre) ?: 'tache';
                $slug = $base; $i = 2;
                while (static::where('slug', $slug)->exists()) { $slug = $base . '-' . $i++; }
                $t->slug = $slug;
            }
        });

        static::saving(function (Tache $t) {
            $t->suivreDatesEtTemps();
            if ($t->estDansProjet()) {
                // Pondération obligatoire dans un projet (une ancienne tâche sans pondération reste suivie, mais doit la recevoir à sa modification)
                if ((float) $t->ponderation <= 0 && (!$t->exists || $t->isDirty(['projet_id', 'phase_id', 'jalon_id', 'ponderation']))) {
                    throw \Illuminate\Validation\ValidationException::withMessages(['ponderation' => self::MESSAGE_PONDERATION]);
                }
                return;
            }
            $t->ponderation = null;   // sans objet hors projet
            // Hors projet : réalisée, validée et terminée → 100 %
            if ($t->statut_validation === 'approuve' && $t->statut_id && (int) $t->statut_id === (int) Statut::where('libelle', 'Terminé')->value('id')) {
                $t->avancement = 100;
            }
        });
    }

    public const MESSAGE_PONDERATION = 'La pondération dans le projet est obligatoire (supérieure à 0, 100 % au plus) pour une tâche rattachée à un projet, une phase ou un jalon.';

    /**
     * Dates réelles et temps, jamais saisis :
     *  - début réel : passage au statut « En cours » (à défaut, jour de la clôture) ;
     *  - fin réelle : clôture (statut « Terminé » ou validation) ; effacée si la tâche est rouverte ;
     *  - temps estimé / réel : jours travaillés entre les deux dates × heures par jour (config/taches.php).
     */
    private function suivreDatesEtTemps(): void
    {
        $statuts = Statut::whereIn('libelle', ['En cours', 'Terminé'])->pluck('id', 'libelle');
        $est = fn($id, string $libelle) => $id && isset($statuts[$libelle]) && (int) $id === (int) $statuts[$libelle];
        $close = $est($this->statut_id, 'Terminé') || $this->statut_validation === 'approuve';
        $etaitClose = $this->exists && ($est($this->getOriginal('statut_id'), 'Terminé') || $this->getOriginal('statut_validation') === 'approuve');

        if ($est($this->statut_id, 'En cours') && (!$this->exists || $this->isDirty('statut_id'))) $this->date_debut_reelle ??= today();
        if ($close && !$etaitClose) {
            $this->date_fin_reelle = today();
            $this->date_debut_reelle ??= today();
        } elseif (!$close && $etaitClose) {
            $this->date_fin_reelle = null;
        }
        $this->heures_estimees = self::heuresEntre($this->date_debut, $this->date_fin);
        $this->temps_reel_heures = self::heuresEntre($this->date_debut_reelle, $this->date_fin_reelle);
    }

    /** Responsable, personne assignée, auteur ou gestionnaire des tâches. */
    public function estConfieeA(?User $u): bool
    {
        return $u && ((int) $this->responsable_id === $u->id || $this->assignes()->whereKey($u->id)->exists()
            || (int) $this->created_by === $u->id || $this->confieeACommissionDe($u) || \App\Support\Proprietaire::possede($u, 'update:tache_intranet'));
    }

    /** Commission de la tâche, à défaut celle de son jalon ou de sa phase. */
    public function commissionEffective(): ?ProjetCommission
    {
        return $this->commission ?? $this->jalon?->commission ?? $this->phase?->commission;
    }

    /** Membre de la commission concernée (la tâche lui est visible). */
    public function dansCommission(?User $u): bool
    {
        return $u && (bool) $this->commissionEffective()?->personnes()->whereKey($u->id)->exists();
    }

    /** À faire par la commission : tâche confiée à elle, ou tâche de sa phase / son jalon que personne n'a en charge. */
    public function confieeACommissionDe(?User $u): bool
    {
        return $this->dansCommission($u) && ($this->commission || (!$this->responsable_id && !$this->assignes()->exists()));
    }

    public function scopeDansCommissionDe(Builder $q, int $userId): Builder
    {
        return $q->where(fn($w) => $w->whereIn('intranet_taches.commission_id', ProjetCommission::idsDe($userId))
            ->orWhere(fn($x) => self::sansCommission($x) && self::parHeritage($x, $userId)));
    }

    public function scopeConfieesACommissionDe(Builder $q, int $userId): Builder
    {
        return $q->where(fn($w) => $w->whereIn('intranet_taches.commission_id', ProjetCommission::idsDe($userId))
            ->orWhere(fn($x) => self::sansCommission($x) && self::parHeritage($x, $userId) && $x->whereNull('intranet_taches.responsable_id')->whereDoesntHave('assignes')));
    }

    private static function sansCommission($q)
    {
        return $q->whereNotIn(DB::raw('coalesce(intranet_taches.commission_id, 0)'), self::commissionsActives());
    }

    /** Le jalon prime sur la phase. */
    private static function parHeritage($q, int $userId)
    {
        $elements = fn(string $table) => DB::table($table)->select('id')->whereNull('deleted_at');
        return $q->where(fn($w) => $w
            ->whereIn('intranet_taches.jalon_id', $elements('intranet_jalons')->whereIn('commission_id', ProjetCommission::idsDe($userId)))
            ->orWhere(fn($x) => $x->whereIn('intranet_taches.phase_id', $elements('intranet_projet_phases')->whereIn('commission_id', ProjetCommission::idsDe($userId)))
                ->whereNotIn(DB::raw('coalesce(intranet_taches.jalon_id, 0)'), $elements('intranet_jalons')->whereIn('commission_id', self::commissionsActives()))));
    }

    private static function commissionsActives()
    {
        return DB::table('intranet_projet_commissions')->select('id')->whereNull('deleted_at');
    }

    /** Pas encore commencée (ou en pause), ni soumise ni validée. */
    public function peutDemarrer(): bool
    {
        return in_array($this->statut?->libelle, [null, 'Non démarré', 'En pause'], true)
            && !in_array($this->statut_validation, ['soumis', 'approuve'], true);
    }

    /** Heures de travail du premier au dernier jour compris (une journée au moins), null si une date manque. */
    public static function heuresEntre($debut, $fin): ?float
    {
        if (!$debut || !$fin || $fin->lt($debut)) return null;
        $total = (int) $debut->copy()->startOfDay()->diffInDays($fin->copy()->startOfDay()) + 1;
        $travailles = config('taches.jours_travailles');
        $jours = intdiv($total, 7) * count($travailles);
        for ($i = 0; $i < $total % 7; $i++) if (in_array($debut->copy()->addDays($i)->dayOfWeekIso, $travailles, true)) $jours++;
        return min(999999, max(1, $jours) * config('taches.heures_par_jour'));
    }

    /** Rattachée à un projet ou à un de ses éléments (phase, jalon). */
    public function estDansProjet(): bool
    {
        return $this->projet_id || $this->phase_id || $this->jalon_id;
    }

    public function ponderationManquante(): bool
    {
        return $this->estDansProjet() && (float) $this->ponderation <= 0;
    }

    // ── Relations ────────────────────────────────────────
    public function statut()      { return $this->belongsTo(Statut::class, 'statut_id'); }
    public function priorite()    { return $this->belongsTo(Priorite::class, 'priorite_id'); }
    public function projet()      { return $this->belongsTo(Projet::class, 'projet_id'); }
    public function objectif()    { return $this->belongsTo(Objectif::class, 'objectif_id'); }
    public function phase()       { return $this->belongsTo(ProjetPhase::class, 'phase_id'); }
    public function jalon()       { return $this->belongsTo(Jalon::class, 'jalon_id'); }
    public function responsable() { return $this->belongsTo(User::class, 'responsable_id'); }
    public function auteur()      { return $this->belongsTo(User::class, 'created_by'); }
    public function evaluateur()  { return $this->belongsTo(User::class, 'evalue_par'); }
    public function assignes()    { return $this->belongsToMany(User::class, 'intranet_tache_user'); }
    public function activites()   { return $this->hasMany(Activite::class, 'tache_id')->orderBy('ordre'); }
    public function checklist()   { return $this->hasMany(TacheChecklist::class, 'tache_id')->orderBy('ordre'); }
    public function livrables()   { return $this->hasMany(ProjetLivrable::class, 'tache_id'); }
    public function couts()       { return $this->hasMany(ProjetCout::class, 'tache_id'); }
    public function feuillesTemps() { return $this->hasMany(FeuilleTemps::class, 'tache_id'); }
    public function dependancesSortantes() { return $this->morphMany(Dependance::class, 'source'); }
    public function dependancesEntrantes() { return $this->morphMany(Dependance::class, 'cible'); }

    // Valideurs (users ou groupes)
    public function valideurs()
    {
        return $this->hasMany(TacheValideur::class, 'tache_id');
    }

    public function validateursUsers()
    {
        return $this->valideurs()->where('valideur_type', 'user');
    }

    public function validateursGroupes()
    {
        return $this->valideurs()->where('valideur_type', 'groupe');
    }

    // Historique
    public function historique()
    {
        return $this->hasMany(TacheHistorique::class, 'tache_id')->orderByDesc('created_at');
    }

    // ── Accessors ────────────────────────────────────────
    public function getMediaUrlAttribute(): ?string
    {
        if (! $this->media_principal) return null;
        return asset('storage/' . ltrim($this->media_principal, '/'));
    }

    public function getAvancementActivitesAttribute(): int
    {
        $acts = $this->activites;
        if ($acts->isEmpty()) return $this->avancement;
        return (int) $acts->avg('avancement');
    }

    /**
     * Coût total estimé : cout_execution + somme des lignes de coût estimées.
     */
    public function getCoutTotalEstimeAttribute(): float
    {
        return (float) ($this->cout_execution ?? 0) + (float) $this->couts->sum('montant_estime');
    }

    /**
     * Coût total réel : somme des lignes de coût réelles.
     */
    public function getCoutTotalReelAttribute(): float
    {
        return (float) $this->couts->sum('montant_reel');
    }

    public function getChecklistProgressionAttribute(): array
    {
        $items = $this->checklist;
        $total = $items->count();
        $done  = $items->where('complete', true)->count();
        return ['total' => $total, 'done' => $done, 'pct' => $total ? round($done / $total * 100) : 0];
    }

    protected function determinerVerrouillage(): bool
    {
        return $this->activites()->exists()
            || $this->commentaires()->exists()
            || $this->feuillesTemps()->exists()
            || $this->couts()->exists()
            || $this->avancement > 0;
    }

    public function estEnRetard(): bool
    {
        return ! in_array($this->statut?->libelle, ['Terminé', 'Annulé'])
            && $this->date_fin?->isPast();
    }

    public function getEstTermineeAttribute(): bool
    {
        return $this->statut?->libelle === 'Terminé' || $this->avancement >= 100;
    }

    public function getPrioriteCouleurAttribute(): string
    {
        return $this->priorite?->couleur ?? '#64748B';
    }

    public function getStatutCouleurAttribute(): string
    {
        return $this->statut?->couleur ?? '#64748B';
    }

    public function getValidationLibelleAttribute(): string
    {
        return match ($this->statut_validation) {
            'non_soumis' => 'Non soumis',
            'soumis'     => 'Soumis',
            'approuve'   => 'Approuvé',
            'rejete'     => 'Rejeté',
            'revisions'  => 'Révisions demandées',
            default      => '—',
        };
    }

    public function getValidationCouleurAttribute(): string
    {
        return match ($this->statut_validation) {
            'soumis'    => '#0891B2',
            'approuve'  => '#16A34A',
            'rejete'    => '#DC2626',
            'revisions' => '#F59E0B',
            default     => '#94A3B8',
        };
    }

    /**
     * Vérifie si l'utilisateur courant est valideur de cette tâche.
     */
    public function estValideur(?User $user = null): bool
    {
        $user = $user ?? auth()->user();
        if (! $user) return false;

        // Valideur direct
        if ($this->valideurs()->where('valideur_type', 'user')->where('valideur_id', $user->id)->exists()) {
            return true;
        }

        // Membre d'un groupe valideur
        $groupeIds = $this->valideurs()->where('valideur_type', 'groupe')->pluck('valideur_id');
        if ($groupeIds->isNotEmpty()) {
            return $user->groupesIntranet()->whereIn('intranet_groupes.id', $groupeIds)->exists();
        }

        return false;
    }

    // ── Workflow ─────────────────────────────────────────
    public function ajouterHistorique(string $action, ?string $commentaire = null, ?int $note = null, array $meta = []): TacheHistorique
    {
        return $this->historique()->create([
            'user_id'     => auth()->id(),
            'action'      => $action,
            'commentaire' => $commentaire,
            'note'        => $note,
            'meta'        => $meta,
        ]);
    }

    public function soumettrePourValidation(): void
    {
        $this->update([
            'statut_validation' => 'soumis',
            'soumis_le'         => now(),
        ]);
        $this->ajouterHistorique('soumis');
    }

    public function approuverTache(?string $commentaire = null): void
    {
        $data = [
            'statut_validation' => 'approuve',
            'valide_le'         => now(),
            'motif_rejet'       => null,
        ];
        // Hors projet, la validation termine la tâche (donc 100 %, voir saving)
        if (!$this->estDansProjet() && $this->statut?->libelle !== 'Annulé') {
            $data['statut_id'] = Statut::where('libelle', 'Terminé')->value('id') ?? $this->statut_id;
        }
        $this->update($data);
        $this->ajouterHistorique('approuve', $commentaire);
    }

    public function rejeterTache(string $motif): void
    {
        $this->update([
            'statut_validation' => 'rejete',
            'valide_le'         => now(),
            'motif_rejet'       => $motif,
        ]);
        $this->ajouterHistorique('rejete', $motif);
    }

    public function demanderRevisionsTache(string $commentaire): void
    {
        $this->update([
            'statut_validation' => 'revisions',
            'motif_rejet'       => $commentaire,
        ]);
        $this->ajouterHistorique('revisions_demandees', $commentaire);
    }

    public function evaluerTache(int $note, ?string $appreciation = null): void
    {
        $this->update([
            'note_evaluation' => $note,
            'appreciation'    => $appreciation,
            'evalue_par'      => auth()->id(),
            'evalue_le'       => now(),
        ]);
        $this->ajouterHistorique('evalue', $appreciation, $note);
    }

    // ── Scopes ───────────────────────────────────────────
    public function scopeAssigneesA(Builder $q, int $userId): Builder
    {
        return $q->where(function ($w) use ($userId) {
            $w->where('responsable_id', $userId)
              ->orWhereHas('assignes', fn($sub) => $sub->where('users.id', $userId))
              ->orWhere(fn($c) => $c->confieesACommissionDe($userId));
        });
    }

    public function scopeEnCours(Builder $q): Builder
    {
        return $q->whereHas('statut', fn($s) => $s->whereIn('libelle', ['En cours', 'Non démarré']));
    }

    public function scopeEnRetard(Builder $q): Builder
    {
        return $q->where('date_fin', '<', now())
                 ->whereHas('statut', fn($s) => $s->whereNotIn('libelle', ['Terminé', 'Annulé']));
    }

    public function scopeAValider(Builder $q, int $userId): Builder
    {
        return $q->where('statut_validation', 'soumis')
                 ->whereHas('valideurs', function ($w) use ($userId) {
                     $w->where(function ($sub) use ($userId) {
                         $sub->where('valideur_type', 'user')->where('valideur_id', $userId);
                     });
                 });
    }

    public function scopeRecherche(Builder $q, ?string $terme): Builder
    {
        if (! $terme) return $q;
        return $q->where(function ($w) use ($terme) {
            $w->where('titre', 'like', "%{$terme}%")
              ->orWhere('description', 'like', "%{$terme}%")
              ->orWhere('resume', 'like', "%{$terme}%");
        });
    }
}
