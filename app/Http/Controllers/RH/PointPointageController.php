<?php

namespace App\Http\Controllers\RH;

use App\Http\Controllers\Controller;
use App\Models\Employee;
use App\Models\Organisation;
use App\Models\Pointage;
use App\Models\PointPointage;
use App\Models\User;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/** Points de pointage (RH) : lieux, impression des QR, affichage sur écran, PIN d'un agent. */
class PointPointageController extends Controller
{
    public const FORMATS = ['a4' => 'Affiche A4', 'a5' => 'Affichette A5', 'etiquettes' => 'Planche de 12 étiquettes'];

    public function index()
    {
        $actifs = Employee::where('statut', 1);
        return view('rh.pointages.points.index', [
            'points' => PointPointage::with('organisation')->orderByDesc('actif')->orderBy('nom')->get(),
            'sansFiche' => User::where('statut', 1)->whereDoesntHave('employee', fn($q) => $q->where('statut', 1))->count(),
            'sansPin' => (clone $actifs)->whereNull('pointage_pin')->count(),
            'sansSuperieur' => (clone $actifs)->whereNull('superieur_hierarchique')->whereNull('superieur_poste_id')->count(),
        ]);
    }

    public function create()
    {
        return $this->formulaire(new PointPointage(['rayon' => 200, 'controle_position' => true, 'qr_imprime_actif' => true, 'actif' => true]));
    }

    public function edit(PointPointage $point) { return $this->formulaire($point); }

    private function formulaire(PointPointage $point)
    {
        $entites = Organisation::where('statut', 1)->orderBy('label')->get(['id', 'label', 'code', 'latitude', 'longitude']);
        return view('rh.pointages.points.form', compact('point', 'entites'));
    }

    public function store(Request $request)
    {
        $p = PointPointage::create($this->donnees($request) + ['created_by' => $request->user()->id]);
        return redirect()->route('rh.pointages.points.index')->with('success', "« {$p->nom} » est prêt : imprimez son QR ou ouvrez-le sur un écran.");
    }

    public function update(Request $request, PointPointage $point)
    {
        $point->update($this->donnees($request));
        return redirect()->route('rh.pointages.points.index')->with('success', "« {$point->nom} » est à jour.");
    }

    public function destroy(PointPointage $point)
    {
        $point->delete();
        return redirect()->route('rh.pointages.points.index')->with('success', "« {$point->nom} » est supprimé : ses QR ne fonctionnent plus.");
    }

    private function donnees(Request $request): array
    {
        $d = $request->validate([
            'nom' => 'required|string|max:120', 'emplacement' => 'nullable|string|max:180', 'organisation_id' => 'nullable|exists:organisations,id',
            'rayon' => 'required|integer|min:30|max:5000',
            'latitude' => 'nullable|required_if:controle_position,1|numeric|between:-90,90', 'longitude' => 'nullable|required_if:controle_position,1|numeric|between:-180,180',
        ], ['latitude.required_if' => 'Placez le lieu sur la carte, ou désactivez la vérification de la position.', 'longitude.required_if' => 'Placez le lieu sur la carte, ou désactivez la vérification de la position.']);
        return $d + ['controle_position' => $request->boolean('controle_position'), 'qr_imprime_actif' => $request->boolean('qr_imprime_actif'), 'actif' => $request->boolean('actif')];
    }

    public function remplacerQr(PointPointage $point)
    {
        $point->remplacerQr();
        activity('point_pointage')->causedBy(auth()->user())->performedOn($point)->log('QR imprimé remplacé');
        return back()->with('success', "Nouveau QR pour « {$point->nom} » : les anciennes affiches ne fonctionnent plus, réimprimez-les.");
    }

    public function remplacerEcran(PointPointage $point)
    {
        $point->remplacerEcran();
        activity('point_pointage')->causedBy(auth()->user())->performedOn($point)->log('Adresse d\'écran remplacée');
        return back()->with('success', "Nouvelle adresse d'écran pour « {$point->nom} » : ouvrez-la sur vos écrans, l'ancienne ne fonctionne plus.");
    }

    /** Image PNG du QR imprimé. */
    public function image(Request $request, PointPointage $point)
    {
        return response(PointPointage::png($point->urlImprime(), 1000), 200, ['Content-Type' => 'image/png', 'Cache-Control' => 'no-store',
            'Content-Disposition' => ($request->boolean('telecharger') ? 'attachment' : 'inline').'; filename="qr-pointage-'.Str::slug($point->nom).'.png"']);
    }

    /** PDF prêt à imprimer : un point, ou tous les points actifs dont le QR imprimé est autorisé. */
    public function imprimer(Request $request, ?PointPointage $point = null)
    {
        $format = $request->query('format', 'a4');
        abort_unless(isset(self::FORMATS[$format]), 404);
        $points = $point?->exists ? collect([$point]) : PointPointage::actif()->where('qr_imprime_actif', true)->orderBy('nom')->get();
        if ($points->isEmpty()) return redirect()->route('rh.pointages.points.index')->with('error', 'Aucun QR à imprimer : créez un point de pointage.');
        if ($points->contains(fn($p) => !$p->qr_imprime_actif || !$p->actif)) return back()->with('error', 'Le QR imprimé de ce point est désactivé : réactivez-le avant de l\'imprimer.');

        $icone = \App\Http\Controllers\PwaController::cheminIcone('icone-192.png');
        $pdf = Pdf::loadView('rh.pointages.points.pdf', ['points' => $points, 'format' => $format, 'logo' => $icone ? 'data:image/png;base64,'.base64_encode(file_get_contents($icone)) : null])
            ->setPaper($format === 'a5' ? 'a5' : 'a4');
        $nom = 'qr-pointage-'.($points->count() === 1 ? Str::slug($points->first()->nom) : 'tous').'-'.$format.'.pdf';
        return $request->boolean('telecharger') ? $pdf->download($nom) : $pdf->stream($nom);
    }

    /** PIN d'un agent, défini ou réinitialisé par la RH. */
    public function definirPin(Request $request, Employee $employee)
    {
        $d = $request->validate(['pin' => Employee::reglesPin()], Employee::MESSAGES_PIN);
        $employee->definirPin($d['pin']);
        activity('pointage_pin')->causedBy($request->user())->performedOn($employee)->log('PIN de pointage défini/réinitialisé par la RH');
        return back()->with('success', "PIN défini pour {$employee->noms} {$employee->prenoms}. Communiquez-le en personne : l'agent peut le changer dans Mon compte › Sécurité.");
    }

    /** Présences d'une journée. */
    public function suivi(Request $request)
    {
        $request->validate(['date' => 'nullable|date_format:Y-m-d', 'etat' => 'nullable|in:present,parti,absent,justifie,a_valider', 'point' => 'nullable|integer', 'entite' => 'nullable|integer']);
        $aujourdhui = Pointage::maintenant()->toDateString();
        $date = min($request->query('date') ?: $aujourdhui, $aujourdhui);

        $employes = Employee::where('statut', 1)
            ->when($request->integer('entite'), fn($q, $id) => $q->whereIn('user_id', \Illuminate\Support\Facades\DB::table('organisation_user')
                ->whereIn('organisation_id', Organisation::idsAvecSousEntites($id))->whereNull('date_depart')->select('user_id')))
            ->orderBy('noms')->orderBy('prenoms')->get(['id', 'user_id', 'noms', 'prenoms', 'matricule', 'poste', 'departement']);
        $pointages = Pointage::with(['pointEntree', 'pointSortie'])->where('date', $date)->whereIn('employee_id', $employes->pluck('id'))->get()->keyBy('employee_id');
        $absences = \App\Models\Absence::valide()->whereDate('debut', '<=', $date)->whereDate('fin', '>=', $date)->whereIn('employee_id', $employes->pluck('id'))->get()->keyBy('employee_id');

        $lignes = $employes->map(function ($e) use ($pointages, $absences) {
            $p = $pointages->get($e->id);
            $etat = match (true) {
                (bool) $p?->heure_sortie => 'parti',
                (bool) $p => 'present',   // arrivée pointée, ou heures saisies par la RH
                $absences->has($e->id) => 'justifie',
                default => 'absent',
            };
            return (object) ['e' => $e, 'p' => $p, 'etat' => $etat, 'absence' => $absences->get($e->id), 'a_valider' => (bool) $p?->requires_validation_n1];
        })->when($request->integer('point'), fn($c, $id) => $c->filter(fn($l) => in_array($id, [$l->p?->point_entree_id, $l->p?->point_sortie_id], true)));

        $chiffres = $lignes->countBy('etat')->all() + ['a_valider' => $lignes->where('a_valider', true)->count()];
        if ($etat = $request->query('etat')) $lignes = $lignes->filter(fn($l) => $etat === 'a_valider' ? $l->a_valider : $l->etat === $etat);

        return view('rh.pointages.suivi', ['date' => \Carbon\Carbon::parse($date), 'aujourdhui' => $aujourdhui, 'lignes' => $lignes->values(), 'chiffres' => $chiffres,
            'points' => PointPointage::orderBy('nom')->get(['id', 'nom']), 'entites' => Organisation::where('statut', 1)->orderBy('label')->get(['id', 'label'])]);
    }
}
