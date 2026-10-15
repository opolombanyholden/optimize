<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Entite extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'ordre', 'statut',
        'libelle', 'code', 'id_localite',
        'attribut1', 'attribut2', 'attribut3', 'effacer',
        // Finance V2
        'label', 'description', 'extra',
    ];

    public function localite()
    {
        return $this->belongsTo(Localite::class, 'id_localite');
    }

    public function grandLivres()
    {
        return $this->hasMany(GrandLivre::class, 'id_entite');
    }

    public function immobilisations()
    {
        return $this->hasMany(Immobilisation::class, 'entite_id');
    }

    /** Valeurs actives (proposées dans les formulaires). */
    public function scopeActif($query) { return $query->where($this->getTable().'.statut', 1); }

    /** Valeurs actives + la valeur déjà enregistrée sur la fiche en cours d'édition (même désactivée). */
    public function scopeActifOu($query, $idCourant = null)
    {
        $t = $this->getTable();
        return $query->where(fn($q) => $q->where($t.'.statut', 1)->when($idCourant, fn($w) => $w->orWhere($t.'.'.$this->getKeyName(), $idCourant)));
    }
}
