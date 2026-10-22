<?php

namespace App\Http\Controllers\MG;

use App\Http\Controllers\Controller;
use App\Models\ReservationSalle;
use App\Models\Salle;
use App\Services\DisponibiliteSalles;
use App\Services\Notifier;
use Carbon\Carbon;
use Illuminate\Http\Request;

/** Moyens généraux : traitement des demandes d'occupation des salles (validation / refus) et planning. */
class ReservationSalleController extends Controller
{
    public function index(Request $request)
    {
        $statut = array_key_exists((string) $request->query('statut'), ReservationSalle::STATUTS) ? $request->query('statut') : ($request->has('statut') ? null : 'en_attente');
        $demandes = ReservationSalle::with(['salle', 'demandeur:id,name,prenoms,poste', 'evenement:id,titre', 'traitePar:id,name,prenoms'])
            ->when($statut, fn($q) => $q->where('statut', $statut))
            ->when($statut === 'en_attente', fn($q) => $q->where('fin', '>=', now())->orderBy('debut'), fn($q) => $q->orderByDesc('debut'))
            ->paginate(25)->withQueryString();
        $compteurs = ReservationSalle::where('fin', '>=', now()->subDays(30))->selectRaw('statut, count(*) n')->groupBy('statut')->pluck('n', 'statut');

        // Planning de la semaine : salles × jours
        $lundi = ($request->query('semaine') ? Carbon::parse($request->query('semaine')) : today())->startOfWeek();
        $salles = Salle::actives()->get();
        $semaine = ReservationSalle::with('demandeur:id,name,prenoms')->chevauchant($lundi, $lundi->copy()->addDays(7))->orderBy('debut')->get()
            ->groupBy(fn($r) => $r->salle_id.'|'.$r->debut->toDateString());

        return view('mg.salles.demandes', compact('demandes', 'statut', 'compteurs', 'lundi', 'salles', 'semaine'));
    }

    public function valider(Request $request, ReservationSalle $reservation)
    {
        abort_unless($reservation->statut === 'en_attente', 422, 'Cette demande a déjà été traitée.');
        // Sécurité : aucun autre créneau validé ne doit chevaucher (cas d'une modification concurrente)
        if (ReservationSalle::chevauchant($reservation->debut, $reservation->fin)->where('salle_id', $reservation->salle_id)->where('statut', 'validee')->whereKeyNot($reservation->id)->exists()) {
            return back()->with('error', 'Une autre réservation validée occupe déjà ce créneau.');
        }
        $reservation->update(['statut' => 'validee', 'traite_par' => $request->user()->id, 'traite_le' => now(), 'motif' => $request->input('commentaire') ?: null]);
        $reservation->load('salle', 'evenement');
        // Réunion liée sans lieu : la salle devient son lieu
        if ($reservation->evenement && trim((string) $reservation->evenement->lieu) === '') {
            $reservation->evenement->update(['lieu' => trim($reservation->salle->nom.($reservation->salle->emplacement ? ' — '.$reservation->salle->emplacement : ''))]);
        }
        $this->prevenir($reservation, 'Salle réservée : '.$reservation->salle->nom, 'Votre demande est validée : '.$reservation->creneau.'.'.($reservation->motif ? ' « '.$reservation->motif.' »' : ''));
        return back()->with('success', "Demande validée : « {$reservation->salle->nom} » est réservée.");
    }

    public function refuser(Request $request, ReservationSalle $reservation)
    {
        abort_unless($reservation->statut === 'en_attente', 422, 'Cette demande a déjà été traitée.');
        $d = $request->validate(['motif' => 'required|string|min:3|max:500'], ['motif.required' => 'Indiquez le motif du refus : il est transmis au demandeur.']);
        $reservation->update(['statut' => 'refusee', 'traite_par' => $request->user()->id, 'traite_le' => now(), 'motif' => $d['motif']]);
        $reservation->load('salle');
        $this->prevenir($reservation, 'Demande de salle refusée : '.$reservation->salle->nom, $reservation->creneau.'. Motif : '.$d['motif']);
        return back()->with('success', 'Demande refusée : le demandeur est prévenu et le créneau est libéré.');
    }

    private function prevenir(ReservationSalle $r, string $titre, string $corps): void
    {
        Notifier::envoyer([$r->demandeur_id], 'salles', [
            'titre' => $titre, 'corps' => $corps,
            'url' => $r->evenement_id ? route('intranet.evenements.show', $r->evenement_id) : route('intranet.salles.index', ['date' => $r->debut->toDateString()]),
            'tag' => 'reservation-salle-'.$r->id,
        ]);
    }
}
