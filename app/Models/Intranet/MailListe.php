<?php

namespace App\Models\Intranet;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/** Liste de diffusion du Mail pro (voir App\Services\Mail\Diffusion). */
class MailListe extends Model
{
    use SoftDeletes;

    protected $table = 'mail_listes';

    protected $fillable = ['nom', 'description', 'proprietaire_id', 'visibilite'];

    public const VISIBILITES = [
        'privee'   => 'Privée — moi seul',
        'partagee' => 'Partagée — personnes, entités ou équipes choisies',
        'publique' => 'Publique — tous les collaborateurs',
    ];

    public function proprietaire() { return $this->belongsTo(User::class, 'proprietaire_id'); }
    public function membres()      { return $this->hasMany(MailListeMembre::class, 'liste_id')->orderBy('nom')->orderBy('email'); }
    public function acces()        { return $this->hasMany(MailListeAcces::class, 'liste_id'); }

    /** Listes utilisables par l'utilisateur : les siennes, les publiques, celles partagées avec lui. */
    public function scopeAccessibles(Builder $q, User $user): Builder
    {
        $entites = $user->services()->pluck('intranet_services.id');
        $equipes = $user->groupesIntranet()->pluck('intranet_groupes.id');
        return $q->where(function ($w) use ($user, $entites, $equipes) {
            $w->where('proprietaire_id', $user->id)
              ->orWhere('visibilite', 'publique')
              ->orWhere(fn($p) => $p->where('visibilite', 'partagee')->whereHas('acces', fn($a) => $a
                  ->where(fn($x) => $x->where('type', 'user')->where('cible_id', $user->id))
                  ->orWhere(fn($x) => $x->where('type', 'entite')->whereIn('cible_id', $entites))
                  ->orWhere(fn($x) => $x->where('type', 'equipe')->whereIn('cible_id', $equipes))));
        });
    }

    public function estModifiablePar(User $user): bool
    {
        return $this->proprietaire_id === $user->id || $user->hasAnyRole(['super-admin', 'admin']);
    }
}
