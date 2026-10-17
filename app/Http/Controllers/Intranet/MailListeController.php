<?php

namespace App\Http\Controllers\Intranet;

use App\Http\Controllers\Controller;
use App\Models\Intranet\Contact;
use App\Models\Intranet\Groupe;
use App\Models\Intranet\MailListe;
use App\Models\Organisation;
use App\Models\User;
use App\Services\Mail\Diffusion;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/**
 * Listes de diffusion du Mail pro : chaque utilisateur crée les siennes (privées, partagées
 * ou publiques) et peut envoyer à toutes celles auxquelles il a accès.
 */
class MailListeController extends Controller
{
    public const MAX_MEMBRES = 300;

    public function index(Request $request)
    {
        $user = $request->user();
        $listes = MailListe::accessibles($user)->with('proprietaire:id,name,prenoms')->withCount('membres')->orderBy('nom')->get();

        return view('intranet.mails.listes.index', [
            'miennes'    => $listes->where('proprietaire_id', $user->id)->values(),
            'accessibles'=> $listes->where('proprietaire_id', '!=', $user->id)->values(),
            'entites'    => Diffusion::groupes($user, '', 200)->where('type', 'entite')->values(),
            'equipes'    => Diffusion::groupes($user, '', 200)->where('type', 'equipe')->values(),
        ]);
    }

    public function create(Request $request)
    {
        return $this->formulaire($request, new MailListe(['visibilite' => 'privee']));
    }

    public function edit(Request $request, MailListe $liste)
    {
        abort_unless(MailListe::accessibles($request->user())->whereKey($liste->id)->exists(), 404);
        return $this->formulaire($request, $liste->load('membres', 'acces', 'proprietaire'));
    }

    private function formulaire(Request $request, MailListe $liste)
    {
        $user = $request->user();
        return view('intranet.mails.listes.form', [
            'liste'      => $liste,
            'lectureSeule' => $liste->exists && !$liste->estModifiablePar($user),
            'membres'    => $liste->exists ? $liste->membres->map(fn($m) => [
                'valeur' => ($m->nom ? str_replace(['<', '>', ','], '', $m->nom).' ' : '').'<'.$m->email.'>',
                'nom' => $m->nom ?: $m->email, 'email' => $m->email, 'type' => $m->type === 'externe' ? 'externe' : ($m->type === 'contact' ? 'contact' : 'collaborateur'),
                'info' => ['collaborateur' => 'Collaborateur', 'contact' => 'Contact CRM', 'externe' => 'Adresse libre'][$m->type],
            ])->values() : collect(),
            'partages'   => $liste->exists ? $liste->acces->map(fn($a) => "{$a->type}:{$a->cible_id}")->values() : collect(),
            'ciblesPartage' => collect()
                ->concat(User::actif()->whereKeyNot($user->id)->orderBy('name')->get(['id', 'name', 'prenoms', 'poste'])
                    ->map(fn($u) => ['valeur' => "user:{$u->id}", 'nom' => trim("{$u->prenoms} {$u->name}"), 'info' => $u->poste ?: 'Collaborateur', 'type' => 'collaborateur']))
                ->concat(Organisation::actif()->with('type:id,label')->orderBy('label')->get(['id', 'label', 'typesorganisation_id'])
                    ->map(fn($s) => ['valeur' => "entite:{$s->id}", 'nom' => $s->label, 'info' => 'Entité · '.$s->type_entite_libelle, 'type' => 'entite']))
                ->concat(Groupe::orderBy('nom')->get(['id', 'nom'])
                    ->map(fn($g) => ['valeur' => "equipe:{$g->id}", 'nom' => $g->nom, 'info' => 'Équipe', 'type' => 'equipe']))
                ->values(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $this->valider($request);
        $liste = DB::transaction(function () use ($request, $data) {
            $liste = MailListe::create([...$this->champs($data), 'proprietaire_id' => $request->user()->id]);
            $this->synchroniser($liste, $data);
            return $liste;
        });
        return redirect()->route('intranet.mails.listes.index')->with('success', "Liste « {$liste->nom} » créée ({$liste->membres()->count()} membre(s)).");
    }

    public function update(Request $request, MailListe $liste)
    {
        abort_unless($liste->estModifiablePar($request->user()), 403);
        $data = $this->valider($request);
        DB::transaction(function () use ($liste, $data) {
            $liste->update($this->champs($data));
            $this->synchroniser($liste, $data);
        });
        return redirect()->route('intranet.mails.listes.index')->with('success', "Liste « {$liste->nom} » mise à jour ({$liste->membres()->count()} membre(s)).");
    }

    public function destroy(Request $request, MailListe $liste)
    {
        abort_unless($liste->estModifiablePar($request->user()), 403);
        $liste->delete();
        return redirect()->route('intranet.mails.listes.index')->with('success', "Liste « {$liste->nom} » supprimée.");
    }

    private function valider(Request $request): array
    {
        return $request->validate([
            'nom'         => 'required|string|max:150',
            'description' => 'nullable|string|max:500',
            'visibilite'  => ['required', Rule::in(array_keys(MailListe::VISIBILITES))],
            'membres'     => 'nullable|string|max:60000',
            'partages'    => 'nullable|array|max:500',
            'partages.*'  => ['string', 'regex:/^(user|entite|equipe):\d+$/'],
        ]);
    }

    private function champs(array $data): array
    {
        return ['nom' => trim($data['nom']), 'description' => $data['description'] ?? null, 'visibilite' => $data['visibilite']];
    }

    /** Membres (adresses saisies, reconnues comme collaborateur ou contact CRM) et partages. */
    private function synchroniser(MailListe $liste, array $data): void
    {
        $adresses = [];
        foreach (preg_split('/[,;\n]+/', (string) ($data['membres'] ?? '')) as $morceau) {
            $morceau = trim($morceau);
            if ($morceau === '') continue;
            $nom = '';
            $email = $morceau;
            if (preg_match('/^(.*)<([^>]+)>$/', $morceau, $m)) { $nom = trim($m[1], " \"'"); $email = trim($m[2]); }
            $email = mb_strtolower($email);
            if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                throw \Illuminate\Validation\ValidationException::withMessages(['membres' => "Adresse invalide : {$morceau}"]);
            }
            $adresses[$email] ??= $nom;
        }
        if (count($adresses) > self::MAX_MEMBRES) {
            throw \Illuminate\Validation\ValidationException::withMessages(['membres' => 'Maximum '.self::MAX_MEMBRES.' membres par liste.']);
        }

        $emails = array_keys($adresses);
        $users = User::whereIn(DB::raw('LOWER(email)'), $emails)->get(['id', 'email', 'name', 'prenoms'])->keyBy(fn($u) => mb_strtolower($u->email));
        $contacts = Contact::whereIn(DB::raw('LOWER(email)'), $emails)->get(['id', 'email', 'nom', 'prenoms'])->keyBy(fn($c) => mb_strtolower($c->email));

        $liste->membres()->whereNotIn('email', $emails ?: [''])->delete();
        foreach ($adresses as $email => $nom) {
            $u = $users[$email] ?? null;
            $c = $u ? null : ($contacts[$email] ?? null);
            $liste->membres()->updateOrCreate(['email' => $email], [
                'type'       => $u ? 'collaborateur' : ($c ? 'contact' : 'externe'),
                'user_id'    => $u?->id,
                'contact_id' => $c?->id,
                'nom'        => $u ? trim("{$u->prenoms} {$u->name}") : ($c ? trim("{$c->prenoms} {$c->nom}") : ($nom ?: null)),
            ]);
        }

        $liste->acces()->delete();
        if ($data['visibilite'] === 'partagee') {
            foreach (array_unique($data['partages'] ?? []) as $cible) {
                [$type, $id] = explode(':', $cible);
                $liste->acces()->create(['type' => $type, 'cible_id' => (int) $id]);
            }
        }
    }
}
