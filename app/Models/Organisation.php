<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Organisation extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'label', 'introduction', 'description',
        'typesorganisation_id', 'chefs', 'peres',
        'statut', 'extra_attributes',
        'code', 'email', 'telephone', 'localisation', 'ordre',
        'batiment', 'etage', 'porte', 'tel_interne',
        'latitude', 'longitude', 'croquis', 'croquis_nom',
    ];

    protected function casts(): array
    {
        return [
            'extra_attributes' => 'array',
            'latitude' => 'float',
            'longitude' => 'float',
        ];
    }

    protected static function booted(): void
    {
        // Toute entité formelle a son dossier dans Intranet › Ressources
        static::created(fn(Organisation $o) => \App\Services\DossiersGed::creerPourEntite($o));
        static::updated(fn(Organisation $o) => \App\Services\DossiersGed::suivreEntite($o));
    }

    /** Dossier GED de l'entité (Intranet › Ressources). */
    public function dossier()
    {
        return $this->hasOne(\App\Models\Intranet\Ressource::class, 'organisation_id');
    }

    public function type()
    {
        return $this->belongsTo(TypeOrganisation::class, 'typesorganisation_id');
    }

    public function chef()
    {
        return $this->belongsTo(User::class, 'chefs');
    }

    public function parent()
    {
        return $this->belongsTo(Organisation::class, 'peres');
    }

    public function enfants()
    {
        return $this->hasMany(Organisation::class, 'peres');
    }

    /** Collaborateurs rattachés à l'entité (annuaire). */
    public function membres()
    {
        return $this->belongsToMany(User::class, 'organisation_user', 'organisation_id', 'user_id')
                    ->withPivot(['poste', 'est_principal', 'date_arrivee', 'date_depart'])
                    ->withTimestamps();
    }

    public function membresActifs()
    {
        return $this->membres()->wherePivotNull('date_depart');
    }

    /** « Bâtiment B · 2e étage · porte 214 » (adresse interne), ou null. */
    public function getAdresseInterneAttribute(): ?string
    {
        $etage = trim((string) $this->etage);
        if ($etage !== '' && ctype_digit($etage)) $etage = $etage === '0' ? 'rez-de-chaussée' : ($etage === '1' ? '1er étage' : $etage.'e étage');
        elseif ($etage !== '' && !preg_match('/[ée]tage|rdc|rez/i', $etage)) $etage = 'étage '.$etage;
        $parts = array_filter([$this->batiment ? (preg_match('/^b[aâ]t/i', $this->batiment) ? $this->batiment : 'Bâtiment '.$this->batiment) : null, $etage ?: null, $this->porte ? 'porte '.$this->porte : null]);
        return $parts ? implode(' · ', $parts) : null;
    }

    public function aPosition(): bool
    {
        return $this->latitude !== null && $this->longitude !== null;
    }

    public function croquisUrl(): ?string
    {
        return $this->croquis ? asset('storage/'.$this->croquis) : null;
    }

    public function croquisEstImage(): bool
    {
        return (bool) preg_match('/\.(jpe?g|png|webp|gif)$/i', (string) $this->croquis);
    }

    /**
     * Recherche sans tenir compte des majuscules ni des accents (« général » trouve « DIRECTION GENERALE ») :
     * chaque mot doit figurer dans le nom, le code ou l'introduction.
     */
    public static function rechercher($query, string $texte)
    {
        $col = fn(string $c) => "translate(lower(coalesce(organisations.{$c}, '')), 'àâäáãåéèêëíìîïóòôöõúùûüçñ', 'aaaaaaeeeeiiiiooooouuuucn')";
        foreach (array_unique(preg_split('/\s+/', \Illuminate\Support\Str::lower(\Illuminate\Support\Str::ascii(trim($texte))), -1, PREG_SPLIT_NO_EMPTY)) as $mot) {
            $like = '%'.str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $mot).'%';
            $query->where(fn($w) => $w->whereRaw($col('label').' like ?', [$like])
                ->orWhereRaw($col('code').' like ?', [$like])->orWhereRaw($col('introduction').' like ?', [$like]));
        }
        return $query;
    }

    /** Tri d'affichage : d'abord l'ordre défini, puis les entités sans ordre par ordre alphabétique. */
    public function scopeOrdonne($query)
    {
        return $query->orderByRaw('organisations.ordre IS NULL')->orderBy('organisations.ordre')->orderBy('organisations.label');
    }

    public function scopeActif($query)
    {
        return $query->where('organisations.statut', 1);
    }

    /** Nom affiché (les anciens « services » de l'annuaire utilisaient « nom »). */
    public function getNomAttribute(): string
    {
        return (string) $this->label;
    }

    /** Nature de l'entité (Direction, Service, Cellule…), d'après son type. */
    public function getTypeEntiteLibelleAttribute(): string
    {
        $l = $this->type?->label;
        return $l ? \Illuminate\Support\Str::ucfirst(mb_strtolower($l)) : 'Entité';
    }

    /** L'entité et toutes ses sous-entités actives (identifiants). */
    public static function idsAvecSousEntites(int $id): array
    {
        static $enfants = null;
        $enfants ??= self::actif()->whereNotNull('peres')->get(['id', 'peres'])->groupBy('peres')->map->pluck('id');
        $ids = [$id];
        for ($i = 0; $i < count($ids) && $i < 500; $i++) {
            foreach ($enfants[$ids[$i]] ?? [] as $e) if (!in_array($e, $ids, true)) $ids[] = $e;
        }
        return $ids;
    }
}
