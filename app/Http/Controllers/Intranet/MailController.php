<?php

namespace App\Http\Controllers\Intranet;

use App\Http\Controllers\Controller;
use App\Models\Intranet\MailCompte;
use App\Services\Mail\BoiteMail;
use App\Services\Mail\CrmMail;
use App\Services\Mail\MailLiens;
use App\Models\Intranet\MailSuivi;
use App\Models\User;
use App\Models\Intranet\Contact;
use App\Models\Intranet\ContactOrganisation;
use App\Services\Mail\Diffusion;
use App\Services\Mail\EnvoiMail;
use App\Services\Mail\MailException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Webmail : lecture (IMAP) et envoi (SMTP) des comptes mail professionnels
 * connectés au profil de l'utilisateur (cf. MonCompteController).
 */
class MailController extends Controller
{
    private const PAR_PAGE = 25;

    /** Quotas des pièces jointes (affichés et vérifiés côté client, revérifiés ici). */
    public const QUOTA_TOTAL   = 25 * 1024 * 1024;  // par mail (limite courante des serveurs SMTP)
    public const QUOTA_FICHIER = 20 * 1024 * 1024;  // par fichier
    public const QUOTA_NOMBRE  = 10;                // fichiers par mail
    public const MAX_DESTINATAIRES = 300;           // après développement des listes, entités et équipes
    private const QUOTA_TEMPORAIRE = 60 * 1024 * 1024; // espace temporaire max par utilisateur

    public function index(Request $request)
    {
        $comptes = $request->user()->comptesMail()->get();
        if ($comptes->isEmpty()) {
            return view('intranet.mails.aucun-compte');
        }

        $compte  = $this->compteDemande($request, $comptes);
        $dossier = (string) $request->query('dossier', 'INBOX');
        $page    = max(1, (int) $request->query('page', 1));
        $q       = trim((string) $request->query('q', ''));
        $filtres = self::filtresListe($request);

        $dossiers = [];
        $liste = ['total' => 0, 'messages' => []];
        $erreur = null;
        try {
            $boite = app(BoiteMail::class, ['compte' => $compte]);
            $dossiers = $boite->dossiers();
            $role = collect($dossiers)->firstWhere('nom', $dossier)['role'] ?? null;
            $liste = $boite->lister($dossier, $page, self::PAR_PAGE, $q ?: null,
                $filtres + ['sens' => in_array($role, ['sent', 'drafts'], true) ? 'a' : 'de'], $filtres['tri'] ?? 'date_desc');
            if ($dossier === 'INBOX') $this->memoriserNonLus($compte, $boite->nonLus());
            $this->noterSucces($compte);
        } catch (MailException $e) {
            $erreur = $e->getMessage();
            $this->noterErreur($compte, $erreur);
        }

        $pages = (int) max(1, ceil($liste['total'] / self::PAR_PAGE));

        // Classement des mails affichés (priorité, liens…) : une requête pour la page
        $suivis = MailSuivi::withCount('liens')->where('compte_id', $compte->id)
            ->whereIn('message_id', collect($liste['messages'])->pluck('message_id')->filter())
            ->get()->keyBy('message_id');
        $nbATraiter = $this->requeteATraiter($request->user())->count();

        // Paramètres de la liste à conserver (pages, suppression) : recherche, filtres et tri
        $etat = array_filter(['q' => $q] + $filtres, fn($v) => $v !== null && $v !== '');

        return view('intranet.mails.index', compact('comptes', 'compte', 'dossier', 'dossiers', 'liste', 'page', 'pages', 'q', 'erreur', 'suivis', 'nbATraiter', 'filtres', 'etat'));
    }

    /** Filtres et tri de la liste des mails lus dans la requête (valeurs invalides ignorées). */
    private static function filtresListe(Request $request): array
    {
        $texte = fn(string $cle) => mb_substr(trim((string) $request->input($cle, '')), 0, 120) ?: null;
        $jour = fn(string $cle) => preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $request->input($cle)) ? (string) $request->input($cle) : null;
        $tri = (string) $request->input('tri', '');
        $f = ['de' => $texte('de'), 'objet' => $texte('objet'), 'du' => $jour('du'), 'au' => $jour('au'),
              'tri' => isset(BoiteMail::TRIS[$tri]) && $tri !== 'date_desc' ? $tri : null];
        if ($f['du'] && $f['au'] && $f['du'] > $f['au']) [$f['du'], $f['au']] = [$f['au'], $f['du']];
        return $f;
    }

    /** Vue « À traiter » : mails classés à traiter / en attente, ou prioritaires non traités (tous comptes). */
    public function aTraiter(Request $request)
    {
        $comptes = $request->user()->comptesMail()->get();
        if ($comptes->isEmpty()) return redirect()->route('intranet.mails.index');
        $compte = $this->compteDemande($request, $comptes);

        $suivis = $this->requeteATraiter($request->user())
            ->with(['compte:id,email', 'liens.liable'])
            ->orderByRaw('echeance IS NULL, echeance')
            ->orderByRaw("CASE priorite WHEN 'urgente' THEN 0 WHEN 'haute' THEN 1 WHEN 'normale' THEN 2 ELSE 3 END")
            ->orderByDesc('date_mail')
            ->limit(200)->get();

        $dossiers = [];
        try { $dossiers = app(BoiteMail::class, ['compte' => $compte])->dossiers(); } catch (MailException) {}
        $nbATraiter = $suivis->count();
        $dossier = null;

        return view('intranet.mails.a-traiter', compact('comptes', 'compte', 'dossiers', 'suivis', 'nbATraiter', 'dossier'));
    }

    private function requeteATraiter(User $user)
    {
        return MailSuivi::where('user_id', $user->id)
            ->where(fn($q) => $q->whereIn('statut', ['a_traiter', 'en_attente'])
                ->orWhere(fn($w) => $w->whereIn('priorite', ['haute', 'urgente'])->where(fn($x) => $x->whereNull('statut')->orWhere('statut', '!=', 'traite'))));
    }

    public function show(Request $request, MailCompte $compte, int $uid)
    {
        $this->autoriser($request, $compte);
        $dossier = (string) $request->query('dossier', 'INBOX');

        try {
            $boite = app(BoiteMail::class, ['compte' => $compte]);
            $mail = $boite->lire($dossier, $uid);
            $dossiers = $boite->dossiers();
        } catch (MailException $e) {
            return redirect()->route('intranet.mails.index', ['compte' => $compte->id, 'dossier' => $dossier])->with('error', $e->getMessage());
        }
        Cache::forget($this->cleNonLus($compte));

        // CRM : correspondants connus parmi les participants (hors adresse du compte)
        $crm = null;
        if ($request->user()->can('read:contact')) {
            $adresses = collect([$mail['de'], $mail['repondre_a'], $mail['a'], $mail['cc']])->flatten(1)->pluck('email')
                ->reject(fn($e) => $e === strtolower($compte->email))->unique()->values();
            $crm = CrmMail::correspondants($adresses->all()) + [
                'inconnus' => $adresses,
                'deja'     => $mail['message_id']
                    ? \App\Models\Intranet\CrmInteraction::where('mail_message_id', $mail['message_id'])->get(['interactable_type', 'interactable_id'])
                        ->map(fn($i) => array_search($i->interactable_type, array_map(fn($t) => $t[0], CrmMail::TYPES), true).':'.$i->interactable_id)->all()
                    : [],
            ];
            $connus = $crm['contacts']->pluck('email')->map(fn($e) => strtolower($e))
                ->merge($crm['organisations']->pluck('email')->filter()->map(fn($e) => strtolower($e)));
            $crm['inconnus'] = $adresses->diff($connus)->values();
        }

        $suivi = $mail['message_id']
            ? MailSuivi::with('liens.liable')->where('compte_id', $compte->id)->where('message_id', $mail['message_id'])->first()
            : null;
        $classement = $this->classementVue($suivi);
        $typesLiens = MailLiens::types($request->user());

        $comptes = $request->user()->comptesMail()->get();
        $nbATraiter = $this->requeteATraiter($request->user())->count();
        return view('intranet.mails.show', compact('comptes', 'compte', 'dossier', 'dossiers', 'mail', 'crm', 'suivi', 'classement', 'typesLiens', 'nbATraiter'));
    }

    /** Corps HTML d'un mail, servi dans une iframe sandboxée (aucun script, CSP stricte). */
    public function corps(Request $request, MailCompte $compte, int $uid)
    {
        $this->autoriser($request, $compte);
        $dossier = (string) $request->query('dossier', 'INBOX');
        $images  = $request->boolean('images');

        try {
            $mail = app(BoiteMail::class, ['compte' => $compte])->lire($dossier, $uid);
        } catch (MailException $e) {
            abort(404, $e->getMessage());
        }

        $html = $mail['html'] ?? '<pre style="white-space:pre-wrap;font-family:inherit;">'.e($mail['texte'] ?? '').'</pre>';
        return self::documentIsole($html, $images);
    }

    /** Message cité d'une réponse / d'un transfert (gardé côté serveur), pour l'aperçu de la rédaction. */
    public function citation(Request $request, string $cle)
    {
        $html = Cache::get(self::cleCitation($request->user()->id, $cle));
        abort_if($html === null, 404, 'Citation expirée : rouvrez la réponse depuis le mail.');
        return self::documentIsole($html, $request->boolean('images'));
    }

    /** Retire les images (balises <img>) ; les pixels de suivi (1 × 1) disparaissent sans laisser de trace. */
    public static function sansImages(string $html): string
    {
        return preg_replace_callback('#<img\b[^>]*>#i', function ($m) {
            if (preg_match('#\b(width|height)\s*=\s*["\']?[0-2]["\'\s>/]#i', $m[0])) return '';
            $alt = preg_match('#\balt\s*=\s*"([^"]{1,60})"#i', $m[0], $a) ? ' · '.e(html_entity_decode($a[1])) : '';
            return '<span class="img-masquee">🖼 image'.$alt.'</span>';
        }, $html);
    }

    /** Nombre d'images d'un mail et poids des images intégrées (data:), pour le bandeau « Afficher les images ». */
    public static function bilanImages(?string $html): array
    {
        if (!$html) return [0, 0];
        $n = preg_match_all('#<img\b(?![^>]*\b(?:width|height)\s*=\s*["\']?[0-2]["\'\s>/])[^>]*>#i', $html);
        preg_match_all('#src\s*=\s*["\']data:image/[^;]+;base64,([A-Za-z0-9+/=\s]+)#i', $html, $d);
        return [$n, (int) array_sum(array_map(fn($b) => strlen($b) * 3 / 4, $d[1]))];
    }

    /** Clé de cache de la citation : propre à l'utilisateur. */
    private static function cleCitation(int $userId, string $cle): string
    {
        return "mail_citation:{$userId}:{$cle}";
    }

    /** HTML externe servi dans une iframe sandboxée : aucun script, CSP stricte. */
    public static function documentIsole(string $html, bool $images)
    {
        // Images non chargées par défaut, intégrées comprises (légèreté, pixels de suivi) : un emplacement en marque la place
        if (!$images) $html = self::sansImages($html);
        $doc = '<!doctype html><html><head><meta charset="utf-8"><base target="_blank">'
            .'<style>body{font-family:Inter,Arial,sans-serif;font-size:14px;color:#1E293B;margin:0;padding:4px 2px;word-wrap:break-word;}img{max-width:100%;height:auto;}blockquote{border-left:3px solid #CBD5E1;margin:0 0 0 .5rem;padding-left:.75rem;color:#475569;}'
            .'.img-masquee{display:inline-block;padding:2px 8px;margin:2px 0;border:1px dashed #CBD5E1;border-radius:6px;color:#94A3B8;font-size:12px;background:#F8FAFC;}</style>'
            .'</head><body>'.$html.'</body></html>';

        $img = $images ? 'data: https: http:' : "'none'";
        return response($doc, 200, [
            'Content-Type'            => 'text/html; charset=UTF-8',
            // Aucun script (default-src 'none'), aucun envoi de formulaire, intégrable uniquement par l'application.
            // L'iframe ajoute sandbox sans allow-scripts.
            'Content-Security-Policy' => "default-src 'none'; img-src {$img}; style-src 'unsafe-inline'; font-src data:; form-action 'none'; frame-ancestors 'self'",
            'X-Content-Type-Options'  => 'nosniff',
            'Cache-Control'           => 'private, no-store',
        ]);
    }

    public function piece(Request $request, MailCompte $compte, int $uid, string $partie)
    {
        $this->autoriser($request, $compte);
        abort_unless(preg_match('/^\d+(\.\d+)*$/', $partie), 404);

        try {
            [$nom, $mime, $data] = app(BoiteMail::class, ['compte' => $compte])->piece((string) $request->query('dossier', 'INBOX'), $uid, $partie);
        } catch (MailException $e) {
            abort(404, $e->getMessage());
        }

        // Téléchargement forcé : jamais d'affichage inline d'un contenu arbitraire
        return response()->streamDownload(fn() => print($data), $nom, [
            'Content-Type'           => 'application/octet-stream',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    // ═══ Rédaction / envoi ═══════════════════════════════════

    /** Nouveau mail, réponse (mode=repondre|repondre-tous) ou transfert (mode=transferer). */
    public function create(Request $request)
    {
        $comptes = $request->user()->comptesMail()->get();
        if ($comptes->isEmpty()) return redirect()->route('intranet.mails.index');

        $compte = $this->compteDemande($request, $comptes);
        $mode   = (string) $request->query('mode', 'nouveau');
        $brouillon = ['a' => (string) $request->query('a', ''), 'cc' => '', 'sujet' => mb_substr((string) $request->query('sujet', ''), 0, 255), 'citation' => '', 'citation_cle' => null, 'en_reponse_a' => null, 'references' => null, 'pieces_origine' => []];
        // Brouillon proposé par OKULA : texte simple, échappé ligne par ligne
        $corps = mb_substr((string) $request->query('corps', ''), 0, 5000);
        $brouillon['corps_html'] = $corps !== '' ? collect(preg_split('/\R/u', $corps))->map(fn($l) => trim($l) === '' ? '<p><br></p>' : '<p>'.e($l).'</p>')->implode('') : null;
        $origine = null;

        if ($mode === 'brouillon' && $request->filled('uid')) {
            try {
                $boite = app(BoiteMail::class, ['compte' => $compte]);
                $mail = $boite->lire((string) $request->query('dossier', 'INBOX'), (int) $request->query('uid'));
            } catch (MailException $e) {
                return back()->with('error', $e->getMessage());
            }
            $brouillon = array_merge($brouillon, $this->reprendreBrouillon($request, $mail, $compte, $boite));
        } elseif (in_array($mode, ['repondre', 'repondre-tous', 'transferer'], true) && $request->filled('uid')) {
            try {
                $origine = app(BoiteMail::class, ['compte' => $compte])->lire((string) $request->query('dossier', 'INBOX'), (int) $request->query('uid'));
            } catch (MailException $e) {
                return back()->with('error', $e->getMessage());
            }
            $brouillon = array_merge($brouillon, $this->preremplir($mode, $origine, $compte));
            // Message cité (souvent volumineux : fil de discussion, images intégrées) gardé côté serveur :
            // la page ne transporte qu'une clé, l'aperçu se charge à la demande, l'envoi le reprend du cache
            if ($brouillon['citation'] !== '') {
                $brouillon['citation_cle'] = (string) Str::uuid();
                Cache::put(self::cleCitation($request->user()->id, $brouillon['citation_cle']), $brouillon['citation'], now()->addDay());
            }
        }

        // Ouverture depuis une fiche CRM : cible pré-cochée pour l'historique
        $crmContexte = collect(['contact', 'organisation', 'opportunite'])
            ->filter(fn($t) => $request->filled($t))
            ->map(fn($t) => $t.':'.(int) $request->query($t))
            ->filter(fn($cle) => CrmMail::cible($cle, $request->user()))
            ->values()->all();

        // Classement : hérité du mail d'origine (réponse / transfert) + entités passées en contexte (?lien=type:id)
        $suiviOrigine = $origine && $origine['message_id']
            ? MailSuivi::with('liens.liable')->where('compte_id', $compte->id)->where('message_id', $origine['message_id'])->first()
            : null;
        $classement = $this->classementVue($suiviOrigine, heriter: true);
        $contexte = array_merge((array) $request->query('lien', []), $crmContexte);
        foreach ($contexte as $cle) {
            if (is_string($cle) && ($m = MailLiens::resoudre($cle, $request->user()))) {
                $n = MailLiens::normaliser($m);
                if (!collect($classement['liens'])->contains('cle', $n['cle'])) $classement['liens'][] = $n;
            }
        }

        return view('intranet.mails.create', [
            'classement'  => $classement,
            'typesLiens'  => MailLiens::types($request->user()),
            'crmContexte' => $crmContexte,
            'signatures' => $request->user()->signaturesMail()->with('modele', 'utilisateur')->get(),
            'quotas'    => ['total' => self::QUOTA_TOTAL, 'fichier' => self::QUOTA_FICHIER, 'nombre' => self::QUOTA_NOMBRE],
            'comptes'   => $comptes,
            'compte'    => $compte,
            'mode'      => $mode,
            'brouillon' => $brouillon,
            'origine'   => $origine,
            'dossier'   => (string) $request->query('dossier', 'INBOX'),
        ]);
    }

    /** Repères du corps HTML d'un brouillon : réglages de rédaction, puis début du message cité. */
    private const BROUILLON_META = '<!--optimize-brouillon:';
    private const BROUILLON_CITATION = '<!--optimize-citation-->';

    /**
     * Enregistrement d'un brouillon (automatique toutes les 3 min, ou à la demande) dans le dossier
     * « Brouillons » du compte. La version précédente (brouillon_uid) est remplacée.
     */
    public function brouillon(Request $request)
    {
        $data = $request->validate([
            'compte_id'      => 'required|integer',
            'a'              => 'nullable|string|max:2000',
            'cc'             => 'nullable|string|max:2000',
            'cci'            => 'nullable|string|max:2000',
            'sujet'          => 'nullable|string|max:255',
            'html'           => 'nullable|string|max:500000',
            'citation'       => 'nullable|string|max:5000000',
            'citation_cle'   => 'nullable|uuid',
            'en_reponse_a'   => 'nullable|string|max:500',
            'references'     => 'nullable|string|max:5000',
            'origine_uid'    => 'nullable|integer',
            'origine_dossier'=> 'nullable|string|max:255',
            'pieces_origine' => 'nullable|array',
            'pieces_origine.*' => ['string', 'regex:/^\d+(\.\d+)*$/'],
            'pieces_tmp'     => 'nullable|array|max:'.self::QUOTA_NOMBRE,
            'pieces_tmp.*'   => 'uuid',
            'signature_id'   => 'nullable|integer',
            'priorite'       => 'nullable|in:basse,normale,haute,urgente',
            'brouillon_uid'  => 'nullable|integer',
        ]);
        $compte = MailCompte::findOrFail($data['compte_id']);
        $this->autoriser($request, $compte);

        $citation = $data['citation'] ?? '';
        if (!empty($data['citation_cle'])) $citation = (string) Cache::get(self::cleCitation($request->user()->id, $data['citation_cle']), '');

        // En-têtes : adresses valides seulement (les groupes et la saisie en cours restent dans les réglages)
        $entetes = [];
        foreach (['a', 'cc', 'cci'] as $champ) {
            $saisies = array_filter(preg_split('/[,;\n]+/', (string) ($data[$champ] ?? '')), fn($m) => !Diffusion::estJeton($m));
            $entetes[$champ] = self::adresses(implode(',', $saisies))[0];
        }

        $boite = app(BoiteMail::class, ['compte' => $compte]);
        try {
            $pieces = [];
            foreach ($data['pieces_tmp'] ?? [] as $id) {
                if ($tmp = $this->pieceTemporaire($request, $id)) $pieces[] = $tmp;
            }
            if (!empty($data['pieces_origine']) && !empty($data['origine_uid'])) {
                foreach ($data['pieces_origine'] as $partie) {
                    [$nom, $mime, $contenu] = $boite->piece($data['origine_dossier'] ?? 'INBOX', (int) $data['origine_uid'], $partie);
                    $pieces[] = ['nom' => $nom, 'mime' => $mime, 'data' => $contenu];
                }
            }
            if (array_sum(array_map(fn($p) => strlen($p['data']), $pieces)) > self::QUOTA_TOTAL) {
                return response()->json(['message' => 'Brouillon non enregistré : pièces jointes trop volumineuses.'], 422);
            }

            $reglages = ['a' => $data['a'] ?? '', 'cc' => $data['cc'] ?? '', 'cci' => $data['cci'] ?? '', 'signature_id' => $data['signature_id'] ?? null, 'priorite' => $data['priorite'] ?? null];
            $html = self::BROUILLON_META.base64_encode(json_encode($reglages)).'-->'
                .($data['html'] ?? '')
                .($citation !== '' ? self::BROUILLON_CITATION.$citation : '');

            $messageId = Str::uuid().'@'.(Str::after($compte->email, '@') ?: 'optimize.local');
            $mime = app(EnvoiMail::class, ['compte' => $compte])->brouillon([
                'a' => $entetes['a'], 'cc' => $entetes['cc'], 'cci' => $entetes['cci'],
                'sujet' => trim((string) ($data['sujet'] ?? '')),
                'html' => $html, 'message_id' => $messageId,
                'en_reponse_a' => $data['en_reponse_a'] ?? null, 'references' => $data['references'] ?? null,
            ], $pieces);
            $r = $boite->enregistrerBrouillon($mime, $messageId, isset($data['brouillon_uid']) ? (int) $data['brouillon_uid'] : null);
        } catch (MailException $e) {
            return response()->json(['message' => 'Brouillon non enregistré : '.$e->getMessage()], 422);
        }

        return response()->json($r + ['heure' => now()->format('H:i')]);
    }

    /** Reprise d'un brouillon : champs, réglages, message cité et pièces jointes (copiées en pièces temporaires). */
    private function reprendreBrouillon(Request $request, array $mail, MailCompte $compte, BoiteMail $boite): array
    {
        $html = (string) ($mail['html'] ?? '');
        $reglages = [];
        if (preg_match('/^\s*'.preg_quote(self::BROUILLON_META, '/').'([A-Za-z0-9+\/=]*)-->/', $html, $m)) {
            $reglages = json_decode((string) base64_decode($m[1]), true) ?: [];
            $html = substr($html, strpos($html, $m[0]) + strlen($m[0]));
        }
        [$texte, $citation] = array_pad(explode(self::BROUILLON_CITATION, $html, 2), 2, '');
        $fmt = fn(array $l) => implode(',', array_map(fn($a) => $a['nom'] !== '' ? $a['nom'].' <'.$a['email'].'>' : $a['email'], $l));

        $b = [
            'a'            => $reglages['a'] ?? $fmt($mail['a']),
            'cc'           => $reglages['cc'] ?? $fmt($mail['cc']),
            'cci'          => $reglages['cci'] ?? '',
            'sujet'        => $mail['sujet'] === '(sans objet)' ? '' : $mail['sujet'],
            'corps_html'   => $mail['html'] !== null ? $texte : ($mail['texte'] ? nl2br(e($mail['texte'])) : null),
            'citation'     => $citation,
            'citation_cle' => null,
            'en_reponse_a' => $mail['en_reponse_a'] ?? null,
            'references'   => $mail['references'] ?? null,
            'pieces_origine' => [],
            'signature_id' => $reglages['signature_id'] ?? null,
            'uid'          => $mail['uid'],
        ];
        if ($citation !== '') {
            $b['citation_cle'] = (string) Str::uuid();
            Cache::put(self::cleCitation($request->user()->id, $b['citation_cle']), $citation, now()->addDay());
        }

        // Pièces du brouillon → pièces temporaires (comme si elles venaient d'être jointes)
        $dir = $this->dossierTemporaire($request);
        $b['pieces_tmp'] = [];
        foreach ($mail['pieces'] as $p) {
            try {
                [$nom, $mime, $contenu] = $boite->piece($mail['dossier'], $mail['uid'], $p['partie']);
            } catch (MailException) { continue; }
            $id = (string) Str::uuid();
            Storage::disk('local')->put("{$dir}/{$id}", $contenu);
            Storage::disk('local')->put("{$dir}/{$id}.json", json_encode(['nom' => mb_substr($nom, 0, 200), 'mime' => $mime]));
            $b['pieces_tmp'][] = ['id' => $id, 'nom' => $nom, 'taille' => strlen($contenu), 'mime' => $mime];
        }
        return $b;
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'compte_id'      => 'required|integer',
            'a'              => 'required|string|max:2000',
            'cc'             => 'nullable|string|max:2000',
            'cci'            => 'nullable|string|max:2000',
            'sujet'          => 'nullable|string|max:255',
            'html'           => 'nullable|string|max:500000',
            'citation'       => 'nullable|string|max:5000000',
            'citation_cle'   => 'nullable|uuid',
            'en_reponse_a'   => 'nullable|string|max:500',
            'references'     => 'nullable|string|max:5000',
            'origine_uid'    => 'nullable|integer',
            'origine_dossier'=> 'nullable|string|max:255',
            'pieces_origine' => 'nullable|array',
            'pieces_origine.*' => ['string', 'regex:/^\d+(\.\d+)*$/'],
            'pieces'         => 'nullable|array|max:'.self::QUOTA_NOMBRE,
            'pieces.*'       => \App\Support\Fichiers::regles('ged', self::QUOTA_FICHIER / 1024),
            'pieces_tmp'     => 'nullable|array|max:'.self::QUOTA_NOMBRE,
            'pieces_tmp.*'   => 'uuid',
            'signature_id'   => 'nullable|integer',
            'accuse_lecture' => 'nullable|boolean',
            'brouillon_uid'  => 'nullable|integer',
            ...self::reglesClassement(),
            'crm_cibles'     => 'nullable|array|max:20',
            'crm_cibles.*'   => ['string', 'regex:/^(contact|organisation|opportunite):\d+$/'],
            'nouveaux_contacts'   => 'nullable|array|max:50',
            'nouveaux_contacts.*.email' => 'required|email|max:255',
            'nouveaux_contacts.*.nom'   => 'nullable|string|max:200',
        ]);

        $compte = MailCompte::findOrFail($data['compte_id']);
        $this->autoriser($request, $compte);

        // Message cité : gardé côté serveur à l'ouverture de la réponse (clé), ou transmis tel quel (ancien formulaire)
        $citation = $data['citation'] ?? '';
        if (!empty($data['citation_cle'])) {
            $citation = Cache::get(self::cleCitation($request->user()->id, $data['citation_cle']));
            if ($citation === null) {
                return back()->withInput()->with('error', "Le message d'origine à citer a expiré (plus de 24 h) : rouvrez la réponse depuis le mail, votre texte sera à recoller.");
            }
        }

        // Adresses saisies + groupes (listes de diffusion, entités, équipes) développés en adresses.
        // Une même adresse n'est gardée qu'une fois, dans le premier champ où elle apparaît (À, puis Cc, puis Cci).
        $destinataires = [];
        $vues = [];
        $groupesVides = [];
        foreach (['a', 'cc', 'cci'] as $champ) {
            $saisies = [];
            $groupes = [];
            foreach (preg_split('/[,;\n]+/', (string) ($data[$champ] ?? '')) as $morceau) {
                Diffusion::estJeton($morceau) ? $groupes[] = trim($morceau) : $saisies[] = $morceau;
            }
            [$valides, $invalides] = self::adresses(implode(',', $saisies));
            if ($invalides) {
                return back()->withInput()->with('error', 'Adresse(s) invalide(s) : '.implode(', ', $invalides));
            }
            foreach ($groupes as $jeton) {
                $adresses = Diffusion::adresses($jeton, $request->user());
                if ($adresses === null) return back()->withInput()->with('error', 'Groupe introuvable ou non autorisé : '.Diffusion::libelle($jeton));
                if (!$adresses) $groupesVides[] = Diffusion::libelle($jeton);
                array_push($valides, ...$adresses);
            }
            $destinataires[$champ] = [];
            foreach ($valides as $adr) {
                $cle = mb_strtolower($adr->getAddress());
                if (isset($vues[$cle])) continue;
                $vues[$cle] = true;
                $destinataires[$champ][] = $adr;
            }
        }
        if ($groupesVides && !$vues) {
            return back()->withInput()->with('error', 'Aucun membre avec une adresse email dans : '.implode(', ', $groupesVides).'.');
        }
        if (!$destinataires['a']) {
            return back()->withInput()->with('error', 'Indiquez au moins un destinataire dans « À » (un groupe peut aussi y figurer).');
        }

        $total = count($vues);
        if ($total > self::MAX_DESTINATAIRES) {
            return back()->withInput()->with('error', "Trop de destinataires ({$total}) : maximum ".self::MAX_DESTINATAIRES.' par envoi.');
        }

        // Pièces : téléversées à l'avance (pieces_tmp), envoyées avec le formulaire (repli sans JS)
        // et pièces du mail d'origine (transfert)
        $pieces = [];
        foreach ($data['pieces_tmp'] ?? [] as $id) {
            $tmp = $this->pieceTemporaire($request, $id);
            if (!$tmp) return back()->withInput()->with('error', 'Une pièce jointe a expiré : joignez-la de nouveau.');
            $pieces[] = $tmp;
        }
        foreach ($request->file('pieces', []) as $f) {
            $pieces[] = ['nom' => $f->getClientOriginalName(), 'mime' => $f->getMimeType() ?: 'application/octet-stream', 'data' => $f->get()];
        }

        // Signature choisie (appartenant à l'utilisateur), insérée entre le texte et le message cité
        $signature = '';
        if (!empty($data['signature_id'])) {
            $sig = $request->user()->signaturesMail()->whereKey($data['signature_id'])->first();
            if ($sig) $signature = '<br><div class="signature">-- <br>'.$sig->html().'</div>';
        }
        $boite = app(BoiteMail::class, ['compte' => $compte]);
        try {
            if (!empty($data['pieces_origine']) && !empty($data['origine_uid'])) {
                foreach ($data['pieces_origine'] as $partie) {
                    [$nom, $mime, $contenu] = $boite->piece($data['origine_dossier'] ?? 'INBOX', (int) $data['origine_uid'], $partie);
                    $pieces[] = ['nom' => $nom, 'mime' => $mime, 'data' => $contenu];
                }
            }
            if (count($pieces) > self::QUOTA_NOMBRE) {
                return back()->withInput()->with('error', 'Maximum '.self::QUOTA_NOMBRE.' pièces jointes par mail.');
            }
            if (array_sum(array_map(fn($p) => strlen($p['data']), $pieces)) > self::QUOTA_TOTAL) {
                return back()->withInput()->with('error', 'Les pièces jointes dépassent '.(self::QUOTA_TOTAL / 1048576).' Mo au total.');
            }

            $mime = app(EnvoiMail::class, ['compte' => $compte])->envoyer([
                'a'            => $destinataires['a'],
                'cc'           => $destinataires['cc'],
                'cci'          => $destinataires['cci'],
                'sujet'        => trim((string) ($data['sujet'] ?? '')) ?: '(sans objet)',
                // Texte saisi (Quill) + message cité conservé tel quel (réponse / transfert)
                'html'         => ($data['html'] ?: '<p></p>').$signature.$citation,
                'en_reponse_a' => $data['en_reponse_a'] ?? null,
                'references'   => $data['references'] ?? null,
                'priorite'     => $data['priorite'] ?? null,
                'accuse_lecture' => (bool) ($data['accuse_lecture'] ?? false),
            ], $pieces);
        } catch (MailException $e) {
            return back()->withInput()->with('error', "Envoi impossible : ".$e->getMessage());
        }

        foreach ($data['pieces_tmp'] ?? [] as $id) $this->supprimerTemporaire($request, $id);
        // Mail parti : son brouillon n'a plus lieu d'être
        if (!empty($data['brouillon_uid'])) {
            try { $boite->supprimerBrouillon((int) $data['brouillon_uid']); } catch (MailException) {}
        }

        // Destinataires inconnus que l'utilisateur a choisi d'enregistrer comme contacts CRM
        // (avant l'historique CRM, pour que le mail y soit aussi journalisé)
        $contactsCrees = $this->enregistrerContacts($request->user(), $data['nouveaux_contacts'] ?? [], $destinataires);

        // Historique CRM des cibles cochées
        $journalises = 0;
        foreach (array_unique($data['crm_cibles'] ?? []) as $cle) {
            if ($cible = CrmMail::cible($cle, $request->user())) {
                $journalises += (int) CrmMail::journaliser($cible, [
                    'sujet'      => trim((string) ($data['sujet'] ?? '')) ?: '(sans objet)',
                    'html'       => $data['html'] ?? '',
                    'date'       => now(),
                    'message_id' => CrmMail::messageIdDepuisMime($mime),
                ], 'envoye', $compte, $request->user());
            }
        }

        // Classement + liens vers les modules (seulement si l'utilisateur a renseigné quelque chose)
        $liesMsg = '';
        if ($this->aUnClassement($data)) {
            [, $nbLiens] = $this->enregistrerSuivi($request->user(), $compte, [
                'message_id'    => CrmMail::messageIdDepuisMime($mime),
                'sujet'         => trim((string) ($data['sujet'] ?? '')) ?: '(sans objet)',
                'correspondant' => collect($destinataires['a'])->map(fn($a) => $a->getAddress())->implode(', '),
                'date'          => now(),
                'sens'          => 'envoye',
                'html'          => $data['html'] ?? '',
            ], $data);
            if ($nbLiens) $liesMsg = " Lié à {$nbLiens} élément(s).";
        }

        // Copie dans « Envoyés » (la plupart des serveurs ne le font pas pour SMTP) — non bloquant
        $copie = false;
        try {
            $copie = $boite->ajouterAuxEnvoyes($mime);
        } catch (MailException) {}

        if (!empty($data['citation_cle'])) Cache::forget(self::cleCitation($request->user()->id, $data['citation_cle']));
        return redirect()->route('intranet.mails.index', ['compte' => $compte->id])
            ->with('success', 'Mail envoyé.'.$liesMsg.($contactsCrees ? " {$contactsCrees} contact(s) ajouté(s) au CRM." : '').($journalises ? " Ajouté à l'historique CRM ({$journalises} fiche(s))." : '').($copie ? '' : ' (Copie non enregistrée dans « Envoyés » : dossier introuvable.)'));
    }

    // ═══ Classement & liens vers les modules ═════════════════

    /** Classe un mail lu : priorité, catégorie, statut, échéance, note, liens. */
    public function classer(Request $request, MailCompte $compte, int $uid)
    {
        $this->autoriser($request, $compte);
        $data = $request->validate(['dossier' => 'required|string|max:255', ...self::reglesClassement()]);

        try {
            $mail = app(BoiteMail::class, ['compte' => $compte])->lire($data['dossier'], $uid);
        } catch (MailException $e) {
            return back()->with('error', $e->getMessage());
        }
        if (!$mail['message_id']) return back()->with('error', "Ce mail n'a pas d'identifiant (Message-ID) : il ne peut pas être classé.");

        $exp = $mail['de'][0] ?? ['nom' => '', 'email' => ''];
        [, $nbLiens, $refus] = $this->enregistrerSuivi($request->user(), $compte, [
            'message_id'    => $mail['message_id'],
            'sujet'         => $mail['sujet'],
            'correspondant' => trim(($exp['nom'] ? $exp['nom'].' ' : '').'<'.$exp['email'].'>'),
            'date'          => $mail['date'],
            'sens'          => $exp['email'] === strtolower($compte->email) ? 'envoye' : 'recu',
            'uid'           => $uid,
            'dossier'       => $data['dossier'],
            'texte'         => $mail['texte'],
            'html'          => $mail['html'],
        ], $data);

        return back()->with('success', 'Classement enregistré'.($nbLiens ? " · {$nbLiens} élément(s) lié(s)" : '').'.'.($refus ? " {$refus} lien(s) ignoré(s) (accès refusé)." : ''));
    }

    /** Recherche d'entités liables (projets, tâches, courriers, opportunités, dépenses…). */
    public function rechercherLiens(Request $request)
    {
        $type = $request->query('type') ?: null;
        $q = (string) $request->query('q', '');
        if (!$type && mb_strlen(trim($q)) < 2) return response()->json([]);
        return response()->json(MailLiens::rechercher($request->user(), $q, $type));
    }

    private static function reglesClassement(): array
    {
        return [
            'priorite'     => 'nullable|in:basse,normale,haute,urgente',
            'categorie'    => 'nullable|string|max:50',
            'statut'       => 'nullable|in:a_traiter,en_attente,traite',
            'echeance'     => 'nullable|date|after_or_equal:2000-01-01',
            'note'         => 'nullable|string|max:5000',
            'confidentiel' => 'nullable|boolean',
            'liens'        => 'nullable|array|max:20',
            'liens.*'      => ['string', 'regex:/^[a-z]+:\d+$/'],
        ];
    }

    private function aUnClassement(array $data): bool
    {
        return !empty($data['liens']) || ($data['priorite'] ?? 'normale') !== 'normale'
            || !empty($data['categorie']) || !empty($data['statut']) || !empty($data['echeance'])
            || trim((string) ($data['note'] ?? '')) !== '' || !empty($data['confidentiel']);
    }

    /**
     * Crée / met à jour le classement d'un mail et synchronise ses liens (seules les entités
     * accessibles à l'utilisateur sont liées). Les liens vers le CRM alimentent aussi l'historique.
     * @return array{0: MailSuivi, 1: int, 2: int} [suivi, nb de liens, nb refusés]
     */
    private function enregistrerSuivi(User $user, MailCompte $compte, array $mail, array $data): array
    {
        $refus = 0;
        $modeles = [];
        foreach (array_unique($data['liens'] ?? []) as $cle) {
            ($m = MailLiens::resoudre($cle, $user)) ? $modeles[$cle] = $m : $refus++;
        }

        $suivi = \Illuminate\Support\Facades\DB::transaction(function () use ($user, $compte, $mail, $data, $modeles) {
            $suivi = MailSuivi::updateOrCreate(
                ['compte_id' => $compte->id, 'message_id' => $mail['message_id']],
                [
                    'user_id'       => $user->id,
                    'sujet'         => mb_substr($mail['sujet'], 0, 255),
                    'correspondant' => mb_substr((string) ($mail['correspondant'] ?? ''), 0, 255) ?: null,
                    'date_mail'     => $mail['date'] ?? now(),
                    'sens'          => $mail['sens'],
                    'uid'           => $mail['uid'] ?? null,
                    'dossier'       => $mail['dossier'] ?? null,
                    'priorite'      => $data['priorite'] ?? 'normale',
                    'categorie'     => ($data['categorie'] ?? '') !== '' ? $data['categorie'] : null,
                    'statut'        => $data['statut'] ?? null,
                    'echeance'      => $data['echeance'] ?? null,
                    'note'          => trim((string) ($data['note'] ?? '')) ?: null,
                    'confidentiel'  => (bool) ($data['confidentiel'] ?? false),
                ]
            );

            $existants = $suivi->liens()->get()->keyBy(fn($l) => $l->liable_type.'#'.$l->liable_id);
            $voulus = collect($modeles)->keyBy(fn($m) => $m->getMorphClass().'#'.$m->getKey());
            foreach ($existants->diffKeys($voulus) as $l) $l->delete();
            foreach ($voulus->diffKeys($existants) as $m) {
                $suivi->liens()->create(['liable_type' => $m->getMorphClass(), 'liable_id' => $m->getKey(), 'created_by' => $user->id]);
            }
            return $suivi;
        });

        // Liens CRM → historique des interactions (sans doublon, si l'utilisateur peut alimenter la fiche)
        foreach (array_keys($modeles) as $cle) {
            if (preg_match('/^(contact|organisation|opportunite):/', $cle) && ($cible = CrmMail::cible($cle, $user))) {
                CrmMail::journaliser($cible, $mail + ['texte' => $mail['texte'] ?? null, 'html' => $mail['html'] ?? null], $mail['sens'], $compte, $user, $mail['uid'] ?? null, $mail['dossier'] ?? null);
            }
        }

        return [$suivi, count($modeles), $refus];
    }

    /** Données du classement pour les vues (liens normalisés, entités supprimées ignorées). */
    private function classementVue(?MailSuivi $suivi, bool $heriter = false): array
    {
        $liens = [];
        foreach ($suivi?->liens ?? [] as $l) {
            if ($l->liable) $liens[] = MailLiens::normaliser($l->liable);
        }
        if ($heriter) {
            // Une réponse reprend les liens, la priorité, la catégorie et la confidentialité — pas l'échéance ni la note
            return ['priorite' => $suivi->priorite ?? 'normale', 'categorie' => $suivi?->categorie, 'statut' => null,
                'echeance' => null, 'note' => null, 'confidentiel' => (bool) $suivi?->confidentiel, 'liens' => $liens];
        }
        return ['priorite' => $suivi->priorite ?? 'normale', 'categorie' => $suivi?->categorie, 'statut' => $suivi?->statut,
            'echeance' => $suivi?->echeance?->toDateString(), 'note' => $suivi?->note, 'confidentiel' => (bool) $suivi?->confidentiel, 'liens' => $liens];
    }

    // ═══ CRM ═══════════════════════════════════════════════════

    /** Ajoute un mail reçu à l'historique CRM des fiches cochées. */
    public function journaliserCrm(Request $request, MailCompte $compte, int $uid)
    {
        $this->autoriser($request, $compte);
        $data = $request->validate([
            'dossier'  => 'required|string|max:255',
            'cibles'   => 'required|array|min:1|max:20',
            'cibles.*' => ['string', 'regex:/^(contact|organisation|opportunite):\d+$/'],
        ], ['cibles.required' => 'Cochez au moins une fiche CRM.']);

        try {
            // Relu sur le serveur : le contenu journalisé ne vient pas du navigateur
            $mail = app(BoiteMail::class, ['compte' => $compte])->lire($data['dossier'], $uid);
        } catch (MailException $e) {
            return back()->with('error', $e->getMessage());
        }

        $exp = $mail['de'][0]['email'] ?? '';
        $sens = $exp === strtolower($compte->email) ? 'envoye' : 'recu';
        $ajouts = 0;
        $refus = 0;
        foreach (array_unique($data['cibles']) as $cle) {
            $cible = CrmMail::cible($cle, $request->user());
            if (!$cible) { $refus++; continue; }
            $ajouts += (int) CrmMail::journaliser($cible, $mail, $sens, $compte, $request->user(), $uid, $data['dossier']);
        }

        $msg = $ajouts ? "Mail ajouté à l'historique de {$ajouts} fiche(s) CRM." : "Ce mail figurait déjà dans l'historique de ces fiches.";
        if ($refus) $msg .= " {$refus} fiche(s) ignorée(s) (droits insuffisants ou fiche introuvable).";
        return back()->with($ajouts ? 'success' : 'error', $msg);
    }

    /**
     * Destinataires depuis les répertoires : collaborateurs (annuaire, tous les utilisateurs connectés)
     * et contacts / organisations du CRM (droit read:contact).
     * `source` : tous (autocomplétion) | collaborateurs | crm (fenêtre « Répertoire », recherche vide permise).
     */
    public function destinataires(Request $request)
    {
        $source = in_array($request->query('source'), ['collaborateurs', 'crm', 'groupes'], true) ? $request->query('source') : 'tous';
        $q = trim((string) $request->query('q', ''));
        if ($source === 'tous' && mb_strlen($q) < 2) return response()->json([]);
        $like = '%'.str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $q).'%';
        $limite = $source === 'tous' ? 10 : 200;
        $res = collect();

        // Listes de diffusion, entités et équipes (envoi groupé)
        if (in_array($source, ['tous', 'groupes'], true)) {
            $res = $res->concat(Diffusion::groupes($request->user(), $q, $source === 'tous' ? 4 : 100));
            if ($source === 'groupes') return response()->json($res);
        }

        if ($source !== 'crm') {
            $res = $res->concat(User::actif()->whereKeyNot($request->user()->id)->where('email', '!=', '')
                ->when($q !== '', fn($b) => $b->where(fn($w) => $w->where('name', 'ilike', $like)->orWhere('prenoms', 'ilike', $like)
                    ->orWhere('email', 'ilike', $like)->orWhere('email_secondaire', 'ilike', $like)->orWhere('poste', 'ilike', $like)))
                ->orderBy('name')->orderBy('prenoms')->limit($limite)->get(['id', 'name', 'prenoms', 'email', 'email_secondaire', 'poste'])
                ->flatMap(function ($u) {
                    $nom = trim("{$u->prenoms} {$u->name}");
                    $lignes = [self::entree($nom, $u->email, $u->poste ?: 'Collaborateur', 'collaborateur')];
                    if ($u->email_secondaire) $lignes[] = self::entree($nom, $u->email_secondaire, 'Adresse secondaire', 'collaborateur');
                    return $lignes;
                }));
        }

        if ($source !== 'collaborateurs' && $request->user()->can('read:contact')) {
            $res = $res->concat(Contact::with('organisation:id,nom')->whereNotNull('email')->where('email', '!=', '')
                ->when($q !== '', fn($b) => $b->where(fn($w) => $w->where('nom', 'ilike', $like)->orWhere('prenoms', 'ilike', $like)->orWhere('email', 'ilike', $like)))
                ->orderBy('nom')->limit($limite)->get(['id', 'nom', 'prenoms', 'email', 'organisation_id'])
                ->map(fn($c) => self::entree(trim("{$c->prenoms} {$c->nom}"), $c->email, $c->organisation?->nom ?? 'Contact CRM', 'contact')));
            $res = $res->concat(ContactOrganisation::whereNotNull('email')->where('email', '!=', '')
                ->when($q !== '', fn($b) => $b->where(fn($w) => $w->where('nom', 'ilike', $like)->orWhere('email', 'ilike', $like)))
                ->orderBy('nom')->limit($source === 'tous' ? 5 : 30)->get(['id', 'nom', 'email'])
                ->map(fn($o) => self::entree($o->nom, $o->email, 'Organisation CRM', 'organisation')));
        }

        return response()->json($res->unique(fn($e) => $e['email'] ?: $e['valeur'])->values());
    }

    private static function entree(string $nom, string $email, string $info, string $type): array
    {
        $email = mb_strtolower(trim($email));
        $nom = str_replace(['<', '>', '"', ','], '', $nom);
        return ['valeur' => ($nom !== '' ? "{$nom} " : '').'<'.$email.'>', 'nom' => $nom ?: $email, 'email' => $email, 'info' => $info, 'type' => $type];
    }

    /** Membres d'un groupe (liste, entité, équipe, groupe CRM) un par un : ajout en bloc dans une liste de diffusion. */
    public function developper(Request $request)
    {
        $jeton = (string) $request->query('jeton', '');
        $adresses = Diffusion::adresses($jeton, $request->user());
        abort_if($adresses === null, 404);
        $emails = array_map(fn($a) => mb_strtolower($a->getAddress()), $adresses);
        $users = User::whereIn(DB::raw('LOWER(email)'), $emails)->pluck('poste', DB::raw('LOWER(email)'));
        $contacts = Contact::with('organisation:id,nom')->whereIn(DB::raw('LOWER(email)'), $emails)->get()->keyBy(fn($c) => mb_strtolower($c->email));
        return response()->json(array_map(function ($a) use ($users, $contacts) {
            $e = mb_strtolower($a->getAddress());
            [$info, $type] = $users->has($e) ? [$users[$e] ?: 'Collaborateur', 'collaborateur']
                : (isset($contacts[$e]) ? [$contacts[$e]->organisation?->nom ?? 'Contact CRM', 'contact'] : ['Adresse', 'externe']);
            return self::entree($a->getName(), $e, $info, $type);
        }, $adresses));
    }

    /** Adresses saisies absentes de tous les répertoires (proposées à l'enregistrement comme contact CRM). */
    public function inconnus(Request $request)
    {
        if (!$request->user()->can('create:contact')) return response()->json([]);
        $emails = collect((array) $request->query('emails', []))->take(50)
            ->map(fn($e) => mb_strtolower(trim((string) $e)))->filter(fn($e) => filter_var($e, FILTER_VALIDATE_EMAIL))->unique();
        if ($emails->isEmpty()) return response()->json([]);

        $connus = collect()
            ->concat(User::whereIn(DB::raw('LOWER(email)'), $emails)->pluck('email'))
            ->concat(User::whereIn(DB::raw('LOWER(email_secondaire)'), $emails)->pluck('email_secondaire'))
            ->concat(Contact::whereIn(DB::raw('LOWER(email)'), $emails)->pluck('email'))
            ->concat(ContactOrganisation::whereIn(DB::raw('LOWER(email)'), $emails)->pluck('email'))
            ->map(fn($e) => mb_strtolower($e))->all();

        return response()->json($emails->diff($connus)->values());
    }

    /** Crée les contacts CRM demandés (adresses parmi les destinataires, encore inconnues). */
    private function enregistrerContacts(User $user, array $demandes, array $destinataires): int
    {
        if (!$user->can('create:contact') || !$demandes) return 0;
        $parEmail = [];
        foreach ($destinataires as $adresses) {
            foreach ($adresses as $a) $parEmail[mb_strtolower($a->getAddress())] = $a->getName();
        }
        $crees = 0;
        foreach ($demandes as $d) {
            $email = mb_strtolower(trim((string) ($d['email'] ?? '')));
            $nom = $d['nom'] ?? '';
            if (!isset($parEmail[$email]) || Contact::whereRaw('LOWER(email) = ?', [$email])->exists()) continue;
            $nom = trim(strip_tags((string) $nom)) ?: $parEmail[$email] ?: strstr($email, '@', true);
            $morceaux = preg_split('/\s+/u', mb_substr($nom, 0, 200));
            $famille = count($morceaux) > 1 ? array_pop($morceaux) : $morceaux[0];
            Contact::create([
                'nom'        => mb_strtoupper($famille),
                'prenoms'    => count($morceaux) && $famille !== $morceaux[0] ? implode(' ', $morceaux) : null,
                'email'      => $email,
                'source'     => 'mail',
                'created_by' => $user->id,
            ]);
            $crees++;
        }
        return $crees;
    }

    /** Fiches CRM correspondant aux destinataires saisis (cases « historique CRM » de la rédaction). */
    public function crmCorrespondants(Request $request)
    {
        if (!$request->user()->can('read:contact')) return response()->json([]);
        $emails = array_slice((array) $request->query('emails', []), 0, 50);
        $c = CrmMail::correspondants($emails);
        $user = $request->user();

        $res = [];
        foreach ($c['contacts'] as $x) {
            $res[] = ['cle' => 'contact:'.$x->id, 'type' => 'Contact', 'label' => trim("{$x->prenoms} {$x->nom}"), 'info' => $x->organisation?->nom, 'droit' => $user->can('update:contact')];
        }
        foreach ($c['organisations'] as $x) {
            $res[] = ['cle' => 'organisation:'.$x->id, 'type' => 'Organisation', 'label' => $x->nom, 'info' => null, 'droit' => $user->can('update:organisation_crm')];
        }
        foreach ($c['opportunites'] as $x) {
            $res[] = ['cle' => 'opportunite:'.$x->id, 'type' => 'Opportunité', 'label' => $x->titre, 'info' => $x->etape?->nom, 'droit' => $user->can('update:opportunite')];
        }
        return response()->json($res);
    }

    // ═══ Pièces jointes téléversées à l'avance (aperçu + progression) ═══

    /** Téléverse une pièce jointe dans l'espace temporaire privé de l'utilisateur. */
    public function storePiece(Request $request)
    {
        $request->validate(['fichier' => ['required', ...\App\Support\Fichiers::regles('ged', self::QUOTA_FICHIER / 1024)]], [
            'fichier.max' => 'Fichier trop volumineux (maximum '.(self::QUOTA_FICHIER / 1048576).' Mo).',
        ]);
        $f = $request->file('fichier');
        $dir = $this->dossierTemporaire($request);
        $this->purgerTemporaires($dir);

        $occupe = array_sum(array_map(fn($p) => Storage::disk('local')->size($p), Storage::disk('local')->files($dir)));
        if ($occupe + $f->getSize() > self::QUOTA_TEMPORAIRE) {
            return response()->json(['message' => 'Espace temporaire plein : envoyez ou retirez des pièces jointes en attente.'], 422);
        }

        $id = (string) Str::uuid();
        Storage::disk('local')->putFileAs($dir, $f, $id);
        Storage::disk('local')->put("{$dir}/{$id}.json", json_encode([
            'nom'  => mb_substr($f->getClientOriginalName(), 0, 200),
            'mime' => $f->getMimeType() ?: 'application/octet-stream',
        ]));

        return response()->json(['id' => $id, 'nom' => $f->getClientOriginalName(), 'taille' => $f->getSize()]);
    }

    public function destroyPiece(Request $request, string $id)
    {
        abort_unless(Str::isUuid($id), 404);
        $this->supprimerTemporaire($request, $id);
        return response()->json(['ok' => true]);
    }

    private function dossierTemporaire(Request $request): string
    {
        return 'mail-pieces/'.$request->user()->id;
    }

    /** @return array{nom:string, mime:string, data:string}|null */
    private function pieceTemporaire(Request $request, string $id): ?array
    {
        $chemin = $this->dossierTemporaire($request).'/'.$id;
        $disk = Storage::disk('local');
        if (!Str::isUuid($id) || !$disk->exists($chemin) || !$disk->exists($chemin.'.json')) return null;
        $meta = json_decode($disk->get($chemin.'.json'), true) ?: [];
        return ['nom' => $meta['nom'] ?? 'piece-jointe', 'mime' => $meta['mime'] ?? 'application/octet-stream', 'data' => $disk->get($chemin)];
    }

    private function supprimerTemporaire(Request $request, string $id): void
    {
        if (!Str::isUuid($id)) return;
        $chemin = $this->dossierTemporaire($request).'/'.$id;
        Storage::disk('local')->delete([$chemin, $chemin.'.json']);
    }

    /** Supprime les pièces abandonnées depuis plus de 24 h. */
    private function purgerTemporaires(string $dir): void
    {
        $disk = Storage::disk('local');
        foreach ($disk->files($dir) as $p) {
            if ($disk->lastModified($p) < now()->subDay()->getTimestamp()) $disk->delete($p);
        }
    }

    // ═══ Actions ═════════════════════════════════════════════

    public function destroy(Request $request, MailCompte $compte, int $uid)
    {
        $this->autoriser($request, $compte);
        $dossier = (string) $request->input('dossier', 'INBOX');
        try {
            $boite = app(BoiteMail::class, ['compte' => $compte]);
            $definitif = in_array($boite->dossierParRole('trash'), [null, $dossier], true);
            $boite->supprimer($dossier, $uid);
        } catch (MailException $e) {
            return back()->with('error', $e->getMessage());
        }
        Cache::forget($this->cleNonLus($compte));
        return redirect()->route('intranet.mails.index', ['compte' => $compte->id, 'dossier' => $dossier])
            ->with('success', $definitif ? 'Message supprimé définitivement.' : 'Message déplacé dans la corbeille.');
    }

    /** Supprime les messages cochés dans la liste (corbeille, ou définitivement depuis la corbeille). */
    public function supprimerPlusieurs(Request $request, MailCompte $compte)
    {
        $this->autoriser($request, $compte);
        $data = $request->validate([
            'dossier' => 'required|string|max:255',
            'uids'    => 'required|array|min:1|max:500',
            'uids.*'  => 'integer|min:1',
            'page'    => 'nullable|integer|min:1',
            'q'       => 'nullable|string|max:255',
        ], ['uids.required' => 'Cochez au moins un message.']);
        $filtres = self::filtresListe($request);
        try {
            $r = app(BoiteMail::class, ['compte' => $compte])->supprimerPlusieurs($data['dossier'], $data['uids']);
        } catch (MailException $e) {
            return back()->with('error', $e->getMessage());
        }
        Cache::forget($this->cleNonLus($compte));
        $n = $r['nombre'];
        $message = $n === 0 ? 'Aucun message supprimé (déjà supprimés ailleurs ?).'
            : ($r['corbeille'] ? ($n > 1 ? "$n messages déplacés dans la corbeille." : 'Message déplacé dans la corbeille.')
                               : ($n > 1 ? "$n messages supprimés définitivement." : 'Message supprimé définitivement.'));
        return redirect()->route('intranet.mails.index', array_filter(['compte' => $compte->id, 'dossier' => $data['dossier'], 'q' => $data['q'] ?? null, 'page' => $data['page'] ?? null] + $filtres))
            ->with($n ? 'success' : 'error', $message);
    }

    /** Vide la corbeille du compte. */
    public function viderCorbeille(Request $request, MailCompte $compte)
    {
        $this->autoriser($request, $compte);
        try {
            $boite = app(BoiteMail::class, ['compte' => $compte]);
            $n = $boite->viderCorbeille();
            $corbeille = $boite->dossierParRole('trash');
        } catch (MailException $e) {
            return back()->with('error', $e->getMessage());
        }
        return redirect()->route('intranet.mails.index', ['compte' => $compte->id, 'dossier' => $corbeille])
            ->with('success', $n ? ($n > 1 ? "Corbeille vidée : $n messages supprimés définitivement." : 'Corbeille vidée : 1 message supprimé définitivement.') : 'La corbeille était déjà vide.');
    }

    public function marquer(Request $request, MailCompte $compte, int $uid)
    {
        $this->autoriser($request, $compte);
        $data = $request->validate(['dossier' => 'required|string|max:255', 'lu' => 'nullable|boolean', 'suivi' => 'nullable|boolean']);
        try {
            $boite = app(BoiteMail::class, ['compte' => $compte]);
            if ($request->has('lu'))    $boite->marquerLu($data['dossier'], $uid, (bool) $data['lu']);
            if ($request->has('suivi')) $boite->marquerSuivi($data['dossier'], $uid, (bool) $data['suivi']);
        } catch (MailException $e) {
            return back()->with('error', $e->getMessage());
        }
        Cache::forget($this->cleNonLus($compte));

        return $request->boolean('retour_liste')
            ? redirect()->route('intranet.mails.index', ['compte' => $compte->id, 'dossier' => $data['dossier']])
            : back();
    }

    /** Total des non-lus (boîtes de réception de tous les comptes) — badges, mis en cache 2 min. */
    public function nonLus(Request $request)
    {
        $total = 0;
        foreach ($request->user()->comptesMail()->get() as $compte) {
            $total += Cache::remember($this->cleNonLus($compte), 120, function () use ($compte) {
                try {
                    return app(BoiteMail::class, ['compte' => $compte])->nonLus();
                } catch (MailException) {
                    return 0;
                }
            });
        }
        return response()->json(['total' => $total]);
    }

    // ═══ Helpers ═════════════════════════════════════════════

    private function autoriser(Request $request, MailCompte $compte): void
    {
        abort_unless($compte->user_id === $request->user()->id, 403);
    }

    private function compteDemande(Request $request, $comptes): MailCompte
    {
        $id = (int) $request->query('compte', 0);
        return $comptes->firstWhere('id', $id) ?? $comptes->firstWhere('is_default', true) ?? $comptes->first();
    }

    private function cleNonLus(MailCompte $compte): string
    {
        return "mail_non_lus_{$compte->id}";
    }

    private function memoriserNonLus(MailCompte $compte, int $n): void
    {
        Cache::put($this->cleNonLus($compte), $n, 120);
    }

    private function noterSucces(MailCompte $compte): void
    {
        $compte->forceFill(['derniere_connexion_at' => now(), 'derniere_erreur' => null])->saveQuietly();
    }

    private function noterErreur(MailCompte $compte, string $erreur): void
    {
        $compte->forceFill(['derniere_erreur' => $erreur])->saveQuietly();
    }

    private function preremplir(string $mode, array $o, MailCompte $compte): array
    {
        // Les virgules, points-virgules et chevrons d'un nom (« NDONG, Paul ») couperaient l'adresse en deux à la relecture
        $nom = fn(string $n) => trim(preg_replace('/\s+/', ' ', str_replace([',', ';', '<', '>', '"'], ' ', $n)));
        $fmt = fn(array $l) => implode(', ', array_map(fn($a) => $nom($a['nom']) !== '' ? $nom($a['nom']).' <'.$a['email'].'>' : $a['email'], $l));
        $date = $o['date']?->translatedFormat('l j F Y à H:i') ?? '';
        $auteur = $fmt($o['de']);
        $corpsOrigine = $o['html'] ?? nl2br(e($o['texte'] ?? ''));
        // Les images intégrées (data:) sont conservées ; tout le reste du HTML d'origine est cité tel quel
        $corpsOrigine = preg_replace('#<(script|style|iframe|object|embed)\b[^>]*>.*?</\1>#is', '', $corpsOrigine);

        if ($mode === 'transferer') {
            return [
                'sujet' => preg_match('/^(tr|fwd?)\s*:/i', $o['sujet']) ? $o['sujet'] : 'TR : '.$o['sujet'],
                'citation' => '<br><p>---------- Message transféré ----------<br>De : '.e($auteur).'<br>Date : '.e($date).'<br>Objet : '.e($o['sujet']).'<br>À : '.e($fmt($o['a'])).'</p>'.$corpsOrigine,
                'pieces_origine' => $o['pieces'],
            ];
        }

        // Mes adresses (compte et identifiant), comparées sans tenir compte de la casse
        $moi = array_filter(array_unique(array_map('strtolower', [$compte->email, $compte->identifiant])), fn($x) => str_contains($x, '@'));
        $estMoi = fn(array $x) => in_array(strtolower($x['email']), $moi, true);
        $repondreA = $o['repondre_a'] ?: $o['de'];
        // Réponse à un mail que j'ai moi-même envoyé (dossier « Envoyés ») : on répond à ses destinataires, pas à soi
        if ($repondreA && collect($repondreA)->every($estMoi)) $repondreA = $o['a'];
        $a = $repondreA;
        $cc = [];
        if ($mode === 'repondre-tous') {
            $a = array_merge($repondreA, $o['a']);
            $cc = $o['cc'];
        }
        // Sans moi, sans doublon, et une même personne jamais à la fois en « À » et en « Cc »
        $unique = function (array $liste, array $deja = []) use ($estMoi) {
            $vus = array_flip($deja);
            return array_values(array_filter($liste, function ($x) use (&$vus, $estMoi) {
                $cle = strtolower($x['email']);
                if ($estMoi($x) || isset($vus[$cle])) return false;
                return $vus[$cle] = true;
            }));
        };
        $a = $unique($a);
        $cc = $unique($cc, array_map(fn($x) => strtolower($x['email']), $a));
        if (!$a && $mode !== 'transferer') $a = $unique($o['de']);   // mail envoyé à moi seul

        return [
            'a'            => $fmt(array_values($a)),
            'cc'           => $fmt(array_values($cc)),
            'sujet'        => preg_match('/^(re|ré)\s*:/iu', $o['sujet']) ? $o['sujet'] : 'RE : '.$o['sujet'],
            'citation'     => '<br><p>Le '.e($date).', '.e($auteur).' a écrit :</p><blockquote style="margin:0 0 0 .5rem;padding-left:.75rem;border-left:3px solid #CBD5E1;">'.$corpsOrigine.'</blockquote>',
            'en_reponse_a' => $o['message_id'] ?: null,
            'references'   => $o['references'],
        ];
    }

    /**
     * Découpe une liste « Nom <email>, autre@x.fr ; … » en adresses valides.
     * @return array{0: array<int, \Symfony\Component\Mime\Address>, 1: array<int, string>}
     */
    private static function adresses(string $liste): array
    {
        $valides = [];
        $invalides = [];
        foreach (preg_split('/[,;\n]+/', $liste) as $morceau) {
            $morceau = trim($morceau);
            if ($morceau === '') continue;
            $nom = '';
            $email = $morceau;
            if (preg_match('/^(.*)<([^>]+)>$/', $morceau, $m)) {
                $nom = trim($m[1], " \"'");
                $email = trim($m[2]);
            }
            if (filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $valides[] = new \Symfony\Component\Mime\Address($email, $nom);
            } else {
                $invalides[] = $morceau;
            }
        }
        return [$valides, $invalides];
    }
}
