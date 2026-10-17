<?php

namespace App\Models\Assistant;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;

/** Connexion personnelle d'un utilisateur à une IA (clé API chiffrée). */
class Connexion extends Model
{
    protected $table = 'assistant_connexions';
    protected $fillable = ['user_id', 'fournisseur', 'cle', 'cle_fin', 'modele', 'actif', 'auto', 'verifie_le'];
    protected $hidden = ['cle'];
    protected $casts = ['cle' => 'encrypted', 'actif' => 'boolean', 'auto' => 'boolean', 'verifie_le' => 'datetime'];

    public function user() { return $this->belongsTo(User::class); }
}
