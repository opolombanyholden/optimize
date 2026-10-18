<?php

namespace App\Http\Controllers;

use App\Models\Affilie;
use App\Models\ProfilExperience;
use App\Models\Referentiel\Nationalite;
use App\Services\Profil;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

/**
 * « Mon profil » : chaque collaborateur met à jour ses informations personnelles et ses coordonnées,
 * sa photo (validée par les RH), son contact en cas d'urgence (affilié RH), ses expériences et expertises.
 */
class MonProfilController extends Controller
{
    public const SITUATIONS = ['Célibataire', 'Marié(e)', 'Pacsé(e) / union libre', 'Divorcé(e)', 'Veuf / veuve'];
    private const NATIONALITES = ['Gabonaise', 'Camerounaise', 'Congolaise', 'Congolaise (RDC)', 'Équato-guinéenne', 'Centrafricaine', 'Tchadienne',
        'Sénégalaise', 'Ivoirienne', 'Béninoise', 'Togolaise', 'Malienne', 'Burkinabè', 'Nigériane', 'Française', 'Belge', 'Libanaise', 'Marocaine'];

    public function index(Request $request)
    {
        $u = $request->user()->load(['experiencesProfil.piecesJointes']);
        $e = Profil::employe($u, false);
        $nationalites = Nationalite::query()->when(method_exists(Nationalite::class, 'scopeActif'), fn($q) => $q->actif())->orderBy('libelle')->pluck('libelle');
        return view('mon-profil.index', [
            'u' => $u, 'e' => $e,
            'urgences' => Profil::contactsUrgence($u),
            'autresAffilies' => $e ? Affilie::where('employee_id', $e->id)->where('contact_urgence', false)->orderBy('noms')->get() : collect(),
            'experiences' => $u->experiencesProfil->where('type', 'experience')->values(),
            'expertises' => $u->experiencesProfil->where('type', 'expertise')->values(),
            'completude' => Profil::completude($u),
            'nationalites' => $nationalites->isNotEmpty() ? $nationalites : collect(self::NATIONALITES),
            'situations' => self::SITUATIONS,
        ]);
    }

    public function identite(Request $request)
    {
        $d = $request->validate([
            'sexe' => 'nullable|in:M,F',
            'date_naissance' => 'nullable|date|before:-15 years|after:1930-01-01',
            'lieu_naissance' => 'nullable|string|max:150',
            'nationalite' => 'nullable|string|max:100',
            'situation_matrimoniale' => ['nullable', Rule::in(self::SITUATIONS)],
            'nombre_enfants' => 'nullable|integer|min:0|max:30',
            'bio' => 'nullable|string|max:1500',
            'linkedin' => 'nullable|url|max:255',
        ], ['date_naissance.before' => 'La date de naissance semble incorrecte.']);
        $u = $request->user();
        DB::transaction(function () use ($u, $d) {
            $u->update(['date_naissance' => $d['date_naissance'] ?? null, 'bio' => $d['bio'] ?? null, 'linkedin' => $d['linkedin'] ?? null]);
            Profil::employe($u)->update(collect($d)->only(['sexe', 'date_naissance', 'lieu_naissance', 'nationalite', 'situation_matrimoniale', 'nombre_enfants'])->all());
        });
        return $this->retour('identite', 'Informations personnelles enregistrées.');
    }

    public function coordonnees(Request $request)
    {
        $u = $request->user();
        $d = $request->validate([
            'contact' => 'required|string|max:30',
            'email_secondaire' => ['required', 'email', 'max:255', Rule::notIn([$u->email])],
            'adresse' => 'nullable|string|max:500',
        ], [
            'contact.required' => 'Indiquez votre numéro de téléphone.',
            'email_secondaire.required' => "L'email secondaire est obligatoire : il permet de vous joindre si votre messagerie professionnelle est indisponible.",
            'email_secondaire.not_in' => "L'email secondaire doit être différent de votre email professionnel.",
        ]);
        DB::transaction(function () use ($u, $d) {
            $u->update(['contact' => $d['contact'], 'email_secondaire' => $d['email_secondaire']]);
            Profil::employe($u)->update(['contact' => $d['contact'], 'adresse' => $d['adresse'] ?? null]);
        });
        return $this->retour('coordonnees', 'Coordonnées enregistrées.');
    }

    /** Photo recadrée dans le navigateur (carré) : soumise à la validation des RH. */
    public function photo(Request $request)
    {
        $request->validate(['photo' => 'required|image|mimes:jpg,jpeg,png,webp|max:6144|dimensions:min_width=200,min_height=200'], [
            'photo.dimensions' => 'La photo est trop petite : 200 × 200 pixels au minimum.',
            'photo.max' => 'La photo ne doit pas dépasser 6 Mo.',
        ]);
        $u = $request->user();
        $ancien = $u->profile_photo_path;
        $chemin = $request->file('photo')->store('avatars', 'public');
        $u->update(['profile_photo_path' => $chemin, 'photo_statut' => 'en_attente', 'photo_motif' => null, 'photo_controle_par' => null, 'photo_controle_le' => null]);
        if ($ancien && !preg_match('#^https?://#', $ancien)) Storage::disk('public')->delete($ancien);
        return $this->retour('photo', 'Photo enregistrée : elle sera visible de tous après validation par les RH.');
    }

    // ── Contact en cas d'urgence (affilié RH) ──

    public function urgenceEnregistrer(Request $request, ?Affilie $affilie = null)
    {
        $d = $request->validate([
            'noms' => 'required|string|max:120', 'prenoms' => 'nullable|string|max:150',
            'liens' => ['required', Rule::in(Affilie::LIENS)],
            'contact1' => 'required|string|max:30', 'contact2' => 'nullable|string|max:30', 'email' => 'nullable|email|max:255',
        ], ['contact1.required' => 'Le téléphone de la personne à contacter est obligatoire.', 'liens.required' => 'Précisez votre lien avec cette personne.']);
        $e = Profil::employe($request->user());
        if ($affilie && $affilie->exists) {
            abort_unless($affilie->employee_id === $e->id, 404);
            $affilie->update($d + ['contact_urgence' => true]);
        } else {
            abort_if(Affilie::where('employee_id', $e->id)->where('contact_urgence', true)->count() >= 3, 422, 'Trois contacts d\'urgence au maximum.');
            Affilie::create($d + ['employee_id' => $e->id, 'contact_urgence' => true, 'statut' => 1]);
        }
        return $this->retour('urgence', "Contact en cas d'urgence enregistré.");
    }

    /** Désigne un affilié déjà connu des RH comme contact d'urgence. */
    public function urgenceDesigner(Request $request, Affilie $affilie)
    {
        $e = Profil::employe($request->user(), false);
        abort_unless($e && $affilie->employee_id === $e->id, 404);
        if (!$affilie->contact1) return back()->withErrors(['urgence' => 'Ajoutez d\'abord un numéro de téléphone pour '.$affilie->prenoms.' '.$affilie->noms.'.']);
        $affilie->update(['contact_urgence' => true]);
        return $this->retour('urgence', "Contact en cas d'urgence enregistré.");
    }

    /** Retire le rôle de contact d'urgence (l'affilié reste connu des RH). */
    public function urgenceRetirer(Request $request, Affilie $affilie)
    {
        $e = Profil::employe($request->user(), false);
        abort_unless($e && $affilie->employee_id === $e->id, 404);
        $affilie->update(['contact_urgence' => false]);
        return $this->retour('urgence', "Cette personne n'est plus votre contact d'urgence.");
    }

    // ── Expériences et expertises ──

    public function experienceEnregistrer(Request $request, ?ProfilExperience $experience = null)
    {
        $type = $experience?->exists ? $experience->type : $request->input('type');
        $d = $request->validate([
            'type' => ['required', Rule::in(['experience', 'expertise'])],
            'intitule' => 'required|string|max:200',
            'organisme' => ($type === 'experience' ? 'required' : 'nullable').'|string|max:200',
            'debut' => 'nullable|date|before_or_equal:today',
            'fin' => 'nullable|date|after_or_equal:debut',
            'en_cours' => 'nullable|boolean',
            'niveau' => ['nullable', Rule::in(array_keys(ProfilExperience::NIVEAUX))],
            'description' => 'nullable|string|max:3000',
            'preuve_nom' => 'nullable|string|max:150', 'preuve_fonction' => 'nullable|string|max:150', 'preuve_contact' => 'nullable|string|max:150',
            'preuves' => 'nullable|array|max:5',
            'preuves.*' => 'file|mimes:pdf,jpg,jpeg,png,webp,doc,docx|max:10240',
        ], [
            'intitule.required' => $type === 'experience' ? 'Indiquez le poste occupé.' : "Indiquez le domaine d'expertise.",
            'organisme.required' => "Indiquez l'employeur ou l'organisme.",
            'preuves.*.mimes' => 'Les preuves doivent être des PDF, images ou documents Word.',
            'preuves.*.max' => 'Chaque preuve doit faire 10 Mo au maximum.',
        ]);
        $u = $request->user();
        $donnees = collect($d)->except(['preuves'])->all();
        $donnees['en_cours'] = $request->boolean('en_cours');
        if ($donnees['en_cours']) $donnees['fin'] = null;
        if ($experience && $experience->exists) {
            abort_unless($experience->user_id === $u->id, 404);
            unset($donnees['type']);
            $experience->update($donnees);
        } else {
            $experience = ProfilExperience::create($donnees + ['user_id' => $u->id]);
        }
        if ($request->hasFile('preuves')) $experience->attacherFichiers($request->file('preuves'), 'profils/preuves/'.$u->id);
        return $this->retour($experience->type === 'experience' ? 'experiences' : 'expertises',
            $experience->type === 'experience' ? 'Expérience enregistrée.' : 'Expertise enregistrée.');
    }

    public function experienceSupprimer(Request $request, ProfilExperience $experience)
    {
        abort_unless($experience->user_id === $request->user()->id, 404);
        $experience->detacherToutesPiecesJointes();
        $ancre = $experience->type === 'experience' ? 'experiences' : 'expertises';
        $experience->delete();
        return $this->retour($ancre, 'Supprimé.');
    }

    public function preuveSupprimer(Request $request, ProfilExperience $experience, int $piece)
    {
        abort_unless($experience->user_id === $request->user()->id, 404);
        $experience->detacherFichier($piece);
        return $this->retour($experience->type === 'experience' ? 'experiences' : 'expertises', 'Pièce justificative retirée.');
    }

    /** « Compléter plus tard » : plus de redirection vers « Mon profil » pendant cette session. */
    public function plusTard(Request $request)
    {
        $request->session()->put('profil_rappel_fait', true);
        return redirect()->intended(route('dashboard'));
    }

    private function retour(string $ancre, string $message)
    {
        Profil::oublier(request()->user());
        return redirect()->to(route('mon-profil.index').'#'.$ancre)->with('success', $message);
    }
}
