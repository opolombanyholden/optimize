<?php

namespace App\Models\Challenge;

use Illuminate\Database\Eloquent\Model;

/** Choix de l'agent : volet ambassadeur (réseaux sociaux), toujours volontaire. */
class Participation extends Model
{
    protected $table = 'challenge_participations';
    protected $fillable = ['challenge_id', 'user_id', 'ambassadeur', 'ambassadeur_le'];
    protected $casts = ['ambassadeur' => 'boolean', 'ambassadeur_le' => 'datetime'];

    public function user() { return $this->belongsTo(\App\Models\User::class); }
}
