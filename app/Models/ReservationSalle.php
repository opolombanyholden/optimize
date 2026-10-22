<?php

namespace App\Models;

use App\Models\Intranet\Evenement;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Demande d'occupation d'une salle. Statuts : en attente (bloque provisoirement le créneau),
 * validée, refusée, annulée. Seules « en attente » et « validée » occupent la salle.
 */
class ReservationSalle extends Model
{
    protected $table = 'mg_reservations_salles';

    protected $fillable = ['salle_id', 'evenement_id', 'objet', 'debut', 'fin', 'nb_participants', 'besoins', 'demandeur_id', 'statut', 'traite_par', 'traite_le', 'motif'];

    protected $casts = ['debut' => 'datetime', 'fin' => 'datetime', 'traite_le' => 'datetime', 'nb_participants' => 'integer'];

    public const STATUTS = [
        'en_attente' => ['En attente', '#D97706', 'fa-hourglass-half'],
        'validee'    => ['Validée', '#059669', 'fa-circle-check'],
        'refusee'    => ['Refusée', '#DC2626', 'fa-circle-xmark'],
        'annulee'    => ['Annulée', '#64748B', 'fa-ban'],
    ];
    public const OCCUPANTS = ['en_attente', 'validee'];

    public function salle()     { return $this->belongsTo(Salle::class, 'salle_id')->withTrashed(); }
    public function evenement() { return $this->belongsTo(Evenement::class, 'evenement_id'); }
    public function demandeur() { return $this->belongsTo(User::class, 'demandeur_id'); }
    public function traitePar() { return $this->belongsTo(User::class, 'traite_par'); }

    /** Demandes qui occupent la salle (en attente ou validées) et chevauchent [$debut, $fin[. */
    public function scopeChevauchant(Builder $q, $debut, $fin): Builder
    {
        return $q->whereIn('statut', self::OCCUPANTS)->where('debut', '<', $fin)->where('fin', '>', $debut);
    }

    public function getStatutLibelleAttribute(): string { return self::STATUTS[$this->statut][0] ?? $this->statut; }
    public function getStatutCouleurAttribute(): string { return self::STATUTS[$this->statut][1] ?? '#64748B'; }
    public function getStatutIconeAttribute(): string   { return self::STATUTS[$this->statut][2] ?? 'fa-circle'; }

    public function getCreneauAttribute(): string
    {
        return $this->debut->isSameDay($this->fin)
            ? $this->debut->translatedFormat('l j F Y').', '.$this->debut->format('H\hi').' – '.$this->fin->format('H\hi')
            : 'du '.$this->debut->translatedFormat('j F Y H\hi').' au '.$this->fin->translatedFormat('j F Y H\hi');
    }
}
