<?php

namespace App\Services\Mail;

use App\Models\Intranet\MailCompte;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Webklex\PHPIMAP\Client;
use Webklex\PHPIMAP\Folder;
use Webklex\PHPIMAP\Message;

/**
 * Accès IMAP à la boîte d'un compte mail professionnel (webklex/php-imap, client en PHP pur).
 *
 * N'utilise pas ext-imap : sa bibliothèque c-client (2007) n'envoie pas le SNI, si bien que
 * Gmail, Microsoft 365, OVH… renvoient un certificat par défaut invalide. Ici la connexion
 * passe par les flux PHP (SNI + vérification du certificat et du nom d'hôte).
 *
 * Les messages sont lus en direct sur le serveur (pas de copie locale) et identifiés
 * par leur UID IMAP dans un dossier.
 */
class BoiteMail
{
    /** Noms de dossiers usuels par rôle (comparaison insensible à la casse, sur le dernier segment). */
    private const ROLES = [
        'sent'   => ['sent', 'sent items', 'sent messages', 'sent mail', 'envoyés', 'éléments envoyés', 'messages envoyés'],
        'drafts' => ['drafts', 'brouillons'],
        'trash'  => ['trash', 'deleted items', 'deleted messages', 'corbeille', 'éléments supprimés', 'bin'],
        'spam'   => ['spam', 'junk', 'junk e-mail', 'junk email', 'courrier indésirable', 'indésirables'],
    ];

    private const LIBELLES = ['inbox' => 'Boîte de réception', 'sent' => 'Envoyés', 'drafts' => 'Brouillons', 'trash' => 'Corbeille', 'spam' => 'Indésirables'];
    private const ICONES   = ['inbox' => 'fa-inbox', 'sent' => 'fa-paper-plane', 'drafts' => 'fa-file-pen', 'trash' => 'fa-trash', 'spam' => 'fa-ban', 'autre' => 'fa-folder'];

    private ?Client $client = null;
    /** @var array<string, Folder>|null nom complet décodé → dossier */
    private ?array $dossiersImap = null;
    private ?array $dossiersCache = null;

    public function __construct(private MailCompte $compte) {}

    public function __destruct()
    {
        try {
            $this->client?->disconnect();
        } catch (\Throwable) {
        }
    }

    // ═══ Connexion ═══════════════════════════════════════════

    /** Paramètres de connexion webklex (surchargeable pour les tests). */
    protected function configCompte(): array
    {
        return [
            'host'          => $this->compte->serveur_entrant,
            'port'          => (int) $this->compte->port_entrant,
            'encryption'    => $this->compte->ssl_entrant ? 'ssl' : 'starttls',
            'validate_cert' => true,
            'username'      => $this->compte->identifiant,
            'password'      => (string) $this->compte->mot_de_passe,
            'protocol'      => 'imap',
            'timeout'       => 20,
        ];
    }

    protected function client(): Client
    {
        if ($this->client) return $this->client;

        // ClientImap : s'identifie comme un webmail (AUTHENTICATE PLAIN), tout caractère de mot de passe passe
        $client = new ClientImap(\Webklex\PHPIMAP\Config::make([
            'default'  => 'compte',
            'accounts' => ['compte' => $this->configCompte()],
            'options'  => ['fetch_order' => 'desc', 'soft_fail' => true],
            // iconv : ne dépend pas d'ext-imap (absente de PHP ≥ 8.4)
            'decoding' => ['options' => ['header' => 'iconv', 'message' => 'iconv', 'attachment' => 'iconv']],
        ]));

        try {
            $client->connect();
        } catch (\Throwable $e) {
            throw new MailException(self::messageErreur(self::chaine($e)), 0, $e);
        }
        return $this->client = $client;
    }

    /** Exécute une opération IMAP en convertissant les erreurs en MailException lisible. */
    private function imap(callable $fn): mixed
    {
        try {
            return $fn();
        } catch (MailException $e) {
            throw $e;
        } catch (\Throwable $e) {
            throw new MailException(self::messageErreur(self::chaine($e)), 0, $e);
        }
    }

    /** Teste la connexion IMAP ; retourne le nombre de messages de la boîte de réception. */
    public function tester(): int
    {
        return $this->imap(fn() => (int) ($this->dossierImap('INBOX')->examine()['exists'] ?? 0));
    }

    public function nonLus(string $dossier = 'INBOX'): int
    {
        return $this->imap(fn() => (int) ($this->dossierImap($dossier)->status()['unseen'] ?? 0));
    }

    // ═══ Dossiers ═════════════════════════════════════════════

    /** @return array<string, Folder> */
    private function dossiersImap(): array
    {
        if ($this->dossiersImap !== null) return $this->dossiersImap;

        $res = [];
        foreach ($this->imap(fn() => $this->client()->getFolders(false)) as $f) {
            $res[$f->full_name] = $f;
        }
        return $this->dossiersImap = $res;
    }

    private function dossierImap(string $nom): Folder
    {
        $dossiers = $this->dossiersImap();
        $f = $dossiers[$nom] ?? null;
        // INBOX est insensible à la casse (RFC 3501)
        if (!$f && strcasecmp($nom, 'INBOX') === 0) {
            foreach ($dossiers as $cle => $d) if (strcasecmp($cle, 'INBOX') === 0) { $f = $d; break; }
        }
        if (!$f) throw new MailException("Dossier « {$nom} » introuvable sur le serveur.");
        return $f;
    }

    /** @return array<int, array{nom:string, libelle:string, role:string, icone:string}> */
    public function dossiers(): array
    {
        if ($this->dossiersCache !== null) return $this->dossiersCache;

        $dossiers = [];
        foreach ($this->dossiersImap() as $nom => $f) {
            if ($f->no_select) continue;
            $role = $this->role($nom, $f->delimiter ?: '/');
            $dossiers[] = [
                'nom'     => $nom,
                'libelle' => self::LIBELLES[$role] ?? $f->name,
                'role'    => $role,
                'icone'   => self::ICONES[$role] ?? self::ICONES['autre'],
            ];
        }

        // Boîte de réception, puis dossiers système, puis le reste par ordre alphabétique
        $ordre = ['inbox' => 0, 'drafts' => 1, 'sent' => 2, 'spam' => 3, 'trash' => 4, 'autre' => 5];
        usort($dossiers, fn($a, $b) => [$ordre[$a['role']], $a['nom']] <=> [$ordre[$b['role']], $b['nom']]);

        // Deux dossiers de même rôle (ex. « Junk » et « Spam ») : le second garde son nom réel
        $vus = [];
        foreach ($dossiers as &$d) {
            if (isset($vus[$d['libelle']])) {
                $parts = explode('/', str_replace('.', '/', $d['nom']));
                $d['libelle'] .= ' ('.end($parts).')';
            }
            $vus[$d['libelle']] = true;
        }
        unset($d);

        return $this->dossiersCache = $dossiers;
    }

    public function dossierParRole(string $role): ?string
    {
        foreach ($this->dossiers() as $d) {
            if ($d['role'] === $role) return $d['nom'];
        }
        return null;
    }

    private function role(string $nom, string $delimiteur): string
    {
        if (strcasecmp($nom, 'INBOX') === 0) return 'inbox';
        $parts = explode($delimiteur, $nom);
        $dernier = mb_strtolower(end($parts));
        foreach (self::ROLES as $role => $noms) {
            if (in_array($dernier, $noms, true)) return $role;
        }
        return 'autre';
    }

    // ═══ Liste ════════════════════════════════════════════════

    /** Tris proposés : clé => [critère IMAP SORT, ordre inverse ?]. */
    public const TRIS = [
        'date_desc'  => ['DATE', true],
        'date_asc'   => ['DATE', false],
        'de_asc'     => ['FROM', false],
        'de_desc'    => ['FROM', true],
        'objet_asc'  => ['SUBJECT', false],
        'objet_desc' => ['SUBJECT', true],
    ];

    /** Sans tri côté serveur, au-delà de ce nombre de résultats le tri par expéditeur / objet n'est pas fait (trop lent). */
    private const TRI_LOCAL_MAX = 400;

    /**
     * Messages d'un dossier, filtrés et triés (par défaut du plus récent au plus ancien).
     * $filtres : de (adresse ou nom du correspondant), objet, du / au (AAAA-MM-JJ),
     *            sens = 'a' pour les dossiers d'envoi (le correspondant est alors le destinataire).
     * @return array{total:int, messages:array<int, array>, tri_limite:bool}
     */
    public function lister(string $dossier, int $page = 1, int $parPage = 25, ?string $recherche = null, array $filtres = [], string $tri = 'date_desc'): array
    {
        return $this->imap(function () use ($dossier, $page, $parPage, $recherche, $filtres, $tri) {
            $folder = $this->dossierImap($dossier);
            $tri = isset(self::TRIS[$tri]) ? $tri : 'date_desc';

            $requete = $folder->query();
            $propre = fn($v) => trim(preg_replace('/["\\\\\x00-\x1F]+/u', ' ', (string) $v));
            $criteres = 0;
            if (($r = $propre($recherche)) !== '') { $requete->whereText($r); $criteres++; }
            $versA = ($filtres['sens'] ?? 'de') === 'a';
            if (($v = $propre($filtres['de'] ?? '')) !== '') { $versA ? $requete->whereTo($v) : $requete->whereFrom($v); $criteres++; }
            if (($v = $propre($filtres['objet'] ?? '')) !== '') { $requete->whereSubject($v); $criteres++; }
            // Date du mail (en-tête Date, celle affichée), pas la date de réception sur le serveur
            if ($d = self::jour($filtres['du'] ?? null)) { $requete->where('CUSTOM SENTSINCE '.$d->format('d-M-Y')); $criteres++; }
            if ($d = self::jour($filtres['au'] ?? null)) { $requete->where('CUSTOM SENTBEFORE '.$d->copy()->addDay()->format('d-M-Y')); $criteres++; }
            if (!$criteres) $requete->whereAll();

            $uids = $requete->search()->map(fn($u) => (int) $u)->values()->all();
            [$uids, $triLimite] = $this->trier($folder, $requete->getRawQuery() ?: 'ALL', $uids, $tri, $versA);
            $total = count($uids);
            $tranche = array_slice($uids, ($page - 1) * $parPage, $parPage);
            if (!$tranche) return ['total' => $total, 'messages' => [], 'tri_limite' => $triLimite];

            $parUid = [];
            $msgs = $folder->query()->whereUidIn($tranche)->setFetchBody(false)->leaveUnread()->get();
            foreach ($msgs as $m) $parUid[(int) $m->getUid()] = $m;

            $messages = [];
            foreach ($tranche as $uid) {
                $m = $parUid[$uid] ?? null;
                if (!$m) continue;
                $type = strtolower((string) $m->getHeader()?->get('content_type'));
                $mid = trim((string) $m->getMessageId(), '<> ');
                $messages[] = [
                    'uid'     => $uid,
                    'message_id' => $mid !== '' ? '<'.$mid.'>' : null,
                    'sujet'   => trim((string) $m->getSubject()) ?: '(sans objet)',
                    'de'      => self::adresses($m->getFrom(), $m, 'from')[0] ?? ['nom' => '', 'email' => ''],
                    'a'       => self::adresses($m->getTo(), $m, 'to')[0] ?? ['nom' => '', 'email' => ''],
                    'date'    => self::date($m),
                    'vu'      => $m->hasFlag('seen'),
                    'suivi'   => $m->hasFlag('flagged'),
                    'repondu' => $m->hasFlag('answered'),
                    // Sans télécharger le corps : multipart/mixed ≈ présence de pièces jointes
                    'pieces'  => str_contains($type, 'multipart/mixed'),
                ];
            }
            return ['total' => $total, 'messages' => $messages, 'tri_limite' => $triLimite];
        });
    }

    /**
     * Ordonne les UID trouvés avec la commande SORT du serveur (RFC 5256) si elle existe. Sinon : date → ordre
     * d'arrivée (UID) ; expéditeur / objet → tri ici en lisant les en-têtes, jusqu'à TRI_LOCAL_MAX résultats.
     * @return array{0: int[], 1: bool} UID triés, tri demandé non appliqué (trop de résultats)
     */
    private function trier(Folder $folder, string $criteres, array $uids, string $tri, bool $versA = false): array
    {
        [$cle, $inverse] = self::TRIS[$tri];
        if ($cle === 'FROM' && $versA) $cle = 'TO';
        $parUid = function () use ($uids, $inverse) { $inverse ? rsort($uids) : sort($uids); return [$uids, false]; };
        if (count($uids) < 2) return $parUid();

        $connexion = $this->client()->getConnection();
        try {
            $capacites = array_map('strtoupper', array_filter(\Illuminate\Support\Arr::flatten((array) $connexion->getCapabilities()->validatedData()), 'is_string'));
        } catch (\Throwable) {
            $capacites = [];
        }
        if (in_array('SORT', $capacites, true)) {
            // Nom affiché plutôt que l'adresse quand le serveur sait le faire (RFC 5957), comme dans la liste
            if ($cle !== 'SUBJECT' && in_array('SORT=DISPLAY', $capacites, true)) $cle = 'DISPLAY'.$cle;
            try {
                $reponse = $connexion->requestAndResponse('UID SORT', ['('.($inverse ? 'REVERSE ' : '').$cle.')', 'UTF-8', $criteres]);
                foreach ((array) $reponse->data() as $ligne) {
                    if (is_array($ligne) && ($ligne[0] ?? null) === 'SORT') {
                        return [array_map('intval', array_slice($ligne, 1)), false];
                    }
                }
            } catch (\Throwable) {
                // serveur qui annonce SORT mais le refuse : tri local ci-dessous
            }
        }

        $cle = preg_replace('/^DISPLAY/', '', $cle);
        if ($cle === 'DATE') return $parUid();
        if (count($uids) > self::TRI_LOCAL_MAX) {
            rsort($uids);
            return [$uids, true];
        }
        $valeurs = [];
        foreach ($folder->query()->whereUidIn($uids)->setFetchBody(false)->leaveUnread()->get() as $m) {
            $valeurs[(int) $m->getUid()] = $cle !== 'SUBJECT'
                ? (function ($a) { return mb_strtolower(($a['nom'] ?? '') !== '' ? $a['nom'] : ($a['email'] ?? '')); })(self::adresses($cle === 'TO' ? $m->getTo() : $m->getFrom(), $m, $cle === 'TO' ? 'to' : 'from')[0] ?? [])
                : mb_strtolower(preg_replace('/^\s*((re|fwd?|tr|réf)\s*:\s*)+/iu', '', (string) $m->getSubject()));
        }
        usort($uids, function ($x, $y) use ($valeurs, $inverse) {
            $c = strnatcasecmp($valeurs[$x] ?? '', $valeurs[$y] ?? '') ?: $x <=> $y;
            return $inverse ? -$c : $c;
        });
        return [$uids, false];
    }

    private static function jour(?string $valeur): ?Carbon
    {
        if (!$valeur || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $valeur)) return null;
        try { return Carbon::createFromFormat('Y-m-d', $valeur)->startOfDay(); } catch (\Throwable) { return null; }
    }

    // ═══ Lecture ══════════════════════════════════════════════

    private function message(string $dossier, int $uid, bool $corps = true): Message
    {
        $m = $this->dossierImap($dossier)->query()->setFetchBody($corps)->leaveUnread()->getMessageByUid($uid);
        if (!$m || !$m->getUid()) throw new MailException('Message introuvable (il a peut-être été déplacé ou supprimé).');
        return $m;
    }

    /** Lit un message complet et le marque comme lu côté serveur. */
    /**
     * Message complet. Gardé 10 minutes : l'afficher (page + aperçu du corps) puis y répondre ne le
     * télécharge qu'une fois depuis le serveur IMAP (un uid ne change pas de contenu).
     */
    public function lire(string $dossier, int $uid, bool $marquerLu = true): array
    {
        $cle = $this->cleLecture($dossier, $uid);
        if (is_array($enCache = Cache::get($cle))) return $enCache;
        $mail = $this->lireServeur($dossier, $uid, $marquerLu);
        // Messages très lourds (images intégrées) : pas de mise en cache
        // (pas de cache sans marquage : la lecture suivante par le titulaire doit marquer le mail comme lu)
        if ($marquerLu && strlen((string) $mail['html']) + strlen((string) $mail['texte']) < 6_000_000) Cache::put($cle, $mail, now()->addMinutes(10));
        return $mail;
    }

    private function cleLecture(string $dossier, int $uid): string
    {
        return 'mail_lu:'.$this->compte->id.':'.md5($dossier).':'.$uid;
    }

    protected function lireServeur(string $dossier, int $uid, bool $marquerLu = true): array
    {
        return $this->imap(function () use ($dossier, $uid, $marquerLu) {
            $m = $this->message($dossier, $uid);

            $html  = $m->hasHTMLBody() ? $m->getHTMLBody() : null;
            $texte = $m->hasTextBody() ? $m->getTextBody() : null;

            $pieces = [];
            foreach ($m->getAttachments() as $a) {
                $mime = strtolower(explode(';', (string) ($a->content_type ?: 'application/octet-stream'))[0]);
                // Image intégrée référencée par Content-ID → data URI (≤ 2 Mo), pas une pièce jointe
                if ($html !== null && $a->id && str_contains($html, 'cid:'.$a->id) && str_starts_with($mime, 'image/') && strlen($a->content) < 2_000_000) {
                    $html = str_ireplace('cid:'.$a->id, 'data:'.$mime.';base64,'.base64_encode($a->content), $html);
                    continue;
                }
                $pieces[] = [
                    'partie' => (string) $a->part_number,
                    'nom'    => $a->name ?: ($a->filename ?: 'piece-jointe-'.$a->part_number),
                    'mime'   => $mime,
                    'taille' => (int) ($a->size ?: strlen((string) $a->content)),
                ];
            }

            if ($marquerLu) $m->setFlag('Seen');   // consultation par le super-admin : le mail reste non lu

            return [
                'uid'         => $uid,
                'dossier'     => $dossier,
                'sujet'       => trim((string) $m->getSubject()) ?: '(sans objet)',
                'de'          => self::adresses($m->getFrom(), $m, 'from'),
                'repondre_a'  => self::adresses($m->getReplyTo(), $m, 'reply-to'),
                'a'           => self::adresses($m->getTo(), $m, 'to'),
                'cc'          => self::adresses($m->getCc(), $m, 'cc'),
                'date'        => self::date($m),
                'message_id'  => ($id = trim((string) $m->getMessageId(), '<> ')) !== '' ? '<'.$id.'>' : '',
                'references'  => self::references($m) ?: null,
                'en_reponse_a'=> ($irt = trim((string) $m->getInReplyTo(), '<> ')) !== '' ? '<'.$irt.'>' : null,
                'html'        => $html,
                'texte'       => $texte,
                'pieces'      => $pieces,
                'suivi'       => $m->hasFlag('flagged'),
            ];
        });
    }

    /** Contenu d'une pièce jointe : [nom, mime, données]. */
    public function piece(string $dossier, int $uid, string $partie): array
    {
        return $this->imap(function () use ($dossier, $uid, $partie) {
            foreach ($this->message($dossier, $uid)->getAttachments() as $a) {
                if ((string) $a->part_number === $partie) {
                    $mime = strtolower(explode(';', (string) ($a->content_type ?: 'application/octet-stream'))[0]);
                    return [$a->name ?: ($a->filename ?: 'piece-jointe'), $mime, (string) $a->content];
                }
            }
            throw new MailException('Pièce jointe introuvable.');
        });
    }

    /** Plusieurs pièces jointes en une seule lecture du message : partie → [nom, mime, données]. */
    public function pieces(string $dossier, int $uid, array $parties): array
    {
        return $this->imap(function () use ($dossier, $uid, $parties) {
            $res = [];
            foreach ($this->message($dossier, $uid)->getAttachments() as $a) {
                $partie = (string) $a->part_number;
                if (!in_array($partie, $parties, true)) continue;
                $mime = strtolower(explode(';', (string) ($a->content_type ?: 'application/octet-stream'))[0]);
                $res[$partie] = [$a->name ?: ($a->filename ?: 'piece-jointe'), $mime, (string) $a->content];
            }
            return $res;
        });
    }

    // ═══ Actions ══════════════════════════════════════════════

    public function marquerLu(string $dossier, int $uid, bool $lu): void
    {
        Cache::forget($this->cleLecture($dossier, $uid));   // la prochaine ouverture repasse par le serveur (et remet « lu »)
        $this->imap(function () use ($dossier, $uid, $lu) {
            $m = $this->message($dossier, $uid, false);
            $lu ? $m->setFlag('Seen') : $m->unsetFlag('Seen');
        });
    }

    public function marquerSuivi(string $dossier, int $uid, bool $suivi): void
    {
        Cache::forget($this->cleLecture($dossier, $uid));
        $this->imap(function () use ($dossier, $uid, $suivi) {
            $m = $this->message($dossier, $uid, false);
            $suivi ? $m->setFlag('Flagged') : $m->unsetFlag('Flagged');
        });
    }

    /** Déplace vers la corbeille ; supprime définitivement si on est déjà dans la corbeille. */
    public function supprimer(string $dossier, int $uid): void
    {
        Cache::forget($this->cleLecture($dossier, $uid));
        $this->imap(function () use ($dossier, $uid) {
            $m = $this->message($dossier, $uid, false);
            $corbeille = $this->dossierParRole('trash');

            if ($corbeille && $corbeille !== $dossier) {
                if (!$m->move($this->dossierImap($corbeille)->path, true, true)) {
                    throw new MailException('Déplacement vers la corbeille impossible.');
                }
            } else {
                $m->delete(true);
            }
        });
    }

    /**
     * Supprime plusieurs messages d'un dossier en une commande : vers la corbeille, ou définitivement
     * si on est déjà dans la corbeille (ou s'il n'y en a pas).
     * @return array{nombre:int, corbeille:bool}
     */
    public function supprimerPlusieurs(string $dossier, array $uids): array
    {
        $uids = array_values(array_unique(array_filter(array_map('intval', $uids), fn($u) => $u > 0)));
        foreach ($uids as $uid) Cache::forget($this->cleLecture($dossier, $uid));
        $corbeille = $this->dossierParRole('trash');
        $versCorbeille = $corbeille && $corbeille !== $dossier;
        if (!$uids) return ['nombre' => 0, 'corbeille' => $versCorbeille];

        return $this->imap(function () use ($dossier, $uids, $corbeille, $versCorbeille) {
            $source = $this->dossierImap($dossier);
            // Seulement les messages encore présents (un autre appareil a pu les supprimer entre-temps)
            $presents = $source->query()->whereUidIn($uids)->search()->map(fn($u) => (int) $u)->intersect($uids)->values()->all();
            if (!$presents) return ['nombre' => 0, 'corbeille' => $versCorbeille];

            $this->client()->openFolder($source->path, true);
            $imap = $this->client()->getConnection();
            if ($versCorbeille) {
                if (!$imap->moveManyMessages($presents, $this->dossierImap($corbeille)->path)->boolean()) {
                    throw new MailException('Déplacement vers la corbeille impossible.');
                }
            } else {
                foreach ($presents as $uid) $imap->store(['\\Deleted'], $uid, $uid);
                $imap->expunge();
            }
            return ['nombre' => count($presents), 'corbeille' => $versCorbeille];
        });
    }

    /** Vide la corbeille : supprime définitivement tous ses messages. Retourne leur nombre. */
    public function viderCorbeille(): int
    {
        $corbeille = $this->dossierParRole('trash');
        if (!$corbeille) throw new MailException('Aucune corbeille sur ce compte de messagerie.');
        $uids = $this->imap(fn() => $this->dossierImap($corbeille)->query()->whereAll()->search()->map(fn($u) => (int) $u)->all());
        return $this->supprimerPlusieurs($corbeille, $uids)['nombre'];
    }

    /**
     * Enregistre un brouillon dans le dossier « Brouillons » et supprime la version précédente.
     * @return array{uid:int, dossier:string}
     */
    public function enregistrerBrouillon(string $mime, string $messageId, ?int $ancienUid = null): array
    {
        $dossier = $this->dossierParRole('drafts');
        if (!$dossier) throw new MailException('Dossier « Brouillons » introuvable sur le serveur de messagerie.');
        return $this->imap(function () use ($dossier, $mime, $messageId, $ancienUid) {
            $f = $this->dossierImap($dossier);
            $f->appendMessage($mime, ['\\Seen', '\\Draft']);
            $nouveau = $f->query()->whereMessageId('<'.trim($messageId, '<>').'>')->setFetchBody(false)->leaveUnread()->get()->first();
            if ($ancienUid && (int) $nouveau?->getUid() !== $ancienUid) {
                try { $this->supprimerBrouillon($ancienUid); } catch (MailException) {}   // déjà supprimé ailleurs : sans importance
            }
            return ['uid' => (int) $nouveau?->getUid(), 'dossier' => $dossier];
        });
    }

    /** Supprime définitivement un brouillon (sans passer par la corbeille). */
    public function supprimerBrouillon(int $uid): void
    {
        $dossier = $this->dossierParRole('drafts');
        if (!$dossier || !$uid) return;
        Cache::forget($this->cleLecture($dossier, $uid));
        $this->imap(function () use ($dossier, $uid) {
            $m = $this->dossierImap($dossier)->query()->setFetchBody(false)->leaveUnread()->getMessageByUid($uid);
            $m?->delete(true);
        });
    }

    /** Copie un message envoyé (MIME brut) dans le dossier « Envoyés », s'il existe. */
    public function ajouterAuxEnvoyes(string $mime): bool
    {
        $envoyes = $this->dossierParRole('sent');
        if (!$envoyes) return false;
        try {
            $this->dossierImap($envoyes)->appendMessage($mime, ['\\Seen']);
            return true;
        } catch (\Throwable) {
            return false;
        }
    }

    // ═══ Décodage ═════════════════════════════════════════════

    /** @return array<int, array{nom:string, email:string}> */
    private static function adresses($attribut, ?Message $m = null, string $champ = ''): array
    {
        $noms = $m && $champ !== '' ? self::nomsEnTete($m, $champ) : [];
        $res = [];
        foreach ($attribut?->all() ?? [] as $a) {
            if (!is_object($a) || empty($a->mail) || !str_contains($a->mail, '@')) continue;
            $email = strtolower($a->mail);
            $res[] = ['nom' => $noms[$email] ?? trim((string) $a->personal, " \"'"), 'email' => $email];
        }
        return $res;
    }

    /**
     * Noms affichés lus dans l'en-tête brut (From, To…) et décodés par iconv : sans l'extension imap,
     * la bibliothèque perd les lettres accentuées des noms encodés (« Zoé » → « Zo »).
     * @return array<string, string> adresse → nom
     */
    private static function nomsEnTete(Message $m, string $champ): array
    {
        try {
            $brut = (string) $m->getHeader()?->raw;
        } catch (\Throwable) {
            return [];
        }
        if ($brut === '' || !preg_match('/^'.preg_quote($champ, '/').':(.*(?:\r?\n[ \t].*)*)/im', $brut, $r)) return [];
        $ligne = @iconv_mime_decode('X:'.preg_replace('/\r?\n[ \t]+/', ' ', $r[1]), ICONV_MIME_DECODE_CONTINUE_ON_ERROR, 'UTF-8');
        if (!is_string($ligne) || !mb_check_encoding($ligne, 'UTF-8')) return [];
        $noms = [];
        preg_match_all('/(?:"((?:[^"\\\\]|\\\\.)*)"|([^,<>"]*?))\s*<([^<>@\s]+@[^<>\s]+)>/u', substr($ligne, 2), $t, PREG_SET_ORDER);
        foreach ($t as $x) {
            $nom = trim(stripslashes(($x[1] ?? '') !== '' ? $x[1] : ($x[2] ?? '')), " \t'");
            if ($nom !== '') $noms[strtolower(trim($x[3]))] = $nom;
        }
        return $noms;
    }

    private static function date(Message $m): ?Carbon
    {
        try {
            $d = $m->getDate()?->first();
            return $d ? Carbon::instance($d)->setTimezone(config('app.timezone')) : null;
        } catch (\Throwable) {
            return null;
        }
    }

    private static function references(Message $m): string
    {
        $refs = $m->getReferences()?->all() ?? [];
        return implode(' ', array_map(fn($r) => '<'.trim((string) $r, '<> ').'>', array_filter($refs)));
    }

    /** Concatène les messages de la chaîne d'exceptions (la cause réelle est souvent en « previous »). */
    private static function chaine(\Throwable $e): string
    {
        $msgs = [];
        for ($x = $e; $x; $x = $x->getPrevious()) $msgs[] = $x->getMessage();
        return implode(' | ', array_unique(array_filter($msgs)));
    }

    /** Message d'erreur lisible à partir de l'erreur de connexion IMAP. */
    public static function messageErreur(string $erreur): string
    {
        $e = strtolower($erreur);
        return match (true) {
            str_contains($e, 'certificate') || str_contains($e, 'ssl operation failed') || str_contains($e, 'crypto')
                => "Certificat SSL du serveur invalide ou non reconnu : vérifiez l'adresse exacte du serveur (elle doit correspondre au certificat), le port et le chiffrement.",
            str_contains($e, 'authenticat') || str_contains($e, 'login') || str_contains($e, 'credentials') || str_contains($e, 'no such user')
                => "Identifiant ou mot de passe refusé par le serveur. (Gmail / Outlook : utilisez un mot de passe d'application.)",
            str_contains($e, 'getaddrinfo') || str_contains($e, 'name or service') || str_contains($e, 'nodename')
                => "Serveur introuvable : vérifiez l'adresse du serveur IMAP.",
            str_contains($e, 'connect') || str_contains($e, 'timed out') || str_contains($e, 'timeout') || str_contains($e, 'refused')
                => "Serveur injoignable : vérifiez l'adresse du serveur, le port et le chiffrement.",
            default => 'Erreur IMAP : '.$erreur,
        };
    }
}
