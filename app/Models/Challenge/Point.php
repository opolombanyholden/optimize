<?php

namespace App\Models\Challenge;

use Illuminate\Database\Eloquent\Model;

/** Journal des points : une ligne par action comptée (les plafonds s'appliquent au calcul du score). */
class Point extends Model
{
    protected $table = 'challenge_points';
    protected $fillable = ['challenge_id', 'user_id', 'parcours', 'action', 'points', 'jour', 'semaine', 'source_type', 'source_id', 'libelle', 'motif', 'cree_par'];
    protected $casts = ['jour' => 'date', 'semaine' => 'date'];

    public function user() { return $this->belongsTo(\App\Models\User::class); }
    public function auteurCorrection() { return $this->belongsTo(\App\Models\User::class, 'cree_par'); }
}
