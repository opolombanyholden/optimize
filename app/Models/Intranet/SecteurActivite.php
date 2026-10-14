<?php

namespace App\Models\Intranet;

use Illuminate\Database\Eloquent\Model;

class SecteurActivite extends Model
{
    protected $table = 'intranet_secteurs_activite';

    protected $fillable = ['nom', 'code', 'couleur', 'icone', 'ordre', 'statut'];

    public function organisations()
    {
        return $this->hasMany(ContactOrganisation::class, 'secteur_id');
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
