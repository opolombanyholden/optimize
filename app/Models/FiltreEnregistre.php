<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Filtre de liste enregistré par une personne, pour elle seule (App\Support\FiltresListe). */
class FiltreEnregistre extends Model
{
    protected $table = 'filtres_enregistres';
    protected $fillable = ['user_id', 'liste', 'nom', 'parametres'];
    protected $casts = ['parametres' => 'array'];
}
