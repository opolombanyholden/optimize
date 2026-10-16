<?php

namespace App\Http\Controllers\Intranet;

use App\Http\Controllers\Controller;
use App\Models\Intranet\Note;
use App\Models\Intranet\NoteAudio;
use App\Models\Intranet\NoteDossier;
use App\Support\HtmlSur;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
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
            'notes'    => Note::with('audios')->where('user_id', $user->id)->orderByDesc('epinglee')->orderByDesc('updated_at')->get()->map(fn($n) => $this->serialiser($n))->values(),
            'corbeille'=> Note::onlyTrashed()->with('audios')->where('user_id', $user->id)->orderByDesc('deleted_at')->get()->map(fn($n) => $this->serialiser($n))->values(),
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
        // Une par une : les fichiers audio sont effacés avec chaque note
        $notes = Note::onlyTrashed()->where('user_id', $request->user()->id)->get();
        $notes->each->forceDelete();
        return response()->json(['ok' => true, 'supprimees' => $notes->count()]);
    }

    // ── Enregistrements audio des discussions ──────────────

    public const AUDIO_MAX_KO = 20480; // 20 Mo (environ 1 h 20 en Opus 32 kb/s)

    public function storeAudio(Request $request, Note $note)
    {
        $this->proprietaire($request, $note);
        $request->validate([
            'audio' => ['required', 'file', 'max:'.self::AUDIO_MAX_KO, 'mimetypes:audio/webm,audio/ogg,audio/mp4,audio/mpeg,audio/x-m4a,audio/wav,video/webm,video/mp4,application/octet-stream'],
            'duree' => 'nullable|integer|min:0|max:86400',
        ]);
        abort_if($note->audios()->count() >= 50, 422, 'Nombre maximum d\'enregistrements atteint pour cette note.');
        $f = $request->file('audio');
        $mime = str_starts_with((string) $f->getMimeType(), 'video/') ? str_replace('video/', 'audio/', $f->getMimeType()) : ($f->getMimeType() ?: 'audio/webm');
        $ext = ['audio/webm' => 'webm', 'audio/ogg' => 'ogg', 'audio/mp4' => 'm4a', 'audio/x-m4a' => 'm4a', 'audio/mpeg' => 'mp3', 'audio/wav' => 'wav'][$mime] ?? 'webm';
        $chemin = $f->storeAs('bloc-notes/'.$note->user_id, Str::uuid().'.'.$ext, 'local');
        $audio = $note->audios()->create(['chemin' => $chemin, 'mime' => $mime, 'taille' => $f->getSize(), 'duree' => $request->input('duree')]);
        $note->touch();
        return response()->json(['audio' => $this->audioVue($audio), 'note' => $this->serialiser($note->fresh())], 201);
    }

    /**
     * Ajoute une transcription à la fin d'une note (quand elle n'est plus ouverte dans l'éditeur :
     * la transcription locale peut se terminer après que l'utilisateur a changé de note).
     */
    public function ajouterTranscription(Request $request, Note $note)
    {
        $this->proprietaire($request, $note);
        $data = $request->validate([
            'entete'   => 'nullable|string|max:200',
            'lignes'   => 'required|array|min:1|max:5000',
            'lignes.*' => 'string|max:2000',
        ]);
        $html = (!empty($data['entete']) ? '<p><strong>'.e($data['entete']).'</strong></p>' : '')
            .implode('', array_map(fn($l) => '<p>'.e($l).'</p>', $data['lignes']));
        $note->update(['contenu' => HtmlSur::nettoyer((string) $note->contenu.$html)]);
        return response()->json(['note' => $this->serialiser($note->fresh())]);
    }

    /** Lecture (avec reprise / avance rapide) — propriétaire uniquement. */
    public function audio(Request $request, NoteAudio $audio)
    {
        abort_unless($audio->note && $audio->note->user_id === $request->user()->id, 404);
        abort_unless(Storage::disk('local')->exists($audio->chemin), 404);
        return response()->file(Storage::disk('local')->path($audio->chemin), [
            'Content-Type' => $audio->mime, 'Cache-Control' => 'private, max-age=3600',
            'Content-Disposition' => 'inline; filename="discussion-'.$audio->created_at->format('Y-m-d-His').'.'.pathinfo($audio->chemin, PATHINFO_EXTENSION).'"',
        ]);
    }

    public function destroyAudio(Request $request, NoteAudio $audio)
    {
        abort_unless($audio->note && $audio->note->user_id === $request->user()->id, 404);
        $note = $audio->note;
        $audio->delete();
        return response()->json(['note' => $this->serialiser($note->fresh())]);
    }

    private function audioVue(NoteAudio $a): array
    {
        return ['id' => $a->id, 'url' => route('intranet.bloc-notes.audios.show', $a), 'duree' => $a->duree, 'taille' => $a->taille, 'cree' => $a->created_at->toIso8601String()];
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
            'audios'     => $n->audios->map(fn($a) => $this->audioVue($a))->values(),
        ];
    }
}
