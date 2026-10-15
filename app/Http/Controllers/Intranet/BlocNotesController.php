<?php

namespace App\Http\Controllers\Intranet;

use App\Http\Controllers\Controller;
use App\Models\Intranet\Note;
use App\Models\Intranet\NoteDossier;
use App\Support\HtmlSur;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * Bloc-notes personnel (Agenda) : notes privées rangées en dossiers, enregistrement automatique,
 * corbeille propre au bloc-notes. Chaque utilisateur ne voit et ne modifie que ses notes.
 */
class BlocNotesController extends Controller
{
    public const MAX_NOTES = 2000;

    public function index(Request $request)
    {
        $user = $request->user();
        return view('intranet.bloc-notes.index', [
            'notes'    => Note::where('user_id', $user->id)->orderByDesc('epinglee')->orderByDesc('updated_at')->get()->map(fn($n) => $this->serialiser($n))->values(),
            'corbeille'=> Note::onlyTrashed()->where('user_id', $user->id)->orderByDesc('deleted_at')->get()->map(fn($n) => $this->serialiser($n))->values(),
            'dossiers' => NoteDossier::where('user_id', $user->id)->orderBy('ordre')->orderBy('nom')->get(['id', 'nom']),
        ]);
    }

    // ── Notes ──────────────────────────────────────────────

    public function store(Request $request)
    {
        $user = $request->user();
        abort_if(Note::withTrashed()->where('user_id', $user->id)->count() >= self::MAX_NOTES, 422, 'Nombre maximum de notes atteint : videz la corbeille.');
        $data = $this->valider($request);
        $note = Note::create([...$this->attributs($data, $user->id), 'user_id' => $user->id]);
        return response()->json(['note' => $this->serialiser($note)], 201);
    }

    public function update(Request $request, Note $note)
    {
        $this->proprietaire($request, $note);
        $note->update($this->attributs($this->valider($request), $request->user()->id, $note));
        return response()->json(['note' => $this->serialiser($note->fresh())]);
    }

    /** Suppression : vers la corbeille du bloc-notes. */
    public function destroy(Request $request, Note $note)
    {
        $this->proprietaire($request, $note);
        $note->delete();
        return response()->json(['note' => $this->serialiser($note)]);
    }

    public function restaurer(Request $request, int $id)
    {
        $note = Note::onlyTrashed()->where('user_id', $request->user()->id)->findOrFail($id);
        $note->restore();
        return response()->json(['note' => $this->serialiser($note)]);
    }

    public function effacer(Request $request, int $id)
    {
        Note::onlyTrashed()->where('user_id', $request->user()->id)->findOrFail($id)->forceDelete();
        return response()->json(['ok' => true]);
    }

    public function viderCorbeille(Request $request)
    {
        $n = Note::onlyTrashed()->where('user_id', $request->user()->id)->forceDelete();
        return response()->json(['ok' => true, 'supprimees' => $n]);
    }

    // ── Dossiers ───────────────────────────────────────────

    public function storeDossier(Request $request)
    {
        $user = $request->user();
        $data = $request->validate(['nom' => 'required|string|max:80']);
        abort_if(NoteDossier::where('user_id', $user->id)->count() >= 100, 422, 'Nombre maximum de dossiers atteint.');
        $d = NoteDossier::create(['user_id' => $user->id, 'nom' => trim($data['nom']), 'ordre' => (int) NoteDossier::where('user_id', $user->id)->max('ordre') + 1]);
        return response()->json(['dossier' => ['id' => $d->id, 'nom' => $d->nom]], 201);
    }

    public function updateDossier(Request $request, NoteDossier $dossier)
    {
        abort_unless($dossier->user_id === $request->user()->id, 404);
        $dossier->update(['nom' => trim($request->validate(['nom' => 'required|string|max:80'])['nom'])]);
        return response()->json(['dossier' => ['id' => $dossier->id, 'nom' => $dossier->nom]]);
    }

    /** Supprime le dossier ; ses notes restent, sans dossier. */
    public function destroyDossier(Request $request, NoteDossier $dossier)
    {
        abort_unless($dossier->user_id === $request->user()->id, 404);
        Note::withTrashed()->where('dossier_id', $dossier->id)->update(['dossier_id' => null]);
        $dossier->delete();
        return response()->json(['ok' => true]);
    }

    // ── Outils ─────────────────────────────────────────────

    private function valider(Request $request): array
    {
        return $request->validate([
            'titre'      => 'nullable|string|max:200',
            'contenu'    => 'nullable|string|max:200000',
            'couleur'    => ['nullable', Rule::in(array_keys(Note::COULEURS))],
            'epinglee'   => 'nullable|boolean',
            'dossier_id' => 'nullable|integer',
        ]);
    }

    private function attributs(array $data, int $userId, ?Note $note = null): array
    {
        $a = [];
        foreach (['titre', 'couleur', 'epinglee'] as $c) if (array_key_exists($c, $data)) $a[$c] = $data[$c];
        if (array_key_exists('titre', $a)) $a['titre'] = trim((string) $a['titre']) ?: null;
        if (array_key_exists('contenu', $data)) $a['contenu'] = HtmlSur::nettoyer((string) $data['contenu']) ?: null;
        if (array_key_exists('dossier_id', $data)) {
            $a['dossier_id'] = $data['dossier_id'] && NoteDossier::where('user_id', $userId)->whereKey($data['dossier_id'])->exists() ? (int) $data['dossier_id'] : null;
        }
        if (!$note) $a += ['couleur' => 'jaune', 'epinglee' => false];
        return $a;
    }

    private function proprietaire(Request $request, Note $note): void
    {
        abort_unless($note->user_id === $request->user()->id, 404);
    }

    private function serialiser(Note $n): array
    {
        $texte = trim(preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags(str_replace(['</p>', '</li>', '<br>'], ' ', (string) $n->contenu)))));
        return [
            'id'         => $n->id,
            'titre'      => $n->titre,
            'contenu'    => $n->contenu,
            'extrait'    => Str::limit($texte, 140),
            'texte'      => mb_strtolower(($n->titre ?? '').' '.$texte), // recherche côté navigateur
            'couleur'    => $n->couleur,
            'epinglee'   => $n->epinglee,
            'dossier_id' => $n->dossier_id,
            'modifiee'   => $n->updated_at?->toIso8601String(),
            'supprimee'  => $n->deleted_at?->toIso8601String(),
        ];
    }
}
