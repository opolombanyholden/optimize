<?php

namespace App\Http\Controllers\Intranet;

use App\Http\Controllers\Controller;
use App\Models\Intranet\MailCompte;
use App\Models\Intranet\Newsletter;
use App\Models\User;
use App\Services\Mail\Diffusion;
use App\Services\Mail\EnvoiMail;
use App\Services\Mail\MailException;
use App\Services\Newsletter\Contenus;
use App\Services\Newsletter\Rendu;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\Mime\Address;

/**
 * Newsletters de l'intranet : rédaction par blocs (contenus de l'intranet ou éditeur),
 * aperçu, envoi via un compte Mail pro de l'auteur (lots en copie cachée), archive en ligne.
 */
class NewsletterController extends Controller
{
    public const LOT = 50;            // destinataires par message (copie cachée)
    public const MAX_DESTINATAIRES = 2000;
    public const JETON_TOUS = 'tous:0';

    public function index(Request $request)
    {
        $user = $request->user();
        $peutRediger = $user->can('create:newsletter') || $user->can('update:newsletter') || $user->can('update:newsletter:propre');
        $brouillons = $peutRediger
            ? Newsletter::where('statut', 'brouillon')
                ->when(!$user->can('update:newsletter'), fn($q) => $q->where('created_by', $user->id))
                ->with('auteur:id,name,prenoms')->latest('updated_at')->get()
            : collect();

        return view('intranet.newsletters.index', [
            'publiees'    => Newsletter::publiees()->with('auteur:id,name,prenoms')->filtresAvances('newsletter')->latest('publiee_le')->paginate(12)->withQueryString(),
            'brouillons'  => $brouillons,
            'peutCreer'   => $user->can('create:newsletter'),
        ]);
    }

    public function show(Request $request, Newsletter $newsletter)
    {
        abort_unless($newsletter->estPubliee() || $this->peutModifier($request, $newsletter), 404);
        return view('intranet.newsletters.show', [
            'newsletter' => $newsletter,
            // Version figée à l'envoi (le contenu de l'intranet a pu changer depuis), sinon rendu courant
            'html'       => $newsletter->html_envoye ?: Rendu::html($this->meta($newsletter), $newsletter->blocs ?? [], 'web'),
            'peutModifier' => $this->peutModifier($request, $newsletter),
        ]);
    }

    public function create(Request $request)
    {
        // Nouvelle newsletter : prête à être rédigée directement dans l'éditeur visuel
        return $this->editeur($request, new Newsletter(['statut' => 'brouillon', 'blocs' => [['type' => 'texte', 'html' => '', 'pleine' => true]], 'destinataires' => [self::JETON_TOUS]]));
    }

    public function edit(Request $request, Newsletter $newsletter)
    {
        abort_unless($this->peutModifier($request, $newsletter), 403);
        return $this->editeur($request, $newsletter);
    }

    private function editeur(Request $request, Newsletter $newsletter)
    {
        $user = $request->user();
        return view('intranet.newsletters.edit', [
            'newsletter' => $newsletter,
            'comptes'    => MailCompte::where('user_id', $user->id)->orderBy('email')->get(),
            'sources'    => collect(Contenus::SOURCES)->map(fn($s, $k) => ['cle' => $k, 'libelle' => $s[2], 'icone' => $s[3]])->values(),
            'destinatairesOptions' => $this->optionsDestinataires($user, $newsletter->destinataires ?? []),
            'peutPublier' => $user->can('publish:newsletter') || ($user->can('publish:newsletter:propre') && (!$newsletter->exists || $newsletter->created_by === $user->id)),
        ]);
    }

    public function store(Request $request)
    {
        $data = $this->valider($request);
        $n = Newsletter::create([...$data, 'statut' => 'brouillon', 'created_by' => $request->user()->id]);
        return $this->apresEnregistrement($request, $n, 'Newsletter enregistrée.');
    }

    public function update(Request $request, Newsletter $newsletter)
    {
        abort_unless($this->peutModifier($request, $newsletter), 403);
        abort_if($newsletter->statut === 'envoyee', 422, 'Une newsletter envoyée ne peut plus être modifiée : dupliquez-la.');
        $newsletter->update($this->valider($request));
        return $this->apresEnregistrement($request, $newsletter, 'Newsletter enregistrée.');
    }

    private function apresEnregistrement(Request $request, Newsletter $n, string $message)
    {
        if ($request->wantsJson()) return response()->json(['id' => $n->id, 'url' => route('intranet.newsletters.edit', $n), 'message' => $message]);
        return redirect()->route('intranet.newsletters.edit', $n)->with('success', $message);
    }

    public function destroy(Request $request, Newsletter $newsletter)
    {
        abort_unless($this->peutModifier($request, $newsletter), 403);
        $newsletter->delete();
        return redirect()->route('intranet.newsletters.index')->with('success', 'Newsletter supprimée.');
    }

    public function dupliquer(Request $request, Newsletter $newsletter)
    {
        abort_unless($newsletter->estPubliee() || $this->peutModifier($request, $newsletter), 404);
        $copie = Newsletter::create([
            'titre' => Str::limit($newsletter->titre.' (copie)', 200, ''), 'sujet' => $newsletter->sujet, 'chapo' => $newsletter->chapo,
            'blocs' => $newsletter->blocs, 'destinataires' => $newsletter->destinataires, 'statut' => 'brouillon', 'created_by' => $request->user()->id,
        ]);
        return redirect()->route('intranet.newsletters.edit', $copie)->with('success', 'Copie créée : modifiez-la puis envoyez-la.');
    }

    /** Aperçu du rendu (iframe de l'éditeur) à partir du contenu en cours de saisie. */
    public function apercu(Request $request)
    {
        $data = $request->validate([
            'titre' => 'nullable|string|max:200', 'chapo' => 'nullable|string|max:300', 'numero' => 'nullable|integer',
            'blocs' => 'nullable|array|max:100', 'blocs.*' => 'array',
        ]);
        return response(Rendu::html($data, self::blocsValides($data['blocs'] ?? []), 'apercu'))
            ->header('Content-Type', 'text/html; charset=UTF-8')
            ->header('Content-Security-Policy', "default-src 'none'; img-src * data:; style-src 'unsafe-inline'");
    }

    public function contenus(Request $request)
    {
        $source = (string) $request->query('source', 'news');
        return response()->json(Contenus::chercher($source, trim((string) $request->query('q', '')), (int) min(30, max(1, (int) $request->query('limite', 20)))));
    }

    public function image(Request $request)
    {
        $request->validate(['image' => 'required|image|mimes:jpg,jpeg,png,gif,webp|max:5120']);
        $chemin = $request->file('image')->store('newsletters/'.now()->format('Y-m'), 'public');
        return response()->json(['chemin' => $chemin, 'url' => asset('storage/'.$chemin)]);
    }

    /** Nombre de destinataires (confirmation avant envoi). */
    public function compter(Request $request, Newsletter $newsletter)
    {
        abort_unless($this->peutModifier($request, $newsletter), 403);
        [$adresses, $erreurs] = $this->resoudre($request->user(), $newsletter->destinataires ?? []);
        return response()->json(['total' => count($adresses), 'erreurs' => $erreurs, 'lots' => (int) ceil(count($adresses) / self::LOT)]);
    }

    public function test(Request $request, Newsletter $newsletter)
    {
        $this->autoriserPublication($request, $newsletter);
        $compte = $this->compte($request, $newsletter);
        try {
            app(EnvoiMail::class, ['compte' => $compte])->envoyer([
                'a' => [new Address($request->user()->email, trim($request->user()->prenoms.' '.$request->user()->name))],
                'cc' => [], 'cci' => [],
                'sujet' => '[TEST] '.($newsletter->sujet ?: $newsletter->titre),
                'html' => Rendu::html($this->meta($newsletter), $newsletter->blocs ?? [], 'email'),
            ]);
        } catch (MailException $e) {
            return back()->with('error', 'Envoi du test impossible : '.$e->getMessage());
        }
        return back()->with('success', "Test envoyé à {$request->user()->email}.");
    }

    /** Publie dans l'archive de l'intranet sans envoyer de mail. */
    public function publier(Request $request, Newsletter $newsletter)
    {
        $this->autoriserPublication($request, $newsletter);
        if ($newsletter->statut === 'brouillon') {
            $newsletter->update(['statut' => 'publiee', 'publiee_le' => now(), 'numero' => $newsletter->numero ?? $this->prochainNumero()]);
        }
        return redirect()->route('intranet.newsletters.show', $newsletter)->with('success', 'Newsletter publiée dans l\'intranet.');
    }

    public function envoyer(Request $request, Newsletter $newsletter)
    {
        $this->autoriserPublication($request, $newsletter);
        abort_if($newsletter->statut === 'envoyee', 422, 'Cette newsletter a déjà été envoyée.');
        $compte = $this->compte($request, $newsletter);
        [$adresses, $erreurs] = $this->resoudre($request->user(), $newsletter->destinataires ?? []);
        if ($erreurs) return back()->with('error', implode(' ', $erreurs));
        if (!$adresses) return back()->with('error', 'Aucun destinataire avec une adresse email.');

        $numero = $newsletter->numero ?? $this->prochainNumero();
        $meta = [...$this->meta($newsletter), 'numero' => $numero, 'url' => route('intranet.newsletters.show', $newsletter)];
        $html = Rendu::html($meta, $newsletter->blocs ?? [], 'email');
        $expediteur = new Address($compte->email, $compte->expediteur);

        $envoyes = 0;
        foreach (array_chunk($adresses, self::LOT) as $i => $lot) {
            try {
                app(EnvoiMail::class, ['compte' => $compte])->envoyer([
                    'a' => [$expediteur], 'cc' => [], 'cci' => $lot,
                    'sujet' => $newsletter->sujet ?: $newsletter->titre, 'html' => $html,
                ]);
                $envoyes += count($lot);
            } catch (MailException $e) {
                if ($envoyes) $this->marquerEnvoyee($request, $newsletter, $numero, Rendu::html($meta, $newsletter->blocs ?? [], 'web'), $envoyes);
                return back()->with('error', "Envoi interrompu au lot ".($i + 1).' : '.$e->getMessage()
                    .($envoyes ? " {$envoyes} destinataire(s) ont déjà reçu la newsletter." : ''));
            }
        }
        $this->marquerEnvoyee($request, $newsletter, $numero, Rendu::html($meta, $newsletter->blocs ?? [], 'web'), $envoyes);

        return redirect()->route('intranet.newsletters.show', $newsletter)->with('success', "Newsletter envoyée à {$envoyes} destinataire(s).");
    }

    private function marquerEnvoyee(Request $request, Newsletter $n, int $numero, string $html, int $nb): void
    {
        $n->update([
            'statut' => 'envoyee', 'numero' => $numero, 'html_envoye' => $html, 'nb_destinataires' => $nb,
            'envoyee_le' => now(), 'envoyee_par' => $request->user()->id, 'publiee_le' => $n->publiee_le ?? now(),
        ]);
    }

    // ── Outils ──────────────────────────────────────────────

    private function valider(Request $request): array
    {
        $data = $request->validate([
            'titre'           => 'required|string|max:200',
            'sujet'           => 'nullable|string|max:255',
            'chapo'           => 'nullable|string|max:300',
            'compte_id'       => 'nullable|integer',
            'blocs'           => 'nullable|array|max:100',
            'blocs.*'         => 'array',
            'destinataires'   => 'nullable|array|max:200',
            'destinataires.*' => 'string|max:300',
        ]);
        if (!empty($data['compte_id']) && !MailCompte::where('user_id', $request->user()->id)->whereKey($data['compte_id'])->exists()) {
            $data['compte_id'] = null;
        }
        $data['blocs'] = self::blocsValides($data['blocs'] ?? []);
        $data['destinataires'] = array_values(array_unique(array_filter(array_map('trim', $data['destinataires'] ?? []))));
        return $data;
    }

    /** Ne garde que les blocs connus et leurs champs attendus. */
    public static function blocsValides(array $blocs): array
    {
        $champs = [
            'titre' => ['texte' => 300, 'niveau' => 1], 'texte' => ['html' => 300000, 'pleine' => 1],
            'image' => ['chemin' => 255, 'legende' => 300, 'lien' => 500], 'bouton' => ['libelle' => 100, 'url' => 500],
            'separateur' => [], 'intranet' => ['source' => 20, 'id' => 20, 'avec_image' => 1],
        ];
        $res = [];
        foreach ($blocs as $b) {
            $type = $b['type'] ?? null;
            if (!isset($champs[$type])) continue;
            $propre = ['type' => $type];
            foreach ($champs[$type] as $c => $max) {
                if (!array_key_exists($c, $b)) continue;
                $v = $b[$c];
                $propre[$c] = match ($c) {
                    'niveau' => (int) $v === 3 ? 3 : 2,
                    'id' => (int) $v,
                    'avec_image', 'pleine' => filter_var($v, FILTER_VALIDATE_BOOLEAN),
                    default => mb_substr((string) $v, 0, $max),
                };
            }
            $res[] = $propre;
        }
        return $res;
    }

    private function meta(Newsletter $n): array
    {
        return ['titre' => $n->titre, 'chapo' => $n->chapo, 'numero' => $n->numero,
                'date' => ($n->envoyee_le ?? $n->publiee_le)?->translatedFormat('j F Y'),
                'url' => $n->estPubliee() ? route('intranet.newsletters.show', $n) : null];
    }

    /** Destinataires : tous les collaborateurs, groupes (listes, entités, équipes) ou adresses. */
    private function resoudre(User $user, array $valeurs): array
    {
        $res = [];
        $erreurs = [];
        foreach ($valeurs as $v) {
            if ($v === self::JETON_TOUS) {
                foreach (User::actif()->where('email', '!=', '')->get(['email', 'name', 'prenoms']) as $u) {
                    $res[mb_strtolower($u->email)] ??= new Address($u->email, trim($u->prenoms.' '.$u->name));
                }
            } elseif (Diffusion::estJeton($v)) {
                $adr = Diffusion::adresses($v, $user);
                if ($adr === null) { $erreurs[] = 'Groupe non autorisé : '.Diffusion::libelle($v).'.'; continue; }
                foreach ($adr as $a) $res[mb_strtolower($a->getAddress())] ??= $a;
            } else {
                $email = preg_match('/<([^>]+)>/', $v, $m) ? trim($m[1]) : $v;
                if (filter_var($email, FILTER_VALIDATE_EMAIL)) $res[mb_strtolower($email)] ??= new Address($email);
                else $erreurs[] = "Adresse invalide : {$v}.";
            }
        }
        if (count($res) > self::MAX_DESTINATAIRES) $erreurs[] = 'Trop de destinataires ('.count($res).') : maximum '.self::MAX_DESTINATAIRES.'.';
        return [array_values($res), $erreurs];
    }

    private function optionsDestinataires(User $user, array $choisis): array
    {
        $options = collect([['valeur' => self::JETON_TOUS, 'nom' => 'Tous les collaborateurs', 'info' => User::actif()->count().' personne(s)', 'type' => 'tous', 'email' => '']])
            ->concat(Diffusion::groupes($user, '', 300));
        foreach ($choisis as $v) {
            if (!$options->contains('valeur', $v)) $options->push(['valeur' => $v, 'nom' => $v, 'info' => '', 'type' => 'adresse', 'email' => $v]);
        }
        return $options->values()->all();
    }

    private function compte(Request $request, Newsletter $n): MailCompte
    {
        $compte = MailCompte::where('user_id', $request->user()->id)->find($request->input('compte_id', $n->compte_id))
            ?? MailCompte::where('user_id', $request->user()->id)->orderByDesc('id')->first();
        if (!$compte) {
            abort(redirect()->route('intranet.newsletters.edit', $n)->with('error', 'Connectez d\'abord un compte Mail pro (Mon compte) pour envoyer la newsletter.'));
        }
        return $compte;
    }

    private function peutModifier(Request $request, Newsletter $n): bool
    {
        $u = $request->user();
        return $u->can('update:newsletter') || ($u->can('update:newsletter:propre') && $n->created_by === $u->id);
    }

    private function autoriserPublication(Request $request, Newsletter $n): void
    {
        $u = $request->user();
        abort_unless($u->can('publish:newsletter') || ($u->can('publish:newsletter:propre') && $n->created_by === $u->id), 403);
    }

    private function prochainNumero(): int
    {
        return (int) DB::table('intranet_newsletters')->max('numero') + 1;
    }
}
