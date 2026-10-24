<?php

namespace App\Models\Challenge;

use Illuminate\Database\Eloquent\Model;

class Contestation extends Model
{
    public const STATUTS = ['ouverte' => ['En cours d\'examen', '#D97706'], 'acceptee' => ['Acceptée', '#059669'], 'rejetee' => ['Rejetée', '#DC2626']];

    protected $table = 'challenge_contestations';
    protected $fillable = ['palmares_id', 'user_id', 'message', 'statut', 'reponse', 'traite_par', 'traite_le'];
    protected $casts = ['traite_le' => 'datetime'];

    public function palmares() { return $this->belongsTo(Palmares::class, 'palmares_id'); }
    public function user() { return $this->belongsTo(\App\Models\User::class); }
}
