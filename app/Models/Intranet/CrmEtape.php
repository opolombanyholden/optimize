<?php

namespace App\Models\Intranet;

use Illuminate\Database\Eloquent\Model;

class CrmEtape extends Model
{
    protected $table = 'intranet_crm_etapes';

    protected $fillable = [
        'nom', 'ordre', 'couleur',
        'probabilite_defaut', 'est_gagnee', 'est_perdue', 'est_finale',
        'code', 'statut',
    ];

    protected $casts = [
        'est_gagnee'         => 'boolean',
        'est_perdue'         => 'boolean',
        'est_finale'         => 'boolean',
        'probabilite_defaut' => 'integer',
        'ordre'              => 'integer',
    ];

    public function opportunites()
    {
        return $this->hasMany(Opportunite::class, 'etape_id')->orderBy('ordre_kanban');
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
