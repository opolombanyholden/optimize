<?php
namespace App\Models\Intranet;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
class ProjetLecon extends Model {
    use SoftDeletes;

    protected $table = 'intranet_projet_lecons';
    protected $fillable = ['projet_id','titre','type','categorie','description','impact','recommandation','statut','created_by'];
    protected $casts = ['description' => \App\Casts\HtmlNettoye::class];   // texte riche nettoyé (affiché sans échappement)
    public function projet() { return $this->belongsTo(Projet::class,'projet_id'); }
    public function auteur() { return $this->belongsTo(User::class,'created_by'); }
}
