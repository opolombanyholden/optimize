<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class ModeReglement extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'ordre', 'statut',
        'dateeffet', 'code', 'libelle', 'description',
        'statut', 'attribut1', 'attribut2', 'attribut3',
        'isvalide', 'id_user', 'effacer',
        // Finance V2
        'label', 'extra',
    ];

    protected function casts(): array
    {
        return [
            'dateeffet' => 'datetime',
        ];
    }

    public function scopeActif($query)
    {
        return $query->where('statut', 1);
    }

    /** Valeurs actives + la valeur déjà enregistrée sur la fiche en cours d'édition (même désactivée). */
    public function scopeActifOu($query, $idCourant = null)
    {
        $t = $this->getTable();
        return $query->where(fn($q) => $q->where($t.'.statut', 1)->when($idCourant, fn($w) => $w->orWhere($t.'.'.$this->getKeyName(), $idCourant)));
    }
}
