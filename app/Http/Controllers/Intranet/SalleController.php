<?php

namespace App\Http\Controllers\Intranet;

use App\Http\Controllers\Controller;
use App\Models\Intranet\Evenement;
use App\Models\ReservationSalle;
use App\Models\Salle;
use App\Services\DisponibiliteSalles;
use App\Services\Notifier;
use Carbon\Carbon;
use Illuminate\Http\Request;

/**
 * Salles de réunion côté collaborateurs : disponibilités, demande d'occupation, mes demandes.
 * La gestion des salles et le traitement des demandes sont dans Achats & MG (App\Http\Controllers\MG).
 */
class SalleController extends Controller
{
    public const HEURE_DEBUT = 7;
    public const HEURE_FIN = 20;

    public function index(Request $request)
    {
        $jour = self::date($request->query('date')) ?? today();
        [$debut, $fin] = [self::heure($jour, $request->query('de', '09:00')), self::heure($jour, $request->query('a', '10:00'))];
        if ($fin <= $debut) $fin = $debut->copy()->addHour();
        $capacite = $request->integer('capacite') ?: null;

        $dispos = DisponibiliteSalles::pour($debut, $fin, $capacite);
        // Planning de la journée : occupations (en attente ou validées) de chaque salle
        $occupations = ReservationSalle::with('demandeur:id,name,prenoms')->chevauchant($jour->copy()->startOfDay(), $jour->copy()->endOfDay())
            ->orderBy('debut')->get()->groupBy('salle_id');
        $mesDemandes = ReservationSalle::with('salle', 'evenement:id,titre')->where('demandeur_id', $request->user()->id)
            ->where('fin', '>=', now()->subDays(30))->orderByDesc('debut')->limit(30)->get();
        $mesReunions = Evenement::where('created_by', $request->user()->id)->where('date_debut', '>=', now()->startOfDay())
            ->whereNotIn('statut', ['annule'])->orderBy('date_debut')->limit(50)->get(['id', 'titre', 'date_debut', 'date_fin']);

        return view('intranet.salles.index', compact('jour', 'debut', 'fin', 'capacite', 'dispos', 'occupations', 'mesDemandes', 'mesReunions'));
    }

    /** Planning d'une journée (fragment HTML) : modale « Planning des salles » du formulaire d'événement. */
    public function planning(Request $request)
    {
        $jour = self::date($request->query('date')) ?? today();
        [$debut, $fin] = [self::heure($jour, $request->query('de', '09:00')), self::heure($jour, $request->query('a', '10:00'))];
        if ($fin <= $debut) $fin = $debut->copy()->addHour();
        $exclure = $request->integer('exclure') ?: null;
        $dispos = DisponibiliteSalles::pour($debut, $fin, null, $exclure);
        $occupations = ReservationSalle::with('demandeur:id,name,prenoms')->chevauchant($jour->copy()->startOfDay(), $jour->copy()->endOfDay())
            ->when($exclure, fn($q) => $q->whereKeyNot($exclure))->orderBy('debut')->get()->groupBy('salle_id');
        return view('intranet.salles._planning', compact('jour', 'debut', 'fin', 'dispos', 'occupations') + ['choisir' => $request->boolean('choisir')]);
    }

    /** Disponibilités en JSON (formulaire d'événement). */
    public function disponibilite(Request $request)
    {
        $d = $request->validate(['debut' => 'required|date', 'fin' => 'required|date|after:debut', 'exclure' => 'nullable|integer', 'capacite' => 'nullable|integer|min:1']);
        return response()->json(DisponibiliteSalles::pour(Carbon::parse($d['debut']), Carbon::parse($d['fin']), $d['capacite'] ?? null, $d['exclure'] ?? null)
            ->map(fn($x) => ['id' => $x['salle']->id, 'nom' => $x['salle']->nom, 'capacite' => $x['salle']->capacite, 'etat' => $x['etat']])->values());
    }

    public function store(Request $request)
    {
        $d = $request->validate([
            'salle_id' => 'required|integer|exists:mg_salles,id',
            'objet' => 'required|string|max:255',
            'date' => 'required|date|after_or_equal:today',
            'de' => 'required|date_format:H:i',
            'a' => 'required|date_format:H:i|after:de',
            'nb_participants' => 'nullable|integer|min:1|max:2000',
            'besoins' => 'nullable|string|max:2000',
            'evenement_id' => 'nullable|integer',
        ], ['a.after' => "L'heure de fin doit suivre l'heure de début.", 'date.after_or_equal' => 'La date ne peut pas être passée.']);
        $salle = Salle::actives()->findOrFail($d['salle_id']);
        $jour = Carbon::parse($d['date']);
        [$debut, $fin] = [self::heure($jour, $d['de']), self::heure($jour, $d['a'])];
        // Réunion liée : seulement une réunion que l'on organise
        $evenement = !empty($d['evenement_id']) ? Evenement::where('created_by', $request->user()->id)->find($d['evenement_id']) : null;

        if (!DisponibiliteSalles::estLibre($salle->id, $debut, $fin)) {
            return back()->withInput()->with('error', "La salle « {$salle->nom} » n'est plus libre sur ce créneau : choisissez un autre horaire ou une autre salle.");
        }
        if ($salle->capacite && !empty($d['nb_participants']) && $d['nb_participants'] > $salle->capacite) {
            return back()->withInput()->with('error', "La salle « {$salle->nom} » accueille {$salle->capacite} personnes au plus.");
        }
        $r = ReservationSalle::create([
            'salle_id' => $salle->id, 'evenement_id' => $evenement?->id, 'objet' => $d['objet'], 'debut' => $debut, 'fin' => $fin,
            'nb_participants' => $d['nb_participants'] ?? null, 'besoins' => $d['besoins'] ?? null,
            'demandeur_id' => $request->user()->id, 'statut' => 'en_attente',
        ]);
        self::notifierGestionnaires($r);
        return redirect()->route('intranet.salles.index', ['date' => $jour->toDateString()])
            ->with('success', "Demande envoyée pour « {$salle->nom} », {$r->creneau}. Le service des Moyens généraux va la traiter ; le créneau vous est réservé en attendant.");
    }

    public function annuler(Request $request, ReservationSalle $reservation)
    {
        abort_unless($reservation->demandeur_id === $request->user()->id || $request->user()->can('validate:salle'), 403);
        abort_unless(in_array($reservation->statut, ReservationSalle::OCCUPANTS, true), 422, 'Cette demande est déjà close.');
        $reservation->update(['statut' => 'annulee', 'motif' => 'Annulée par '.trim($request->user()->prenoms.' '.$request->user()->name), 'traite_le' => now()]);
        return back()->with('success', 'Demande annulée : la salle est libérée.');
    }

    // ── Outils partagés (réunions, MG) ──

    public static function notifierGestionnaires(ReservationSalle $r, string $titre = 'Demande de salle à traiter'): void
    {
        $r->loadMissing('salle', 'demandeur');
        Notifier::envoyer(DisponibiliteSalles::gestionnaires(), 'salles', [
            'titre' => $titre.' : '.$r->salle->nom,
            'corps' => $r->objet.' — '.$r->creneau.($r->nb_participants ? ' · '.$r->nb_participants.' personnes' : '').' — demandé par '.trim(($r->demandeur->prenoms ?? '').' '.($r->demandeur->name ?? '')).'.',
            'url' => route('mg.reservations-salles.index'), 'tag' => 'reservation-salle-'.$r->id,
        ]);
    }

    private static function date(?string $v): ?Carbon
    {
        try { return $v ? Carbon::parse($v)->startOfDay() : null; } catch (\Throwable) { return null; }
    }

    private static function heure(Carbon $jour, ?string $hhmm): Carbon
    {
        [$h, $m] = array_map('intval', explode(':', preg_match('/^\d{1,2}:\d{2}$/', (string) $hhmm) ? $hhmm : '09:00'));
        return $jour->copy()->setTime(min(23, $h), min(59, $m));
    }
}
