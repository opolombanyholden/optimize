<?php

namespace App\Http\Controllers\Challenge;

use App\Http\Controllers\Controller;
use App\Models\Challenge\Challenge;
use App\Models\Challenge\Contestation;
use App\Models\Challenge\Declaration;
use App\Models\Challenge\Mission;
use App\Models\Challenge\Palmares;
use App\Models\Challenge\Participation;
use App\Models\Challenge\Point;
use App\Models\User;
use App\Services\Challenge\Classement;
use App\Services\Challenge\Palmares as ServicePalmares;
use App\Services\Notifier;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * « Les plus actifs » : classements du challenge, espace personnel (score, historique, volet ambassadeur),
 * déclarations d'actions sur les réseaux sociaux, contestation du palmarès provisoire.
 */
class ChallengeController extends Controller
{
    public const VUES = ['general' => 'Classement général', 'actif' => 'ANPI Connect Actif', 'ambassadeur' => 'Ambassadeurs', 'services' => 'Par service', 'semaine' => 'Cette semaine'];

    public function index(Request $request)
    {
        abort_unless($request->user()->can('read:challenge'), 403);
        $c = Challenge::affiche();
        if (!$c) return view('challenge.aucun');

        $periodes = $c->mois();
        $courante = Challenge::periodeDe(today());
        $periode = in_array($request->query('mois'), $periodes, true) ? $request->query('mois') : (in_array($courante, $periodes, true) ? $courante : end($periodes));
        $vue = array_key_exists($request->query('vue'), self::VUES) ? $request->query('vue') : 'general';

        $lundi = Challenge::semaine(today());
        $classement = $vue === 'semaine' ? Classement::semaines($c, [$lundi]) : Classement::mois($c, $periode);
        [$liste, $champ, $rang] = match ($vue) {
            'actif'       => [$classement->filter(fn($l) => $l['interne'] > 0)->sortBy('rang_interne'), 'interne', 'rang_interne'],
            'ambassadeur' => [$classement->filter(fn($l) => $l['ambassadeur'] && $l['externe'] > 0)->sortBy('rang_externe'), 'externe', 'rang_externe'],
            default       => [$classement->sortBy('rang'), 'total', 'rang'],
        };
        $liste = $liste->values();
        $services = $vue === 'services' ? ServicePalmares::parEntite($classement) : collect();
        $top = $liste->take(30);
        $users = User::query()->withoutGlobalScopes()->whereIn('id', $top->pluck('user_id')->push($request->user()->id))
            ->get(['id', 'name', 'prenoms', 'poste', 'profile_photo_path', 'photo_statut'])->keyBy('id');
        $moi = $liste->firstWhere('user_id', $request->user()->id);

        $missions = Mission::where('challenge_id', $c->id)->enCours()->orderBy('parcours')->orderBy('fin')->get();
        $palmares = Palmares::where('challenge_id', $c->id)->where('periode', $periode)->first();
        $laureats = $palmares ? User::query()->withoutGlobalScopes()->whereIn('id', collect($palmares->lignes)->pluck('user_id')->filter())
            ->get(['id', 'name', 'prenoms', 'profile_photo_path', 'photo_statut'])->keyBy('id') : collect();
        $maContestation = $palmares ? Contestation::where('palmares_id', $palmares->id)->where('user_id', $request->user()->id)->latest()->first() : null;
        $participants = DB::table('challenge_points')->where('challenge_id', $c->id)->distinct()->count('user_id');

        return view('challenge.index', compact('c', 'periodes', 'periode', 'vue', 'liste', 'champ', 'rang', 'top', 'users', 'moi', 'services',
            'missions', 'palmares', 'laureats', 'maContestation', 'participants', 'lundi'));
    }

    /** Espace personnel : score de la semaine et du mois, détail par action, historique, volet ambassadeur. */
    public function moi(Request $request)
    {
        abort_unless($request->user()->can('read:challenge'), 403);
        $c = Challenge::affiche();
        if (!$c) return view('challenge.aucun');
        $u = $request->user();
        $lundi = Challenge::semaine(today());
        $periode = Challenge::periodeDe(today());
        if (!in_array($periode, $c->mois(), true)) $periode = last($c->mois());
        $semaine = Classement::pour($c, [$lundi], $u->id);
        $mois = Classement::pour($c, $c->semainesDuMois($periode), $u->id);
        $rangMois = Classement::mois($c, $periode)->firstWhere('user_id', $u->id);
        // Points de la semaine par action, plafond appliqué
        $parAction = Point::where('challenge_id', $c->id)->where('user_id', $u->id)->where('semaine', $lundi->toDateString())
            ->where('action', '!=', 'correction')->groupBy('action')->selectRaw('action, sum(points) as pts, count(*) as n')->get()->keyBy('action');
        $historique = Point::where('challenge_id', $c->id)->where('user_id', $u->id)->orderByDesc('jour')->orderByDesc('id')->paginate(15);
        $participation = Participation::firstOrNew(['challenge_id' => $c->id, 'user_id' => $u->id]);
        $declarations = Declaration::with('mission')->where('challenge_id', $c->id)->where('user_id', $u->id)->latest()->limit(20)->get();
        $missionsExternes = Mission::where('challenge_id', $c->id)->where('parcours', 'externe')->enCours()->get();
        $missions = Mission::where('challenge_id', $c->id)->enCours()->orderBy('parcours')->get();

        return view('challenge.moi', compact('c', 'lundi', 'periode', 'semaine', 'mois', 'rangMois', 'parAction', 'historique', 'participation', 'declarations', 'missionsExternes', 'missions'));
    }

    /** Volet ambassadeur : inscription ou retrait, toujours volontaire. */
    public function ambassadeur(Request $request)
    {
        abort_unless($request->user()->can('read:challenge'), 403);
        $c = Challenge::courant() ?? abort(422, 'Aucun challenge en cours.');
        $actif = $request->boolean('ambassadeur');
        if ($actif) $request->validate(['charte' => 'accepted'], ['charte.accepted' => 'Cochez la case pour confirmer avoir lu les règles du volet ambassadeur.']);
        Participation::updateOrCreate(['challenge_id' => $c->id, 'user_id' => $request->user()->id],
            ['ambassadeur' => $actif, 'ambassadeur_le' => $actif ? now() : null]);
        Classement::oublier();
        return back()->with('success', $actif ? 'Vous participez au volet Ambassadeur ANPI. Merci !' : 'Vous ne participez plus au volet ambassadeur. Vos points déjà validés sont conservés.');
    }

    /** Déclaration d'une action sur les réseaux sociaux, vérifiée par la commission avant attribution des points. */
    public function declarer(Request $request)
    {
        abort_unless($request->user()->can('read:challenge'), 403);
        $c = Challenge::courant() ?? abort(422, 'Aucun challenge en cours.');
        $u = $request->user();
        abort_unless(Participation::where('challenge_id', $c->id)->where('user_id', $u->id)->where('ambassadeur', true)->exists(), 403, 'Inscrivez-vous d\'abord au volet ambassadeur.');
        $externes = array_keys($c->actionsDuParcours('externe'));
        $d = $request->validate([
            'action' => 'required|in:'.implode(',', $externes),
            'reseau' => 'required_unless:action,suggestion|nullable|in:'.implode(',', array_keys(Declaration::RESEAUX)),
            'lien' => 'required_unless:action,suggestion|nullable|url:http,https|max:500',
            'texte' => 'required_if:action,partage,suggestion|nullable|string|max:2000',
            'mission_id' => 'required_if:action,campagne|nullable|integer',
            'fait_le' => 'required|date|before_or_equal:today|after_or_equal:'.max($c->debut->toDateString(), today()->subDays(14)->toDateString()),
            'preuve' => ['nullable', ...\App\Support\Fichiers::regles('image', 4096)],
        ], [
            'lien.required_unless' => 'Collez le lien de la publication (ou de votre partage).',
            'reseau.required_unless' => 'Indiquez le réseau social.',
            'texte.required_if' => 'Indiquez le texte personnel accompagnant le partage, ou décrivez votre suggestion.',
            'mission_id.required_if' => 'Choisissez la campagne concernée.',
            'fait_le.after_or_equal' => 'Les actions se déclarent dans les 14 jours, et pas avant le début du challenge.',
        ]);
        if (!empty($d['mission_id'])) {
            abort_unless(Mission::where('challenge_id', $c->id)->where('parcours', 'externe')->whereKey($d['mission_id'])->exists(), 422, 'Campagne inconnue.');
        }
        if (!empty($d['lien']) && Declaration::where('user_id', $u->id)->where('action', $d['action'])->where('lien', $d['lien'])->where('statut', '!=', 'refusee')->exists()) {
            return back()->withInput()->with('error', 'Cette action a déjà été déclarée (même lien).');
        }
        $preuve = $request->hasFile('preuve') ? $request->file('preuve')->store('challenge/preuves', 'local') : null;
        $decl = Declaration::create($d + ['challenge_id' => $c->id, 'user_id' => $u->id, 'preuve_path' => $preuve, 'statut' => 'en_attente']);
        Notifier::envoyer(User::permission('validate:challenge')->where('statut', 1)->pluck('id')->reject(fn($id) => $id === $u->id), 'validations', [
            'titre' => 'Action ambassadeur à vérifier', 'corps' => trim($u->prenoms.' '.$u->name).' : '.($c->action($decl->action)['libelle'] ?? $decl->action).'.',
            'url' => route('challenge.gestion.declarations'), 'tag' => 'challenge-declaration-'.$decl->id,
        ]);
        return back()->with('success', 'Action déclarée : la commission la vérifiera avant d\'attribuer les points.');
    }

    public function annulerDeclaration(Request $request, Declaration $declaration)
    {
        abort_unless($declaration->user_id === $request->user()->id && $declaration->statut === 'en_attente', 403);
        if ($declaration->preuve_path) Storage::disk('local')->delete($declaration->preuve_path);
        $declaration->delete();
        return back()->with('success', 'Déclaration retirée.');
    }

    /** Capture jointe à une déclaration : l'agent et la commission seulement. */
    public function preuve(Request $request, Declaration $declaration)
    {
        abort_unless($declaration->user_id === $request->user()->id || $request->user()->can('validate:challenge'), 403);
        abort_unless($declaration->preuve_path && Storage::disk('local')->exists($declaration->preuve_path), 404);
        return Storage::disk('local')->response($declaration->preuve_path);
    }

    /** Contestation du palmarès provisoire (délai en jours ouvrés). */
    public function contester(Request $request, Palmares $palmares)
    {
        abort_unless($request->user()->can('read:challenge'), 403);
        abort_unless($palmares->contestable(), 422, 'Le délai de contestation de ce palmarès est passé.');
        $d = $request->validate(['message' => 'required|string|min:10|max:2000'], ['message.min' => 'Expliquez en quelques mots ce qui vous paraît inexact.']);
        if (Contestation::where('palmares_id', $palmares->id)->where('user_id', $request->user()->id)->where('statut', 'ouverte')->exists()) {
            return back()->with('error', 'Vous avez déjà une contestation en cours d\'examen pour ce mois.');
        }
        $ct = Contestation::create(['palmares_id' => $palmares->id, 'user_id' => $request->user()->id, 'message' => $d['message']]);
        Notifier::envoyer(User::permission('validate:challenge')->where('statut', 1)->pluck('id'), 'validations', [
            'titre' => 'Contestation du palmarès', 'corps' => trim($request->user()->prenoms.' '.$request->user()->name).' conteste le palmarès de '.ServicePalmares::nomMois($palmares->periode).'.',
            'url' => route('challenge.gestion.palmares', ['mois' => $palmares->periode]), 'tag' => 'challenge-contestation-'.$ct->id,
        ]);
        return back()->with('success', 'Contestation envoyée à la commission de validation.');
    }

    /** Règlement : barème généré depuis le paramétrage, et texte de l'équipe d'animation. */
    public function reglement()
    {
        abort_unless(auth()->user()->can('read:challenge'), 403);
        $c = Challenge::affiche();
        if (!$c) return view('challenge.aucun');
        return view('challenge.reglement', compact('c'));
    }
}
