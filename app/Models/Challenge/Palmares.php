<?php

namespace App\Models\Challenge;

use Illuminate\Database\Eloquent\Model;

/** Palmarès mensuel : provisoire (contestable quelques jours ouvrés), puis définitif après la commission. */
class Palmares extends Model
{
    protected $table = 'challenge_palmares';
    protected $fillable = ['challenge_id', 'periode', 'statut', 'lignes', 'tirage', 'publie_le', 'contestation_jusqu_au', 'valide_le', 'valide_par'];
    protected $casts = ['lignes' => 'array', 'tirage' => 'array', 'publie_le' => 'datetime', 'contestation_jusqu_au' => 'datetime', 'valide_le' => 'datetime'];

    public function contestable(): bool
    {
        return $this->statut === 'provisoire' && $this->contestation_jusqu_au && now()->lte($this->contestation_jusqu_au);
    }

    public function challenge() { return $this->belongsTo(Challenge::class); }
    public function contestations() { return $this->hasMany(Contestation::class, 'palmares_id'); }
    public function validePar() { return $this->belongsTo(\App\Models\User::class, 'valide_par'); }
}
