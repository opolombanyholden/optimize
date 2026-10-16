<?php

namespace App\Models\Assistant;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;

/** Expression comprise par le moteur local (apprise de Claude, ajoutée par un admin ou fournie par défaut). */
class Expression extends Model
{
    protected $table = 'assistant_expressions';
    protected $fillable = ['expression', 'exemple', 'outil', 'parametres', 'reponse', 'source', 'statut', 'occurrences', 'avis_negatifs', 'valide_par'];

    protected function casts(): array
    {
        return ['parametres' => 'array'];
    }

    public function validateur() { return $this->belongsTo(User::class, 'valide_par'); }
}
