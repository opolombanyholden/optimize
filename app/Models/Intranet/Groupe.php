<?php
namespace App\Models\Intranet;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
class Groupe extends Model {
    use SoftDeletes;
    protected $table = 'intranet_groupes';
    protected $fillable = ['nom','description','couleur','icone','created_by','avatar','couverture'];
    public const ROLES = ['membre' => 'Membre', 'animateur' => 'Animateur'];
    public function membres() { return $this->belongsToMany(User::class,'intranet_groupe_user')->withPivot('role')->withTimestamps(); }
    public function auteur() { return $this->belongsTo(User::class,'created_by'); }

    public function avatarUrl(): ?string { return $this->avatar ? asset('storage/'.$this->avatar) : null; }
    public function couvertureUrl(): ?string { return $this->couverture ? asset('storage/'.$this->couverture) : null; }
    public function getCouleurAffichageAttribute(): string { return $this->couleur ?: '#7C3AED'; }

    /** Initiales affichées quand l'équipe n'a pas d'image de profil. */
    public function getInitialesAttribute(): string
    {
        $mots = preg_split('/[\s\-—]+/u', trim((string) $this->nom), -1, PREG_SPLIT_NO_EMPTY);
        return mb_strtoupper(mb_substr($mots[0] ?? '?', 0, 1).(isset($mots[1]) ? mb_substr($mots[1], 0, 1) : ''));
    }
}
