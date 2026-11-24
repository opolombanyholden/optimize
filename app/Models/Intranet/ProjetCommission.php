<?php

namespace App\Models\Intranet;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Commission : groupe de travail créé pour un projet (un responsable, un adjoint, des membres).
 * Ses personnes font partie du projet (AccesProjet, règle `commission` de config/proprietes.php).
 */
class ProjetCommission extends Model
{
    use SoftDeletes;

    protected $table = 'intranet_projet_commissions';
    protected $fillable = ['projet_id', 'nom', 'mission', 'created_by'];

    public function projet()    { return $this->belongsTo(Projet::class, 'projet_id'); }
    public function auteur()    { return $this->belongsTo(User::class, 'created_by'); }
    public function personnes() { return $this->belongsToMany(User::class, 'intranet_projet_commission_user', 'commission_id', 'user_id')->withPivot('role'); }
    public function phases()    { return $this->hasMany(ProjetPhase::class, 'commission_id')->orderBy('ordre'); }
    public function jalons()    { return $this->hasMany(Jalon::class, 'commission_id')->orderBy('date_prevue'); }
    public function taches()    { return $this->hasMany(Tache::class, 'commission_id')->orderBy('ordre'); }

    public function getResponsableAttribute(): ?User { return $this->personnes->firstWhere('pivot.role', 'responsable'); }
    public function getAdjointAttribute(): ?User     { return $this->personnes->firstWhere('pivot.role', 'adjoint'); }
    public function getMembresAttribute(): Collection { return $this->personnes->where('pivot.role', 'membre')->sortBy('prenoms')->values(); }

    public function estDirigeePar(?User $u): bool
    {
        return $u && $this->personnes()->whereKey($u->id)->wherePivotIn('role', ['responsable', 'adjoint'])->exists();
    }

    /** Sous-requête : commissions (hors corbeille) dont la personne fait partie. */
    public static function idsDe(int $userId)
    {
        return DB::table('intranet_projet_commissions')->select('intranet_projet_commissions.id')
            ->join('intranet_projet_commission_user as cu', 'cu.commission_id', '=', 'intranet_projet_commissions.id')
            ->whereNull('intranet_projet_commissions.deleted_at')->where('cu.user_id', $userId);
    }
}
