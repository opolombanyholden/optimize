<?php
namespace App\Models\Intranet;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
class TypeEvenement extends Model {
    use SoftDeletes;
    protected $table = 'intranet_type_evenements';
    protected $fillable = ['nom','code','couleur','description','ordre','statut'];

    /** Valeurs actives (proposées dans les formulaires). */
    public function scopeActif($query) { return $query->where($this->getTable().'.statut', 1); }

    /** Valeurs actives + la valeur déjà enregistrée sur la fiche en cours d'édition (même désactivée). */
    public function scopeActifOu($query, $idCourant = null)
    {
        $t = $this->getTable();
        return $query->where(fn($q) => $q->where($t.'.statut', 1)->when($idCourant, fn($w) => $w->orWhere($t.'.'.$this->getKeyName(), $idCourant)));
    }
}
