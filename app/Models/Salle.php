<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/** Salle de réunion, gérée par les Moyens généraux. */
class Salle extends Model
{
    use SoftDeletes;

    protected $table = 'mg_salles';

    protected $fillable = ['nom', 'capacite', 'batiment', 'etage', 'localisation', 'equipements', 'description', 'couleur', 'actif', 'created_by'];

    protected $casts = ['equipements' => 'array', 'actif' => 'boolean', 'capacite' => 'integer'];

    /** Équipements proposés : clé => [libellé, icône]. */
    public const EQUIPEMENTS = [
        'videoprojecteur' => ['Vidéoprojecteur', 'fa-video'],
        'ecran'           => ['Écran / télévision', 'fa-tv'],
        'visio'           => ['Visioconférence', 'fa-people-arrows'],
        'tableau'         => ['Tableau blanc', 'fa-chalkboard'],
        'sono'            => ['Sonorisation', 'fa-microphone'],
        'climatisation'   => ['Climatisation', 'fa-snowflake'],
        'wifi'            => ['Wi-Fi', 'fa-wifi'],
        'paperboard'      => ['Paperboard', 'fa-note-sticky'],
    ];

    public function reservations()
    {
        return $this->hasMany(ReservationSalle::class, 'salle_id');
    }

    public function scopeActives($q)
    {
        return $q->where('actif', true)->orderBy('nom');
    }

    /** « Bâtiment A · 2e étage · Aile nord » */
    public function getEmplacementAttribute(): string
    {
        return collect([$this->batiment, $this->etage ? (is_numeric($this->etage) ? $this->etage.'e étage' : $this->etage) : null, $this->localisation])->filter()->implode(' · ');
    }
}
