<?php
namespace App\Models\Intranet;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
class Groupe extends Model {
    use SoftDeletes;
    protected $table = 'intranet_groupes';
    protected $fillable = ['nom','description','couleur','icone','created_by','avatar','couverture','nature','date_debut','date_fin'];
    protected $casts = ['description' => \App\Casts\HtmlNettoye::class, 'date_debut' => 'date', 'date_fin' => 'date'];
    /** Équipes de travail ; les équipes formelles sont les entités de l'organigramme (App\Models\Organisation). */
    public const NATURES = ['perenne' => 'Pérenne', 'ponctuelle' => 'Ponctuelle'];
    public const ROLES = ['membre' => 'Membre', 'animateur' => 'Animateur'];
    protected static function booted(): void
    {
        // Équipe renommée : son dossier GED suit (s'il porte encore l'ancien nom)
        static::updated(function (Groupe $g) {
            if ($g->wasChanged('nom')) Ressource::where('groupe_id', $g->id)->where('titre', $g->getOriginal('nom'))->update(['titre' => $g->nom]);
        });
    }
    /** Dossier GED de l'équipe (Intranet › Ressources). */
    public function dossier() { return $this->hasOne(Ressource::class, 'groupe_id'); }
    public function membres() { return $this->belongsToMany(User::class,'intranet_groupe_user')->withPivot('role')->withTimestamps(); }
    public function auteur() { return $this->belongsTo(User::class,'created_by'); }

    public function avatarUrl(): ?string { return $this->avatar ? asset('storage/'.$this->avatar) : null; }
    public function couvertureUrl(): ?string { return $this->couverture ? asset('storage/'.$this->couverture) : null; }
    public function getCouleurAffichageAttribute(): string { return $this->couleur ?: '#7C3AED'; }

    /** Équipe ponctuelle dont la période est passée. */
    public function getEstTermineeAttribute(): bool
    {
        return $this->nature === 'ponctuelle' && $this->date_fin && $this->date_fin->lt(today());
    }

    /** « Pérenne », « Ponctuelle · jusqu'au 30/11/2026 », « Ponctuelle · terminée le … » */
    public function getNatureLibelleAttribute(): string
    {
        if ($this->nature !== 'ponctuelle') return 'Pérenne';
        if (!$this->date_fin) return 'Ponctuelle'.($this->date_debut ? ' · depuis le '.$this->date_debut->format('d/m/Y') : '');
        return 'Ponctuelle · '.($this->est_terminee ? 'terminée le ' : 'jusqu\'au ').$this->date_fin->format('d/m/Y');
    }

    /** Initiales affichées quand l'équipe n'a pas d'image de profil. */
    public function getInitialesAttribute(): string
    {
        $mots = preg_split('/[\s\-—]+/u', trim((string) $this->nom), -1, PREG_SPLIT_NO_EMPTY);
        return mb_strtoupper(mb_substr($mots[0] ?? '?', 0, 1).(isset($mots[1]) ? mb_substr($mots[1], 0, 1) : ''));
    }
}
