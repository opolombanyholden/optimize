<?php

namespace App\Http\Controllers;

use App\Models\Affilie;
use App\Models\Competence;
use App\Models\ExperienceProfessionnelle;
use App\Models\Qualification;
use App\Models\Referentiel\NiveauQualification;
use App\Models\Referentiel\Nationalite;
use App\Services\Profil;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

/**
 * « Mon profil » : chaque collaborateur met à jour ses informations personnelles et ses coordonnées,
 * sa photo (validée par les RH), son contact en cas d'urgence (affilié RH), son parcours : expériences,
 * qualifications et compétences, enregistrées directement dans la GRH.
 */
class MonProfilController extends Controller
{
    public const SITUATIONS = ['Célibataire', 'Marié(e)', 'Pacsé(e) / union libre', 'Divorcé(e)', 'Veuf / veuve'];
    private const NATIONALITES = ['Gabonaise', 'Camerounaise', 'Congolaise', 'Congolaise (RDC)', 'Équato-guinéenne', 'Centrafricaine', 'Tchadienne',
        'Sénégalaise', 'Ivoirienne', 'Béninoise', 'Togolaise', 'Malienne', 'Burkinabè', 'Nigériane', 'Française', 'Belge', 'Libanaise', 'Marocaine'];

    public function index(Request $request)
    {
        $u = $request->user()->load('roles:id,name');
        $e = Profil::employe($u, false);
        // Onglet « Messagerie » (anciennement « Mon compte »)
        $signatures = $u->signaturesMail()->with('modele')->get();
        $e?->load(['experiencesProfessionnelles.piecesJointes', 'qualifications.piecesJointes', 'competences.piecesJointes']);
        $nationalites = Nationalite::query()->when(method_exists(Nationalite::class, 'scopeActif'), fn($q) => $q->actif())->orderBy('libelle')->pluck('libelle');
        $niveauxQualif = NiveauQualification::actif()->orderBy('ordre')->pluck('libelle');
        return view('mon-profil.index', [
            'u' => $u, 'e' => $e,
            'urgences' => Profil::contactsUrgence($u),
            'autresAffilies' => $e ? Affilie::where('employee_id', $e->id)->where('contact_urgence', false)->orderBy('noms')->get() : collect(),
            'experiences' => $e?->experiencesProfessionnelles ?? collect(),
            'qualifications' => $e ? $e->qualifications->sortByDesc(fn($q) => $q->fin ?? $q->debut)->values() : collect(),
            'competences' => $e ? $e->competences->sortBy('label')->values() : collect(),
            'completude' => Profil::completude($u),
            'nationalites' => $nationalites->isNotEmpty() ? $nationalites : collect(self::NATIONALITES),
            'niveauxQualification' => $niveauxQualif->isNotEmpty() ? $niveauxQualif : collect(self::NIVEAUX_QUALIFICATION),
            'situations' => self::SITUATIONS,
            'appareils' => \App\Models\PushAbonnement::where('user_id', $u->id)->latest()->get(),
            'pushConfigure' => \App\Services\Push::configure(),
            'comptes' => $u->comptesMail()->get(),
            'signatures' => $signatures,
            'modeles' => \App\Models\Intranet\MailSignatureModele::where('actif', true)->whereNotIn('id', $signatures->pluck('modele_id')->filter())->orderBy('nom')->get(),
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
        $chemin = \App\Support\ImageLegere::stockerAvatar($request->file('photo'));   // 400 px, 100 Ko au plus
        $u->update(['profile_photo_path' => $chemin, 'photo_statut' => 'en_attente', 'photo_motif' => null, 'photo_controle_par' => null, 'photo_controle_le' => null]);
        if ($ancien && !preg_match('#^https?://#', $ancien)) Storage::disk('public')->delete($ancien);
        $message = 'Photo enregistrée : elle sera visible de tous après validation par les RH.';
        if ($request->wantsJson()) {   // envoi depuis le recadrage : la page se recharge et affiche le message
            Profil::oublier($u);
            session()->flash('success', $message);
            return response()->json(['ok' => true]);
        }
        return $this->retour('photo', $message);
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

    // ── Parcours (GRH) : expériences professionnelles, qualifications, compétences ──

    /** type => [modèle, ancre, libellé du message] */
    public const PARCOURS = [
        'experience'    => [ExperienceProfessionnelle::class, 'experiences', 'Expérience enregistrée.'],
        'qualification' => [Qualification::class, 'qualifications', 'Qualification enregistrée.'],
        'competence'    => [Competence::class, 'competences', 'Compétence enregistrée.'],
    ];
    public const NIVEAUX_QUALIFICATION = ['CEP', 'BEPC', 'Baccalauréat', 'BTS / DUT (Bac+2)', 'Licence (Bac+3)', 'Master (Bac+5)', 'Doctorat (Bac+8)',
        'Certification professionnelle', 'Habilitation / agrément'];

    public function parcoursEnregistrer(Request $request, string $type, ?int $id = null)
    {
        [$classe, $ancre, $message] = self::PARCOURS[$type];
        $e = Profil::employe($request->user());
        $element = $id ? $this->elementModifiable($classe, $id, $e->id) : null;

        $regles = [
            'description' => 'nullable|string|max:3000',
            'preuve_nom' => 'nullable|string|max:150', 'preuve_fonction' => 'nullable|string|max:150', 'preuve_contact' => 'nullable|string|max:150',
            'preuves' => 'nullable|array|max:5',
            'preuves.*' => 'file|mimes:pdf,jpg,jpeg,png,webp,doc,docx|max:10240',
        ];
        $regles += match ($type) {
            'experience' => ['poste' => 'required|string|max:200', 'employeur' => 'required|string|max:200', 'lieu' => 'nullable|string|max:150',
                             'debut' => 'nullable|date|before_or_equal:today', 'fin' => 'nullable|date|after_or_equal:debut', 'en_cours' => 'nullable|boolean'],
            'qualification' => ['label' => 'required|string|max:255', 'organisme' => 'nullable|string|max:255', 'niveau' => 'nullable|string|max:50',
                                'debut' => 'nullable|date|before_or_equal:today', 'fin' => 'nullable|date|after_or_equal:debut'],
            'competence' => ['label' => 'required|string|max:255', 'niveau' => ['nullable', Rule::in(array_keys(Competence::NIVEAUX_COMPETENCE))],
                             'debut' => 'nullable|date|before_or_equal:today'],
        };
        $d = $request->validate($regles, [
            'poste.required' => 'Indiquez le poste occupé.',
            'employeur.required' => "Indiquez l'employeur.",
            'label.required' => $type === 'qualification' ? 'Indiquez le diplôme ou la certification.' : 'Indiquez la compétence.',
            'fin.after_or_equal' => 'La date de fin doit suivre la date de début.',
            'preuves.*.mimes' => 'Les preuves doivent être des PDF, images ou documents Word.',
            'preuves.*.max' => 'Chaque preuve doit faire 10 Mo au maximum.',
        ]);
        $donnees = collect($d)->except(['preuves'])->all();
        if ($type === 'experience') {
            $donnees['en_cours'] = $request->boolean('en_cours');
            if ($donnees['en_cours']) $donnees['fin'] = null;
        }

        if ($element) {
            $element->update($donnees);
        } else {
            $element = $classe::create($donnees + ['employee_id' => $e->id, 'declare_par_employe' => true, 'statut' => 1]);
        }
        if ($request->hasFile('preuves')) $element->attacherFichiers($request->file('preuves'), 'profils/preuves/'.$request->user()->id);
        return $this->retour($ancre, $message);
    }

    public function parcoursSupprimer(Request $request, string $type, int $id)
    {
        [$classe, $ancre] = self::PARCOURS[$type];
        $e = Profil::employe($request->user(), false);
        abort_unless($e, 404);
        $this->elementModifiable($classe, $id, $e->id)->delete();   // corbeille : restaurable par l'administrateur
        return $this->retour($ancre, 'Supprimé.');
    }

    public function preuveSupprimer(Request $request, string $type, int $id, int $piece)
    {
        [$classe, $ancre] = self::PARCOURS[$type];
        $e = Profil::employe($request->user(), false);
        abort_unless($e, 404);
        $this->elementModifiable($classe, $id, $e->id)->detacherFichier($piece);
        return $this->retour($ancre, 'Pièce justificative retirée.');
    }

    /** Seuls les éléments que l'employé a lui-même déclarés sont modifiables ici ; ceux saisis par les RH restent aux RH. */
    private function elementModifiable(string $classe, int $id, int $employeeId)
    {
        $el = $classe::where('employee_id', $employeeId)->findOrFail($id);
        abort_unless($el->declare_par_employe, 403, 'Cet élément a été saisi par les RH : demandez-leur de le modifier.');
        return $el;
    }

    /** Onglet « Sécurité » : changement du mot de passe, avec déconnexion facultative des autres appareils. */
    /** PIN de pointage, pour pointer sans être connecté. */
    public function pin(Request $request)
    {
        $e = $request->user()->employee;
        $retour = redirect()->to(route('mon-profil.index').'#pin');
        if (!$e) return $retour->with('error', 'Votre compte n\'est pas lié à une fiche employé : adressez-vous à la RH.');
        $v = \Illuminate\Support\Facades\Validator::make($request->only('pin', 'pin_confirmation'), ['pin' => [...\App\Models\Employee::reglesPin(), 'confirmed']], \App\Models\Employee::MESSAGES_PIN);
        if ($v->fails()) return $retour->withErrors($v);
        $e->definirPin($v->validated()['pin']);
        return $retour->with('success', 'Votre PIN de pointage est enregistré.');
    }

    public function motDePasse(Request $request)
    {
        $u = $request->user();
        $d = $request->validate([
            'current_password' => ['required', 'string'],
            'password' => ['required', 'confirmed', Password::min(8)->mixedCase()->numbers()],
            'deconnecter_autres' => 'nullable|boolean',
        ], [
            'current_password.required' => 'Saisissez votre mot de passe actuel.',
            'password.required' => 'Saisissez le nouveau mot de passe.',
            'password.confirmed' => 'La confirmation ne correspond pas au nouveau mot de passe.',
        ]);
        if (!Hash::check($d['current_password'], $u->password)) {
            return redirect()->to(route('mon-profil.index').'#securite')->withErrors(['current_password' => 'Mot de passe actuel incorrect.']);
        }
        if (Hash::check($d['password'], $u->password)) {
            return redirect()->to(route('mon-profil.index').'#securite')->withErrors(['password' => "Le nouveau mot de passe doit être différent de l'actuel."]);
        }

        $u->forceFill(['password' => Hash::make($d['password']), 'must_change_password' => false, 'password_changed_at' => now()])->save();
        $autres = 0;
        if ($request->boolean('deconnecter_autres')) {
            $u->forceFill(['remember_token' => \Illuminate\Support\Str::random(60)])->save();   // invalide « Se souvenir de moi » ailleurs
            if (config('session.driver') === 'database') {
                $autres = DB::table(config('session.table', 'sessions'))->where('user_id', $u->id)->where('id', '!=', $request->session()->getId())->delete();
            }
        }
        activity('password_changed')->causedBy($u)->performedOn($u)
            ->withProperties(['ip' => $request->ip(), 'autres_sessions_fermees' => $autres])
            ->log('Mot de passe changé par l\'utilisateur depuis Mon compte');
        $request->session()->regenerate();

        return redirect()->to(route('mon-profil.index').'#securite')->with('success', 'Mot de passe modifié.'
            .($request->boolean('deconnecter_autres') ? ' Vos autres appareils ont été déconnectés.' : ''));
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
