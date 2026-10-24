<?php

namespace App\Http\Controllers\Challenge;

use App\Http\Controllers\Controller;
use App\Models\Challenge\Challenge;
use App\Models\Challenge\Contestation;
use App\Models\Challenge\Declaration;
use App\Models\Challenge\Mission;
use App\Models\Challenge\Palmares;
use App\Models\Challenge\Point;
use App\Models\User;
use App\Services\Challenge\Classement;
use App\Services\Challenge\Palmares as ServicePalmares;
use App\Services\Challenge\Points;
use App\Services\Notifier;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Pilotage du challenge : tableau de bord d'adoption, paramétrage (barème, prix, règles), missions,
 * vérification des déclarations ambassadeur, corrections documentées, palmarès et contestations, export.
 * Animation : update:challenge — commission de validation : validate:challenge — export : export:challenge.
 */
class GestionController extends Controller
{
    private function droit(Request $r, string ...$perms): void
    {
        abort_unless(collect($perms)->contains(fn($p) => $r->user()->can($p)), 403);
    }

    private function challenge(): Challenge
    {
        return Challenge::affiche() ?? abort(404, 'Aucun challenge : créez-le dans Paramètres.');
    }

    /** Tableau de bord : indicateurs du document de cadrage (adoption, activité, participation, contributions). */
    public function index(Request $request)
    {
        $this->droit($request, 'update:challenge', 'validate:challenge', 'export:challenge');
        $c = Challenge::affiche();
        if (!$c) return redirect()->route('challenge.gestion.parametres');
        $lundi = Challenge::semaine(today());
        $eligibles = User::query()->withoutGlobalScopes()->where('statut', 1)->count();
        $actives = DB::table('journal_connexions')->join('users', 'users.id', '=', 'journal_connexions.user_id')->where('users.statut', 1)->distinct()->count('journal_connexions.user_id');
        $actifsSemaine = DB::table('activites_jours')->where('jour', '>=', $lundi->toDateString())->where('pages', '>', 0)->distinct()->count('user_id');
        $actions = DB::table('challenge_points')->where('challenge_id', $c->id)->where('semaine', $lundi->toDateString())->where('action', '!=', 'connexion')
            ->groupBy('user_id')->havingRaw('count(*) >= 3')->select('user_id')->get()->count();
        $ambassadeurs = DB::table('challenge_participations')->where('challenge_id', $c->id)->where('ambassadeur', true)->count();
        $pct = fn($n) => $eligibles ? round($n / $eligibles * 100) : 0;
        $kpi = [
            ['Comptes activés', $actives, $pct($actives), '90 % à J+7, 95 % à J+30', 'fa-user-check'],
            ['Actifs cette semaine', $actifsSemaine, $pct($actifsSemaine), '75 % à J+7, 80 % à J+30', 'fa-signal'],
            ['≥ 3 actions utiles (semaine)', $actions, $pct($actions), '60 % à J+7, 65 % à J+30', 'fa-list-check'],
            ['Volet ambassadeur', $ambassadeurs, $pct($ambassadeurs), '40 % à J+7, 50 % à J+30', 'fa-bullhorn'],
        ];
        // Activité par semaine du challenge (points retenus avant plafonds, par parcours)
        $parSemaine = DB::table('challenge_points')->where('challenge_id', $c->id)->groupBy('semaine', 'parcours')
            ->selectRaw('semaine, parcours, count(distinct user_id) as agents, count(*) as actions')->orderBy('semaine')->get()->groupBy('semaine');
        $parAction = DB::table('challenge_points')->where('challenge_id', $c->id)->where('semaine', $lundi->toDateString())->groupBy('action')
            ->selectRaw('action, count(*) as n, count(distinct user_id) as agents')->pluck('n', 'action');
        $enAttente = Declaration::where('challenge_id', $c->id)->where('statut', 'en_attente')->count();
        $contestations = Contestation::whereHas('palmares', fn($q) => $q->where('challenge_id', $c->id))->where('statut', 'ouverte')->count();
        $idees = DB::table('idees')->whereNull('deleted_at')->where('created_at', '>=', $c->debut)->selectRaw("count(*) as n, count(*) filter (where statut in ('validee','realisee')) as retenues")->first();
        $services = ServicePalmares::parEntite(Classement::mois($c, Challenge::periodeDe(today())));
        $palmares = Palmares::where('challenge_id', $c->id)->orderBy('periode')->get()->keyBy('periode');
        return view('challenge.gestion.index', compact('c', 'kpi', 'eligibles', 'parSemaine', 'parAction', 'enAttente', 'contestations', 'idees', 'services', 'palmares', 'lundi'));
    }

    public function parametres(Request $request)
    {
        $this->droit($request, 'update:challenge');
        $c = Challenge::affiche();
        return view('challenge.gestion.parametres', compact('c'));
    }

    public function enregistrerParametres(Request $request)
    {
        $this->droit($request, 'update:challenge');
        $c = Challenge::affiche();
        $actions = array_keys(config('challenge.bareme'));
        $d = $request->validate([
            'nom' => 'required|string|max:120', 'signature' => 'nullable|string|max:160',
            'debut' => 'required|date', 'fin' => 'required|date|after:debut', 'actif' => 'nullable|boolean',
            'cagnotte' => 'required|integer|min:0|max:100000000',
            'plafond_interne' => 'required|integer|min:0|max:1000', 'plafond_externe' => 'required|integer|min:0|max:1000',
            'bareme' => 'required|array', 'bareme.*.points' => 'required|integer|min:0|max:100', 'bareme.*.plafond' => 'required|integer|min:0|max:500',
            'prix' => 'required|array', 'prix.*.montant' => 'required|integer|min:0|max:10000000',
            'pages_consultation_utile' => 'required|integer|min:1|max:50', 'tirage_points_internes' => 'required|integer|min:0|max:1000',
            'tirage_semaines' => 'required|integer|min:1|max:5', 'contestation_jours_ouvres' => 'required|integer|min:0|max:15',
            'reglement' => 'nullable|string|max:50000',
        ]);
        $bareme = $c?->bareme ?? config('challenge.bareme');
        foreach ($actions as $a) {
            $bareme[$a] = ($bareme[$a] ?? config("challenge.bareme.$a"));
            if (isset($d['bareme'][$a])) { $bareme[$a]['points'] = (int) $d['bareme'][$a]['points']; $bareme[$a]['plafond'] = (int) $d['bareme'][$a]['plafond']; }
        }
        $prix = $c?->prix ?? config('challenge.prix');
        foreach ($prix as $i => $p) if (isset($d['prix'][$p['code']])) $prix[$i]['montant'] = (int) $d['prix'][$p['code']]['montant'];
        $valeurs = [
            'nom' => $d['nom'], 'signature' => $d['signature'], 'debut' => $d['debut'], 'fin' => $d['fin'], 'actif' => $request->boolean('actif', true),
            'cagnotte' => $d['cagnotte'], 'bareme' => $bareme, 'prix' => $prix, 'reglement' => $d['reglement'] ?? null,
            'regles' => ['plafonds' => ['interne' => (int) $d['plafond_interne'], 'externe' => (int) $d['plafond_externe']]]
                + collect($d)->only(['pages_consultation_utile', 'tirage_points_internes', 'tirage_semaines', 'contestation_jours_ouvres'])->map(fn($v) => (int) $v)->all(),
        ];
        if ($c) $c->update($valeurs); else $c = Challenge::create($valeurs + ['created_by' => $request->user()->id]);
        Classement::oublier();
        return redirect()->route('challenge.gestion.parametres')->with('success', 'Paramètres du challenge enregistrés.');
    }

    // ── Missions ──

    public function missions(Request $request)
    {
        $this->droit($request, 'update:challenge');
        $c = $this->challenge();
        $missions = Mission::where('challenge_id', $c->id)->orderByDesc('debut')->orderBy('parcours')->get();
        return view('challenge.gestion.missions', compact('c', 'missions'));
    }

    public function enregistrerMission(Request $request, ?Mission $mission = null)
    {
        $this->droit($request, 'update:challenge');
        $c = $this->challenge();
        $d = $request->validate([
            'titre' => 'required|string|max:255', 'description' => 'nullable|string|max:3000', 'parcours' => 'required|in:interne,externe',
            'action' => 'nullable|in:'.implode(',', array_keys($c->bareme)), 'lien' => 'nullable|string|max:500',
            'debut' => 'required|date', 'fin' => 'required|date|after_or_equal:debut',
        ]);
        if (!empty($d['lien']) && !preg_match('#^(https?://|/(?!/))#', $d['lien'])) return back()->withInput()->with('error', 'Le lien doit commencer par https:// ou par / (page de la plateforme).');
        if ($mission?->exists) { abort_unless($mission->challenge_id === $c->id, 404); $mission->update($d); }
        else Mission::create($d + ['challenge_id' => $c->id, 'created_by' => $request->user()->id]);
        return back()->with('success', 'Mission enregistrée.');
    }

    /** Publie une mission et prévient tout le personnel (rythme : chaque lundi). */
    public function publierMission(Request $request, Mission $mission)
    {
        $this->droit($request, 'update:challenge');
        $premiere = !$mission->publiee_le;
        $mission->update(['publiee_le' => $mission->publiee_le ?? now()]);
        if ($premiere) {
            Notifier::envoyer(User::query()->withoutGlobalScopes()->where('statut', 1)->pluck('id'), 'contenus', [
                'titre' => ($mission->parcours === 'externe' ? 'Mission ambassadeur : ' : 'Mission de la semaine : ').$mission->titre,
                'corps' => \Illuminate\Support\Str::limit((string) $mission->description, 140) ?: 'Jusqu\'au '.$mission->fin->translatedFormat('l j F').'.',
                'url' => route('challenge.moi'), 'icone' => 'fa-flag-checkered', 'systeme' => true, 'tag' => 'challenge-mission-'.$mission->id,
            ]);
        }
        return back()->with('success', 'Mission publiée : le personnel a été prévenu.');
    }

    public function supprimerMission(Request $request, Mission $mission)
    {
        $this->droit($request, 'update:challenge');
        $mission->delete();
        return back()->with('success', 'Mission supprimée.');
    }

    // ── Déclarations ambassadeur ──

    public function declarations(Request $request)
    {
        $this->droit($request, 'validate:challenge');
        $c = $this->challenge();
        $statut = in_array($request->query('statut'), array_keys(Declaration::STATUTS), true) ? $request->query('statut') : 'en_attente';
        $declarations = Declaration::with('user:id,name,prenoms', 'mission:id,titre', 'traitePar:id,name,prenoms')->where('challenge_id', $c->id)
            ->where('statut', $statut)->orderBy('fait_le')->paginate(25)->withQueryString();
        $compteurs = Declaration::where('challenge_id', $c->id)->groupBy('statut')->selectRaw('statut, count(*) n')->pluck('n', 'statut');
        return view('challenge.gestion.declarations', compact('c', 'declarations', 'statut', 'compteurs'));
    }

    public function validerDeclaration(Request $request, Declaration $declaration)
    {
        $this->droit($request, 'validate:challenge');
        abort_if($declaration->user_id === $request->user()->id, 403, 'Une déclaration ne peut pas être validée par son auteur.');
        abort_unless($declaration->statut === 'en_attente', 422, 'Déclaration déjà traitée.');
        $declaration->update(['statut' => 'validee', 'traite_par' => $request->user()->id, 'traite_le' => now(), 'motif' => null]);
        Points::noter($declaration->user_id, $declaration->action, $declaration, null,
            ($declaration->challenge->action($declaration->action)['libelle'] ?? 'Action ambassadeur').($declaration->reseau ? ' ('.(Declaration::RESEAUX[$declaration->reseau] ?? $declaration->reseau).')' : ''),
            $declaration->fait_le);
        return back()->with('success', 'Déclaration validée : points attribués.');
    }

    public function refuserDeclaration(Request $request, Declaration $declaration)
    {
        $this->droit($request, 'validate:challenge');
        $d = $request->validate(['motif' => 'required|string|max:500'], ['motif.required' => 'Indiquez le motif du refus : il est communiqué à l\'agent.']);
        abort_if($declaration->statut === 'refusee', 422, 'Déclaration déjà refusée.');
        if ($declaration->statut === 'validee') Points::retirer($declaration->action, $declaration);
        $declaration->update(['statut' => 'refusee', 'motif' => $d['motif'], 'traite_par' => $request->user()->id, 'traite_le' => now()]);
        Notifier::envoyer([$declaration->user_id], 'validations', [
            'titre' => 'Action ambassadeur non retenue', 'corps' => $d['motif'], 'url' => route('challenge.moi'), 'systeme' => true,
        ]);
        return back()->with('success', 'Déclaration refusée ; l\'agent a été prévenu.');
    }

    // ── Corrections ──

    public function corrections(Request $request)
    {
        $this->droit($request, 'validate:challenge');
        $c = $this->challenge();
        $corrections = Point::with('user:id,name,prenoms', 'auteurCorrection:id,name,prenoms')->where('challenge_id', $c->id)->where('action', 'correction')->latest()->paginate(25);
        $agents = User::query()->withoutGlobalScopes()->where('statut', 1)->orderBy('prenoms')->get(['id', 'name', 'prenoms']);
        return view('challenge.gestion.corrections', compact('c', 'corrections', 'agents'));
    }

    public function corriger(Request $request)
    {
        $this->droit($request, 'validate:challenge');
        $c = $this->challenge();
        $d = $request->validate([
            'user_id' => 'required|integer|exists:users,id', 'parcours' => 'required|in:interne,externe',
            'points' => 'required|integer|between:-200,200|not_in:0', 'motif' => 'required|string|min:5|max:500',
            'jour' => 'required|date|after_or_equal:'.$c->debut->toDateString().'|before_or_equal:'.min($c->fin->toDateString(), today()->toDateString()),
        ], ['motif.required' => 'Toute correction doit être motivée (traçabilité).']);
        abort_if((int) $d['user_id'] === $request->user()->id, 403, 'Vous ne pouvez pas corriger votre propre score.');
        Points::corriger($c, (int) $d['user_id'], $d['parcours'], (int) $d['points'], $d['motif'], Carbon::parse($d['jour']), $request->user()->id);
        Notifier::envoyer([(int) $d['user_id']], 'contenus', [
            'titre' => 'Score du challenge corrigé ('.($d['points'] > 0 ? '+' : '').$d['points'].' pts)', 'corps' => $d['motif'],
            'url' => route('challenge.moi'), 'systeme' => true,
        ]);
        return back()->with('success', 'Correction enregistrée et communiquée à l\'agent.');
    }

    // ── Palmarès et contestations ──

    public function palmares(Request $request)
    {
        $this->droit($request, 'validate:challenge');
        $c = $this->challenge();
        $periodes = $c->mois();
        $periode = in_array($request->query('mois'), $periodes, true) ? $request->query('mois') : (in_array(Challenge::periodeDe(today()->subWeek()), $periodes, true) ? Challenge::periodeDe(today()->subWeek()) : $periodes[0]);
        $p = Palmares::with('contestations.user:id,name,prenoms')->where('challenge_id', $c->id)->where('periode', $periode)->first();
        [$apercu, $tirage] = $p ? [$p->lignes, $p->tirage] : ServicePalmares::calculer($c, $periode);
        $ids = collect($apercu)->pluck('user_id')->merge($tirage['eligibles'] ?? [])->filter()->unique();
        $users = User::query()->withoutGlobalScopes()->whereIn('id', $ids)->get(['id', 'name', 'prenoms'])->keyBy('id');
        $semaines = $c->semainesDuMois($periode);
        $termine = $semaines && end($semaines)->copy()->addDays(6)->lt(today());
        return view('challenge.gestion.palmares', compact('c', 'periodes', 'periode', 'p', 'apercu', 'tirage', 'users', 'termine'));
    }

    public function publierPalmares(Request $request)
    {
        $this->droit($request, 'validate:challenge');
        $c = $this->challenge();
        $periode = $request->validate(['periode' => 'required|in:'.implode(',', $c->mois())])['periode'];
        $p = ServicePalmares::publier($c, $periode);
        return redirect()->route('challenge.gestion.palmares', ['mois' => $periode])
            ->with('success', 'Palmarès provisoire publié ; contestations possibles jusqu\'au '.$p->contestation_jusqu_au->translatedFormat('j F à H\hi').'.');
    }

    public function traiterContestation(Request $request, Contestation $contestation)
    {
        $this->droit($request, 'validate:challenge');
        $d = $request->validate(['decision' => 'required|in:acceptee,rejetee', 'reponse' => 'required|string|max:2000']);
        abort_unless($contestation->statut === 'ouverte', 422, 'Contestation déjà traitée.');
        $contestation->update(['statut' => $d['decision'], 'reponse' => $d['reponse'], 'traite_par' => $request->user()->id, 'traite_le' => now()]);
        Notifier::envoyer([$contestation->user_id], 'validations', [
            'titre' => 'Votre contestation a été '.($d['decision'] === 'acceptee' ? 'acceptée' : 'rejetée'), 'corps' => $d['reponse'],
            'url' => route('challenge.index', ['mois' => $contestation->palmares->periode]), 'systeme' => true,
        ]);
        return back()->with('success', 'Contestation traitée. Si une correction de points s\'impose, enregistrez-la puis recalculez le palmarès.');
    }

    public function validerPalmares(Request $request, Palmares $palmares)
    {
        $this->droit($request, 'validate:challenge');
        ServicePalmares::valider($palmares, $request->user());
        return back()->with('success', 'Palmarès validé : les lauréats ont été prévenus et leurs dotations enregistrées.');
    }

    // ── Agents inéligibles aux récompenses ──

    /** Liste des inéligibles : absents des classements, prix, tirage et badges (fonctionne aussi sans challenge en cours). */
    public function ineligibles(Request $request)
    {
        $this->droit($request, 'update:challenge');
        $exclus = DB::table('classement_exclusions as x')->join('users as u', 'u.id', '=', 'x.user_id')->leftJoin('users as a', 'a.id', '=', 'x.created_by')
            ->orderBy('u.name')->get(['x.id', 'x.user_id', 'x.motif', 'x.created_at', 'u.name', 'u.prenoms', 'u.poste', 'u.statut', 'a.name as par_nom', 'a.prenoms as par_prenoms']);
        $agents = User::query()->withoutGlobalScopes()->where('statut', 1)->whereNotIn('id', $exclus->pluck('user_id'))->orderBy('name')->get(['id', 'name', 'prenoms', 'poste']);
        return view('challenge.gestion.ineligibles', compact('exclus', 'agents'));
    }

    public function ajouterIneligibles(Request $request)
    {
        $this->droit($request, 'update:challenge');
        $d = $request->validate([
            'users' => 'required|array|min:1|max:200', 'users.*' => 'integer|exists:users,id',
            'motif' => 'nullable|string|max:255',
        ], ['users.required' => 'Choisissez au moins un agent.']);
        $n = 0;
        foreach (array_unique(array_map('intval', $d['users'])) as $id) {
            $n += DB::table('classement_exclusions')->insertOrIgnore(['user_id' => $id, 'motif' => $d['motif'] ?? null, 'created_by' => $request->user()->id, 'created_at' => now(), 'updated_at' => now()]);
        }
        \App\Support\Ineligibles::oublier();
        return back()->with('success', $n.' agent'.($n > 1 ? 's' : '').' retiré'.($n > 1 ? 's' : '').' des classements et des récompenses.');
    }

    public function retirerIneligible(Request $request, int $exclusion)
    {
        $this->droit($request, 'update:challenge');
        $nom = DB::table('classement_exclusions as x')->join('users as u', 'u.id', '=', 'x.user_id')->where('x.id', $exclusion)->selectRaw("trim(coalesce(u.prenoms, '') || ' ' || u.name) as n")->value('n');
        abort_unless($nom, 404);
        DB::table('classement_exclusions')->where('id', $exclusion)->delete();
        \App\Support\Ineligibles::oublier();
        return back()->with('success', $nom.' figure de nouveau dans les classements.');
    }

    /** Export CSV des résultats d'un mois (Excel, séparateur point-virgule). */
    public function export(Request $request)
    {
        $this->droit($request, 'export:challenge', 'validate:challenge');
        $c = $this->challenge();
        $periode = in_array($request->query('mois'), $c->mois(), true) ? $request->query('mois') : Challenge::periodeDe(today());
        $cl = Classement::mois($c, $periode);
        $users = User::query()->withoutGlobalScopes()->whereIn('id', $cl->pluck('user_id'))->get(['id', 'name', 'prenoms', 'email'])->keyBy('id');
        $entites = DB::table('organisation_user as ou')->join('organisations as o', 'o.id', '=', 'ou.organisation_id')->whereNull('ou.date_depart')
            ->whereIn('ou.user_id', $cl->pluck('user_id'))->orderByDesc('ou.est_principal')->get(['ou.user_id', 'o.label'])->groupBy('user_id')->map(fn($g) => $g->first()->label);
        $p = Palmares::where('challenge_id', $c->id)->where('periode', $periode)->first();
        $prixDe = collect($p?->lignes ?? [])->filter(fn($l) => $l['user_id'])->mapWithKeys(fn($l) => [$l['user_id'] => $l['libelle'].' ('.$l['montant'].' FCFA)']);
        $nom = 'challenge-'.$periode.'.csv';
        return response()->streamDownload(function () use ($cl, $users, $entites, $prixDe) {
            $f = fopen('php://output', 'w');
            fwrite($f, "\xEF\xBB\xBF");
            fputcsv($f, ['Rang', 'Nom', 'Prénoms', 'Email', 'Entité', 'Interne', 'Ambassadeur', 'Total', 'Rang interne', 'Rang ambassadeur', 'Progression (pts de %)', 'Volet ambassadeur', 'Prix'], ';');
            foreach ($cl->sortBy('rang') as $l) {
                $u = $users[$l['user_id']] ?? null;
                fputcsv($f, [$l['rang'], $u?->name, $u?->prenoms, $u?->email, $entites[$l['user_id']] ?? '', $l['interne'], $l['externe'], $l['total'],
                    $l['rang_interne'], $l['rang_externe'], $l['progression'] !== null ? round($l['progression'] * 100) : '', $l['ambassadeur'] ? 'oui' : 'non', $prixDe[$l['user_id']] ?? ''], ';');
            }
            fclose($f);
        }, $nom, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
