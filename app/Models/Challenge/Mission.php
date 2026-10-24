<?php

namespace App\Models\Challenge;

use Illuminate\Database\Eloquent\Model;

/** Mission de la semaine (interne ou ambassadeur) publiée par l'équipe d'animation. */
class Mission extends Model
{
    protected $table = 'challenge_missions';
    protected $fillable = ['challenge_id', 'titre', 'description', 'parcours', 'action', 'lien', 'debut', 'fin', 'publiee_le', 'created_by'];
    protected $casts = ['debut' => 'date', 'fin' => 'date', 'publiee_le' => 'datetime'];

    public function scopeEnCours($q, $jour = null)
    {
        $j = ($jour ?? today())->toDateString();
        return $q->whereNotNull('publiee_le')->whereDate('debut', '<=', $j)->whereDate('fin', '>=', $j);
    }

    public function challenge() { return $this->belongsTo(Challenge::class); }
}
