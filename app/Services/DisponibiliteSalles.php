<?php

namespace App\Services;

use App\Models\ReservationSalle;
use App\Models\Salle;
use Carbon\Carbon;
use Illuminate\Support\Collection;

/**
 * Disponibilité des salles sur un créneau : libre, provisoire (une demande attend validation) ou occupée.
 */
class DisponibiliteSalles
{
    /**
     * @return Collection<int, array{salle: Salle, etat: 'libre'|'provisoire'|'occupee', conflits: Collection}>
     */
    public static function pour(Carbon $debut, Carbon $fin, ?int $capacite = null, ?int $exclureReservation = null): Collection
    {
        $salles = Salle::actives()->when($capacite, fn($q) => $q->where(fn($w) => $w->whereNull('capacite')->orWhere('capacite', '>=', $capacite)))->get();
        $conflits = ReservationSalle::with('demandeur:id,name,prenoms')->chevauchant($debut, $fin)
            ->whereIn('salle_id', $salles->pluck('id'))
            ->when($exclureReservation, fn($q) => $q->whereKeyNot($exclureReservation))
            ->orderBy('debut')->get()->groupBy('salle_id');
        return $salles->map(function (Salle $s) use ($conflits) {
            $c = $conflits->get($s->id, collect());
            $etat = $c->isEmpty() ? 'libre' : ($c->contains('statut', 'validee') ? 'occupee' : 'provisoire');
            return ['salle' => $s, 'etat' => $etat, 'conflits' => $c];
        });
    }

    /** La salle est-elle libre sur ce créneau (aucune demande en attente ni validée) ? */
    public static function estLibre(int $salleId, Carbon $debut, Carbon $fin, ?int $exclureReservation = null): bool
    {
        return !ReservationSalle::chevauchant($debut, $fin)->where('salle_id', $salleId)
            ->when($exclureReservation, fn($q) => $q->whereKeyNot($exclureReservation))->exists();
    }

    /** Personnes qui traitent les demandes (droit validate:salle). */
    public static function gestionnaires(): Collection
    {
        try {
            return \App\Models\User::permission('validate:salle')->where('statut', 1)->pluck('id');
        } catch (\Spatie\Permission\Exceptions\PermissionDoesNotExist) {
            return \App\Models\User::role('super-admin')->pluck('id');
        }
    }
}
