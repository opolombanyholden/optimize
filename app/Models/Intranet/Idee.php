<?php

namespace App\Models\Intranet;

use App\Models\User;
use App\Traits\Intranet\HasCommentaires;
use App\Traits\Intranet\HasLikes;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Boîte à idées : proposition d'amélioration, soutiens (likes) et commentaires des collègues,
 * étude puis décision d'un responsable désigné (validate:idee). Une idée validée rapporte des points au challenge.
 */
class Idee extends Model
{
    use HasCommentaires, HasLikes, SoftDeletes;

    public const STATUTS = [
        'proposee' => ['Proposée', '#64748B', 'fa-lightbulb'],
        'en_etude' => ['À l\'étude', '#0891B2', 'fa-magnifying-glass'],
        'validee'  => ['Validée', '#059669', 'fa-circle-check'],
        'realisee' => ['Réalisée', '#7C3AED', 'fa-rocket'],
        'rejetee'  => ['Non retenue', '#DC2626', 'fa-circle-xmark'],
    ];
    public const RETENUES = ['validee', 'realisee'];
    public const CATEGORIES = ['outils' => 'Outils et numérique', 'processus' => 'Processus et organisation', 'service' => 'Service aux usagers et investisseurs',
        'communication' => 'Communication', 'cadre' => 'Cadre de travail', 'autre' => 'Autre'];

    protected $table = 'idees';
    protected $fillable = ['titre', 'description', 'categorie', 'statut', 'reponse', 'created_by', 'traite_par', 'traite_le'];
    protected $casts = ['description' => \App\Casts\HtmlNettoye::class, 'traite_le' => 'datetime'];

    public function auteur() { return $this->belongsTo(User::class, 'created_by'); }
    public function traitePar() { return $this->belongsTo(User::class, 'traite_par'); }

    public function getStatutInfoAttribute(): array
    {
        return self::STATUTS[$this->statut] ?? self::STATUTS['proposee'];
    }
}
