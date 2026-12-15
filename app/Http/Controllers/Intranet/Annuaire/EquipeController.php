<?php

namespace App\Http\Controllers\Intranet\Annuaire;

use App\Http\Controllers\Controller;
use App\Models\Intranet\Groupe;
use App\Models\Organisation;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

/**
 * Annuaire — Équipes.
 *  - Équipes formelles : les entités de l'organigramme (Système → Organisations), affichées ici en lecture.
 *  - Équipes de travail : créées ici, pérennes (comité, communauté…) ou ponctuelles (circonstance, avec période).
 */
class EquipeController extends Controller
{
    public function index()
    {
        $equipes = Groupe::with(['auteur:id,name,prenoms', 'membres' => fn($q) => $q->select('users.id', 'name', 'prenoms')->orderByPivot('role')->limit(200)])
            ->withCount('membres')
            ->orderBy('nom')
            ->get();

        // Équipes formelles : entités de l'organigramme, avec leurs collaborateurs rattachés
        $formelles = Organisation::actif()->with(['type:id,label', 'parent:id,label'])
            ->withCount(['membres' => fn($q) => $q->whereNull('organisation_user.date_depart')])
            ->ordonne()->get();

        return view('intranet.annuaire.equipes.index', compact('equipes', 'formelles'));
    }

    public function show(Groupe $equipe)
    {
        $equipe->load(['membres' => fn($q) => $q->with('entites:id,label')->orderByRaw("intranet_groupe_user.role = 'animateur' DESC")->orderBy('name'), 'auteur']);

        return view('intranet.annuaire.equipes.show', ['equipe' => $equipe] + $this->donneesSelecteur());
    }

    public function create(Request $request)
    {
        return view('intranet.annuaire.equipes.form', [
            'equipe' => new Groupe(['couleur' => '#7C3AED', 'nature' => $request->query('nature') === 'ponctuelle' ? 'ponctuelle' : 'perenne']),
            'membresInitiaux' => [['id' => $request->user()->id, 'role' => 'animateur']],
        ] + $this->donneesSelecteur());
    }

    public function edit(Groupe $equipe)
    {
        return view('intranet.annuaire.equipes.form', [
            'equipe' => $equipe,
            'membresInitiaux' => $equipe->membres->map(fn($m) => ['id' => $m->id, 'role' => $m->pivot->role ?: 'membre'])->values()->all(),
        ] + $this->donneesSelecteur());
    }

    public function store(Request $request)
    {
        $d = $this->periode($this->valider($request));
        $equipe = DB::transaction(function () use ($request, $d) {
            $equipe = Groupe::create(collect($d)->only(['nom', 'description', 'couleur', 'nature', 'date_debut', 'date_fin'])->all() + ['created_by' => $request->user()->id]);
            $this->images($request, $equipe);
            $equipe->membres()->sync($this->membres($d));
            return $equipe;
        });

        return redirect()->route('intranet.annuaire.equipes.show', $equipe)->with('success', 'Équipe « '.$equipe->nom.' » créée.');
    }

    public function update(Request $request, Groupe $equipe)
    {
        $d = $this->periode($this->valider($request));
        DB::transaction(function () use ($request, $d, $equipe) {
            $equipe->update(collect($d)->only(['nom', 'description', 'couleur', 'nature', 'date_debut', 'date_fin'])->all());
            $this->images($request, $equipe);
            if ($request->has('membres_envoyes')) $equipe->membres()->sync($this->membres($d));
        });

        return redirect()->route('intranet.annuaire.equipes.show', $equipe)->with('success', 'Équipe mise à jour.');
    }

    public function destroy(Groupe $equipe)
    {
        $equipe->delete();
        return redirect()->route('intranet.annuaire.equipes.index')->with('success', 'Équipe supprimée.');
    }

    /** Ajoute un ou plusieurs membres (sans retirer les autres). */
    public function attacherMembre(Request $request, Groupe $equipe)
    {
        $d = $request->validate([
            'membres'        => 'required|array|min:1|max:500',
            'membres.*.id'   => 'required|integer|exists:users,id',
            'membres.*.role' => ['nullable', Rule::in(array_keys(Groupe::ROLES))],
        ], ['membres.required' => 'Choisissez au moins un collaborateur.']);

        $avant = $equipe->membres()->count();
        $equipe->membres()->syncWithoutDetaching($this->membres($d));
        $ajoutes = $equipe->membres()->count() - $avant;

        return back()->with('success', $ajoutes > 0 ? $ajoutes.' membre'.($ajoutes > 1 ? 's' : '').' ajouté'.($ajoutes > 1 ? 's' : '').'.' : 'Rôles mis à jour.');
    }

    public function detacherMembre(Groupe $equipe, User $user)
    {
        $equipe->membres()->detach($user->id);
        return back()->with('success', 'Membre retiré.');
    }

    /** Change le rôle d'un membre (Membre ↔ Animateur). */
    public function roleMembre(Request $request, Groupe $equipe, User $user)
    {
        $role = $request->validate(['role' => ['required', Rule::in(array_keys(Groupe::ROLES))]])['role'];
        abort_unless($equipe->membres()->whereKey($user->id)->exists(), 404);
        $equipe->membres()->updateExistingPivot($user->id, ['role' => $role]);
        return back()->with('success', trim($user->prenoms.' '.$user->name).' est désormais '.mb_strtolower(Groupe::ROLES[$role]).'.');
    }

    // ── Outils ─────────────────────────────────────────────

    private function valider(Request $request): array
    {
        return $request->validate([
            'nom'                 => 'required|string|max:255',
            'description'         => ['nullable', 'string', \App\Support\TexteRiche::longueur(0, 2000)],
            'couleur'             => ['nullable', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'nature'              => ['required', Rule::in(array_keys(Groupe::NATURES))],
            'date_debut'          => 'nullable|date',
            'date_fin'            => 'nullable|date|after_or_equal:date_debut',
            'avatar'              => 'nullable|image|mimes:jpg,jpeg,png,webp|max:5120',
            'couverture'          => 'nullable|image|mimes:jpg,jpeg,png,webp|max:8192',
            'retirer_avatar'      => 'nullable|boolean',
            'retirer_couverture'  => 'nullable|boolean',
            'membres'             => 'nullable|array|max:500',
            'membres.*.id'        => 'required|integer|exists:users,id',
            'membres.*.role'      => ['nullable', Rule::in(array_keys(Groupe::ROLES))],
        ], [
            'avatar.image' => "L'image de profil doit être une image (JPG, PNG ou WebP).",
            'avatar.max' => "L'image de profil ne doit pas dépasser 5 Mo.",
            'couverture.image' => "L'image de couverture doit être une image (JPG, PNG ou WebP).",
            'couverture.max' => "L'image de couverture ne doit pas dépasser 8 Mo.",
            'date_fin.after_or_equal' => 'La date de fin doit suivre la date de début.',
        ]);
    }

    /** Une équipe pérenne n'a pas de période. */
    private function periode(array $d): array
    {
        if (($d['nature'] ?? 'perenne') !== 'ponctuelle') { $d['date_debut'] = null; $d['date_fin'] = null; }
        return $d;
    }

    /** [user_id => ['role' => …]] à partir de membres[i][id|role] (un rôle par personne, animateur prioritaire). */
    private function membres(array $d): array
    {
        $res = [];
        foreach ($d['membres'] ?? [] as $m) {
            $role = $m['role'] ?? 'membre';
            if (!isset($res[$m['id']]) || $role === 'animateur') $res[(int) $m['id']] = ['role' => $role];
        }
        return $res;
    }

    private function images(Request $request, Groupe $equipe): void
    {
        foreach (['avatar' => 'equipes/avatars', 'couverture' => 'equipes/couvertures'] as $champ => $dossier) {
            $ancien = $equipe->{$champ};
            if ($request->hasFile($champ)) $equipe->{$champ} = $request->file($champ)->store($dossier, 'public');
            elseif ($request->boolean('retirer_'.$champ)) $equipe->{$champ} = null;
            else continue;
            $equipe->save();
            if ($ancien && $ancien !== $equipe->{$champ}) Storage::disk('public')->delete($ancien);
        }
    }

    /** Collaborateurs et entités pour le sélecteur de membres. */
    private function donneesSelecteur(): array
    {
        $palette = ['#7C3AED', '#059669', '#D97706', '#0891B2', '#0D9488', '#4F46E5', '#DC2626', '#16A34A'];
        $users = User::actif()->with(['entites' => fn($q) => $q->select('organisations.id', 'label')])->orderBy('name')
            ->get(['id', 'name', 'prenoms', 'poste', 'email']);
        $collaborateurs = $users->map(function (User $u) use ($palette) {
            $p = $u->entites->firstWhere('pivot.est_principal', true) ?? $u->entites->first();
            return [
                'id' => $u->id, 'nom' => trim($u->prenoms.' '.$u->name), 'poste' => $u->poste, 'email' => $u->email,
                'entite' => $p?->label, 'entites' => $u->entites->pluck('id')->all(),
                'initiales' => mb_strtoupper(mb_substr($u->prenoms ?: $u->name, 0, 1).mb_substr($u->name, 0, 1)),
                'couleur' => $palette[$u->id % count($palette)],
            ];
        })->values();

        // Entités avec leurs membres actifs, sous-entités comprises
        $membresParEntite = DB::table('organisation_user')->whereNull('date_depart')->get(['organisation_id', 'user_id'])
            ->groupBy('organisation_id')->map(fn($l) => $l->pluck('user_id')->all());
        $actifs = $users->pluck('id')->flip();
        $entites = Organisation::actif()->ordonne()->get(['id', 'label', 'peres'])->map(function ($o) use ($membresParEntite, $actifs) {
            $ids = [];
            foreach (Organisation::idsAvecSousEntites($o->id) as $e) foreach ($membresParEntite[$e] ?? [] as $u) if (isset($actifs[$u])) $ids[$u] = true;
            return ['id' => $o->id, 'nom' => $o->label, 'membres' => array_keys($ids)];
        })->values();

        return ['collaborateurs' => $collaborateurs, 'entitesSelecteur' => $entites];
    }

    /** Crée le dossier de l'équipe dans Intranet › Ressources (s'il n'existe pas encore). */
    public function creerDossier(Groupe $equipe)
    {
        abort_unless(self::peutCreerDossier($equipe), 403);
        $d = \App\Services\DossiersGed::creerPourEquipe($equipe);
        return redirect()->route('intranet.ressources.index', ['dossier' => $d->id])->with('success', "Dossier de l'équipe « {$equipe->nom} » prêt.");
    }

    public static function peutCreerDossier(Groupe $g): bool
    {
        $u = auth()->user();
        return $u && ($u->can('create:ressource') || (int) $g->created_by === $u->id || $g->membres()->whereKey($u->id)->exists());
    }
}
