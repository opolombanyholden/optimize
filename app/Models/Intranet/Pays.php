<?php

namespace App\Models\Intranet;

use Illuminate\Database\Eloquent\Model;

class Pays extends Model
{
    protected $table = 'intranet_pays';

    protected $fillable = [
        'code_iso2', 'code_iso3', 'nom', 'nom_en',
        'indicatif_telephone', 'drapeau_emoji', 'continent', 'ordre', 'statut',
    ];

    public function getNomCompletAttribute(): string
    {
        return trim(($this->drapeau_emoji ?? '') . ' ' . $this->nom);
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
