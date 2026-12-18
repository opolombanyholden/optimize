<?php

namespace App\Http\Controllers\RH;

use App\Http\Controllers\Controller;
use App\Models\Employee;
use App\Models\Pointage;
use App\Models\PointPointage;
use App\Services\Rh\PointageMethodService;
use Illuminate\Http\Request;

/**
 * Scan du QR d'un lieu (pages publiques) et affichage plein écran de ce QR.
 * Le scan est retenu quelques minutes en session, puis /p/ici confirme l'arrivée ou le départ :
 * sans saisie pour une personne connectée, avec matricule et PIN sinon.
 */
class PointageLieuController extends Controller
{
    private const SESSION = 'pointage_lieu';

    public function __construct(private PointageMethodService $service) {}

    /** QR imprimé. */
    public function fixe(Request $request, string $token)
    {
        $point = PointPointage::where('token', $token)->first();
        if (!$point) return $this->avis('Ce QR code n\'est plus valable', 'Il a été remplacé. Scannez l\'affiche à jour ou prévenez la RH.', 404);
        if (!$point->qr_imprime_actif) return $this->avis('Affiche désactivée', 'Pour ce lieu, scannez le QR affiché à l\'écran.', 410);
        return $this->retenir($request, $point);
    }

    /** QR renouvelé de l'écran. */
    public function momentane(Request $request, int $point, int $creneau, string $signature)
    {
        $p = PointPointage::find($point);
        if (!$p || !$p->signatureValide($creneau, $signature)) return $this->avis('QR code expiré', 'Scannez de nouveau le QR affiché à l\'écran : il change toutes les '.PointPointage::CRENEAU.' secondes.', 410);
        return $this->retenir($request, $p);
    }

    private function retenir(Request $request, PointPointage $point)
    {
        if (!$point->actif) return $this->avis('Lieu de pointage fermé', 'Ce lieu n\'est plus utilisé pour le pointage. Adressez-vous à la RH.', 410);
        $request->session()->put(self::SESSION, ['id' => $point->id, 'a' => now()->getTimestamp()]);
        return redirect()->route('pointage.point.ici');
    }

    /** Point scanné depuis moins de 10 minutes, ou null. */
    private function point(Request $request): ?PointPointage
    {
        $s = $request->session()->get(self::SESSION);
        if (!$s || now()->getTimestamp() - $s['a'] > config('pointage.duree_scan', 10) * 60) return null;
        return PointPointage::actif()->find($s['id']);
    }

    public function ici(Request $request)
    {
        if ($r = $request->session()->get('pointage_resultat')) return $this->page('rh.pointages.lieu.resultat', $r);
        if (!$point = $this->point($request)) return $this->avis('Scannez le QR code', 'Pour pointer, scannez le QR code affiché sur votre lieu de travail.');

        $user = $request->user();
        $employee = $user?->employee;
        if ($user && (!$employee || (int) $employee->statut !== 1)) {
            return $this->avis('Fiche employé introuvable', 'Votre compte n\'est pas lié à une fiche employé active : adressez-vous à la RH.', 403);
        }
        return $this->page('rh.pointages.lieu.ici', ['point' => $point, 'employee' => $employee,
            'jour' => $employee ? Pointage::where('employee_id', $employee->id)->where('date', Pointage::maintenant()->toDateString())->first() : null]);
    }

    public function pointer(Request $request)
    {
        if (!$point = $this->point($request)) return $this->avis('Scan trop ancien', 'Scannez de nouveau le QR code pour pointer.', 410);
        $connecte = (bool) $request->user();
        $d = $request->validate([
            'type' => 'required|in:entree,sortie',
            'lat' => 'nullable|numeric|between:-90,90', 'lng' => 'nullable|numeric|between:-180,180', 'precision' => 'nullable|numeric|min:0',
            'matricule' => [$connecte ? 'exclude' : 'required', 'string', 'max:50'], 'pin' => [$connecte ? 'exclude' : 'required', 'string', 'max:8'],
        ], ['matricule.required' => 'Saisissez votre matricule.', 'pin.required' => 'Saisissez votre PIN.']);

        $employee = $connecte ? $request->user()->employee : $this->service->authenticatePin(trim($d['matricule']), $d['pin'], (string) $request->ip());
        if (!$employee || (int) $employee->statut !== 1) return $this->avis('Fiche employé introuvable', 'Votre compte n\'est pas lié à une fiche employé active : adressez-vous à la RH.', 403);
        if (!$this->service->horaireAutorise()) {
            return $this->avis('Pointage fermé à cette heure', 'Le pointage est ouvert de '.(config('pointage.horaire_min') ?: '00:00').' à '.(config('pointage.horaire_max') ?: '23:59').'.', 403);
        }

        $nombre = fn(string $c) => isset($d[$c]) ? (float) $d[$c] : null;
        $controle = $point->controler($nombre('lat'), $nombre('lng'), $nombre('precision'));
        $r = $this->service->enregistrer($employee, $d['type'], 'qr_generique', $request->ip(), $request->userAgent(), $request->user(), $point, $controle);

        $request->session()->forget(self::SESSION);
        return redirect()->route('pointage.point.ici')->with('pointage_resultat', [
            'nouveau' => $r['nouveau'], 'message' => $r['message'], 'lieu' => $point->nom, 'nom' => trim($employee->prenoms.' '.$employee->noms),
            'entree' => $r['pointage']->heure_entree, 'sortie' => $r['pointage']->heure_sortie,
            'a_valider' => $r['nouveau'] && $r['pointage']->requires_validation_n1, 'etat' => $r['nouveau'] ? $controle['etat'] : null, 'distance' => $controle['distance'],
        ]);
    }

    /** Se connecter plutôt que saisir le PIN : retour au pointage ensuite. */
    public function connexion(Request $request)
    {
        $request->session()->put('url.intended', route('pointage.point.ici'));
        return redirect()->route($request->user() ? 'pointage.point.ici' : 'login');
    }

    // ── Écran (télévision, tablette, ordinateur d'accueil) ──

    public function ecran(string $ecran)
    {
        $point = PointPointage::where('ecran_token', $ecran)->first();
        if (!$point) return $this->avis('Adresse d\'affichage remplacée', 'Ouvrez la nouvelle adresse depuis Ressources humaines › Points de pointage.', 404);
        return $this->page('rh.pointages.lieu.ecran', ['point' => $point]);
    }

    /** QR du moment ; l'écran le redemande avant l'expiration. */
    public function ecranQr(string $ecran)
    {
        $point = PointPointage::where('ecran_token', $ecran)->first();
        abort_unless($point, 404);
        return response()->json([
            'actif' => $point->actif, 'nom' => $point->nom, 'emplacement' => $point->emplacement,
            'image' => $point->actif ? PointPointage::imageIntegree($point->urlMomentanee(), 640) : null,
            'reste' => PointPointage::CRENEAU - now()->getTimestamp() % PointPointage::CRENEAU,
            'heure' => Pointage::maintenant()->format('Y-m-d\TH:i:s'),
        ])->header('Cache-Control', 'no-store, private');
    }

    private function avis(string $titre, string $texte, int $code = 200)
    {
        return $this->page('rh.pointages.lieu.avis', compact('titre', 'texte'), $code);
    }

    private function page(string $vue, array $donnees, int $code = 200)
    {
        return response()->view($vue, $donnees, $code)->header('Cache-Control', 'no-store, private')->header('X-Robots-Tag', 'noindex, nofollow');
    }
}
