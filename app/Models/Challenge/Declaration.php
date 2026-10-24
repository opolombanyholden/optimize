<?php

namespace App\Models\Challenge;

use Illuminate\Database\Eloquent\Model;

/** Action ambassadeur déclarée par l'agent (lien ou preuve), vérifiée par la commission avant d'attribuer les points. */
class Declaration extends Model
{
    public const RESEAUX = ['facebook' => 'Facebook', 'linkedin' => 'LinkedIn', 'x' => 'X (Twitter)', 'instagram' => 'Instagram',
        'youtube' => 'YouTube', 'tiktok' => 'TikTok', 'whatsapp' => 'WhatsApp', 'autre' => 'Autre'];
    public const STATUTS = ['en_attente' => ['En attente', '#D97706'], 'validee' => ['Validée', '#059669'], 'refusee' => ['Refusée', '#DC2626']];

    protected $table = 'challenge_declarations';
    protected $fillable = ['challenge_id', 'user_id', 'action', 'mission_id', 'reseau', 'lien', 'texte', 'preuve_path', 'fait_le', 'statut', 'motif', 'traite_par', 'traite_le'];
    protected $casts = ['fait_le' => 'date', 'traite_le' => 'datetime'];

    public function user() { return $this->belongsTo(\App\Models\User::class); }
    public function mission() { return $this->belongsTo(Mission::class); }
    public function traitePar() { return $this->belongsTo(\App\Models\User::class, 'traite_par'); }
    public function challenge() { return $this->belongsTo(Challenge::class); }
}
