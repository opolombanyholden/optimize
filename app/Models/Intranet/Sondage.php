<?php

namespace App\Models\Intranet;

use App\Models\User;
use App\Traits\Intranet\HasPublication;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Sondage (avis) ou quiz (questions à bonne réponse, score affiché). Public visé : publication
 * (public, privé ciblé). Une réponse par personne ; répondre rapporte des points au challenge.
 */
class Sondage extends Model
{
    use HasPublication, SoftDeletes, \App\Traits\Intranet\HasCommentaires;

    public const TYPES = ['sondage' => ['Sondage', 'fa-square-poll-vertical', '#0891B2'], 'quiz' => ['Quiz', 'fa-circle-question', '#7C3AED']];
    public const RESULTATS = [
        'apres_reponse' => 'Visibles par chacun après avoir répondu',
        'apres_cloture' => 'Visibles par tous après la clôture',
        'organisateur'  => "Visibles par l'organisateur seulement",
    ];

    protected $fillable = ['titre', 'description', 'type', 'anonyme', 'resultats', 'ouvert_du', 'ouvert_au', 'created_by'];
    protected $casts = ['description' => \App\Casts\HtmlNettoye::class, 'anonyme' => 'boolean', 'ouvert_du' => 'datetime', 'ouvert_au' => 'datetime'];

    public function questions() { return $this->hasMany(SondageQuestion::class)->orderBy('ordre'); }
    public function reponses() { return $this->hasMany(SondageReponse::class); }
    public function auteur() { return $this->belongsTo(User::class, 'created_by'); }

    public function estOuvert(): bool
    {
        return (!$this->ouvert_du || now()->gte($this->ouvert_du)) && (!$this->ouvert_au || now()->lte($this->ouvert_au));
    }

    public function estClos(): bool
    {
        return $this->ouvert_au && now()->gt($this->ouvert_au);
    }

    public function reponseDe(?User $u): ?SondageReponse
    {
        return $u ? $this->reponses->firstWhere('user_id', $u->id) ?? $this->reponses()->where('user_id', $u->id)->first() : null;
    }

    public function gere(?User $u): bool
    {
        return $u && ((int) $this->created_by === $u->id || $u->can('update:sondage'));
    }

    /** Résultats visibles par $u ? */
    public function resultatsVisibles(?User $u): bool
    {
        if ($this->gere($u)) return true;
        return match ($this->resultats) {
            'apres_reponse' => (bool) $this->reponseDe($u),
            'apres_cloture' => $this->estClos(),
            default => false,
        };
    }

    public function getEtatAttribute(): array
    {
        if ($this->ouvert_du && now()->lt($this->ouvert_du)) return ['À venir', '#64748B'];
        return $this->estClos() ? ['Clos', '#94A3B8'] : ['Ouvert', '#059669'];
    }
}
