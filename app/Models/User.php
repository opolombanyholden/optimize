<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable
{
    use HasFactory, Notifiable, HasRoles, SoftDeletes;

    protected $fillable = [
        'name',
        'prenoms',
        'email',
        'email_secondaire',
        'password',
        'contact',
        'email_interne',
        'apiclient',
        'matricule',
        'statut',
        'profile_photo_path',
        'photo_statut',
        'photo_motif',
        'photo_controle_par',
        'photo_controle_le',
        'current_team_id',
        'extra_attributes',
        'poste',
        'date_naissance',
        'date_embauche',
        'bureau',
        'bio',
        'linkedin',
        'must_change_password',
        'password_changed_at',
        'password_reset_at',
        'password_reset_by',
    ];

    protected $hidden = [
        'password',
        'remember_token',
        'two_factor_secret',
        'two_factor_recovery_codes',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at'    => 'datetime',
            'password'             => 'hashed',
            'extra_attributes'     => 'array',
            'date_naissance'       => 'date',
            'date_embauche'        => 'date',
            'must_change_password' => 'boolean',
            'password_changed_at'  => 'datetime',
            'last_seen_at'         => 'datetime',
            'password_reset_at'    => 'datetime',
        ];
    }

    // Relations

    public function employee()
    {
        return $this->hasOne(Employee::class, 'user_id');
    }

    public function exercices()
    {
        return $this->hasMany(Exercice::class, 'id_user');
    }

    public function organisations()
    {
        return $this->hasMany(Organisation::class, 'chefs');
    }

    public function logs()
    {
        return $this->hasMany(Log::class, 'id_user');
    }

    // ── Intranet ─────────────────────────────────────────────
    public function groupesIntranet()
    {
        return $this->belongsToMany(
            \App\Models\Intranet\Groupe::class,
            'intranet_groupe_user'
        )->withPivot('role')->withTimestamps();
    }

    public function likesIntranet()
    {
        return $this->hasMany(\App\Models\Intranet\Like::class, 'user_id');
    }

    public function commentairesIntranet()
    {
        return $this->hasMany(\App\Models\Intranet\Commentaire::class, 'user_id');
    }

    /**
     * URL de la photo de profil, sauf si elle a été refusée par les RH.
     * $pourSoi : la personne voit aussi sa photo en attente de validation.
     */
    public function photoUrl(bool $pourSoi = false): ?string
    {
        $p = $this->profile_photo_path;
        if (!$p || $this->photo_statut === 'refusee') return null;
        if ($this->photo_statut === 'en_attente' && !$pourSoi && auth()->id() !== $this->id) return null;
        return preg_match('#^https?://#', $p) ? $p : asset('storage/'.$p);
    }

    /** Cache de idsEntitesVisibles() : propriété PHP déclarée (sinon Eloquent la prendrait pour une colonne à enregistrer). */
    private ?array $idsEntitesVisiblesCache = null;

    /**
     * Entités dont l'utilisateur fait partie, avec toutes leurs entités parentes : une publication ciblant
     * une direction est visible des membres de ses services. Calculé une fois par requête.
     * @return int[]
     */
    public function idsEntitesVisibles(): array
    {
        if (isset($this->idsEntitesVisiblesCache)) return $this->idsEntitesVisiblesCache;
        static $parents = null;
        $parents ??= \App\Models\Organisation::whereNotNull('peres')->pluck('peres', 'id')->all();
        $ids = \Illuminate\Support\Facades\DB::table('organisation_user')->where('user_id', $this->id)->whereNull('date_depart')->pluck('organisation_id')->all();
        for ($i = 0; $i < count($ids) && $i < 500; $i++) {
            $p = $parents[$ids[$i]] ?? null;
            if ($p && !in_array($p, $ids)) $ids[] = (int) $p;
        }
        return $this->idsEntitesVisiblesCache = array_values(array_unique(array_map('intval', $ids)));
    }

    /** Entités de l'organisation (Système → Organisations) auxquelles l'utilisateur est rattaché. */
    public function entites()
    {
        return $this->belongsToMany(\App\Models\Organisation::class, 'organisation_user', 'user_id', 'organisation_id')
            ->withPivot(['poste', 'est_principal', 'date_arrivee', 'date_depart'])
            ->withTimestamps();
    }

    /** @deprecated ancien nom (services de l'annuaire, désormais fusionnés dans les organisations) */
    public function services()
    {
        return $this->entites();
    }

    public function entitePrincipale()
    {
        return $this->entites()->wherePivot('est_principal', true)->first();
    }

    public function servicePrincipal()
    {
        return $this->entitePrincipale();
    }

    // Scopes

    public function scopeActif($query)
    {
        return $query->where('statut', 1);
    }

    // Accessors

    public function getFullNameAttribute(): string
    {
        return "{$this->name} {$this->prenoms}";
    }

    // ── Messagerie ───────────────────────────────────────

    /** En ligne = activité dans les 2 dernières minutes (cf. middleware TouchLastSeen). */
    public function estEnLigne(): bool
    {
        return $this->last_seen_at !== null && $this->last_seen_at->gt(now()->subMinutes(2));
    }

    public function comptesMail()
    {
        return $this->hasMany(\App\Models\Intranet\MailCompte::class, 'user_id')->orderByDesc('is_default')->orderBy('email');
    }

    public function signaturesMail()
    {
        return $this->hasMany(\App\Models\Intranet\MailSignature::class, 'user_id')->orderByDesc('par_defaut')->orderBy('nom');
    }
}
