<?php

namespace App\Models\Intranet;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class WikiCategorie extends Model
{
    use SoftDeletes;

    protected $table = 'intranet_wiki_categories';
    protected $fillable = ['nom', 'slug', 'description', 'icone', 'couleur', 'parent_id', 'ordre', 'statut'];
    protected $casts = ['description' => \App\Casts\HtmlNettoye::class];   // texte riche nettoyé (affiché sans échappement)

    public function parent()   { return $this->belongsTo(WikiCategorie::class, 'parent_id'); }
    public function enfants()  { return $this->hasMany(WikiCategorie::class, 'parent_id')->orderBy('ordre'); }
    public function articles() { return $this->hasMany(WikiArticle::class, 'categorie_id')->orderBy('ordre'); }

    public function getCheminCompletAttribute(): array
    {
        $path = [];
        $current = $this;
        while ($current) { array_unshift($path, $current); $current = $current->parent; }
        return $path;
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
