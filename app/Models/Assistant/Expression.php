<?php

namespace App\Models\Assistant;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;

/** Expression comprise par le moteur local (apprise de Claude, ajoutée par un admin ou fournie par défaut). */
class Expression extends Model
{
    protected $table = 'assistant_expressions';
    protected $fillable = ['expression', 'declinaisons', 'exemple', 'outil', 'parametres', 'reponse', 'source', 'statut', 'occurrences', 'avis_negatifs', 'valide_par'];

    protected function casts(): array
    {
        return ['parametres' => 'array', 'declinaisons' => 'array'];
    }

    public function validateur() { return $this->belongsTo(User::class, 'valide_par'); }

    /** Toutes les formulations comprises : la question principale puis ses déclinaisons. */
    public function formes(): array
    {
        return array_values(array_unique([$this->expression, ...($this->declinaisons ?? [])]));
    }
}
