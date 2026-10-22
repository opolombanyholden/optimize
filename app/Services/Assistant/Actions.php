<?php

namespace App\Services\Assistant;

use App\Models\Intranet\Evenement;
use App\Models\Intranet\Note;
use App\Models\Intranet\Tache;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Actions d'OKULA : créer une tâche, planifier une réunion, prendre une note, préparer un mail.
 * Chaque action est d'abord PROPOSÉE (récapitulatif) puis exécutée seulement après confirmation,
 * avec les droits de l'utilisateur.
 */
class Actions
{
    private const JOURS = 'lundi|mardi|mercredi|jeudi|vendredi|samedi|dimanche';
    private const MOIS = 'janvier|f[ée]vrier|mars|avril|mai|juin|juillet|ao[ûu]t|septembre|octobre|novembre|d[ée]cembre';

    public function __construct(private User $u, private Voix $v) {}

    /**
     * Reconnaît une demande d'action et prépare la proposition.
     * @return array{type:string, champs:array, recap:array, manque?:string, refus?:string}|null
     */
    public function detecter(string $question): ?array
    {
        $n = Comprehension::normaliser($question);
        $o = $this->sansPolitesse($question);

        if (preg_match('/\b(?:planifie|planifier|planifiez|organise|organiser|organisez|programme|programmer|programmez|cale|caler|calez|prevois|prevoir|prevoyez|fixe|fixer|fixez|cree|creer|creez|ajoute|ajouter|ajoutez|mets|mettre|mettez)\b.*\b(?:reunion|rendez vous|rdv|point|seance|entretien|rencontre)\b/', $n)
            || preg_match('/^(?:une )?(?:reunion|rdv|rendez vous|point) avec\b/', $n)) {
            return $this->reunion($o, $n);
        }
        if (preg_match('/\b(?:ecris|ecrire|ecrivez|redige|rediger|redigez|envoie|envoyer|envoyez|prepare|preparer|preparez)\b.*\b(?:mail|email|e mail|courriel|message)\b/', $n)) {
            return $this->mail($o, $n);
        }
        if (preg_match('/\b(?:cree|creer|creez|ajoute|ajouter|ajoutez|enregistre|enregistrer|programme|nouvelle)\b.*\btache\b/', $n)
            || preg_match('/^(?:rappelle moi|rappelez moi|n oublie pas|noublie pas|n oubliez pas|pense a|pensez a|il faut que je|tache)\b/', $n)
            || preg_match('/\b(?:me|m) rappeler (?:de|d)\b/', $n)
            || preg_match('/\bajoute a mes taches\b/', $n)) {
            return $this->tache($o, $n);
        }
        if (preg_match('/^(?:note|notez|prends note|prenez note|retiens|retenez|memo|memorise|memorisez)\b/', $n)
            || preg_match('/\b(?:ajoute|ajouter|cree|creer|ecris) (?:une )?note\b/', $n) || preg_match('/\bdans mon bloc notes\b/', $n)) {
            return $this->note($o);
        }
        return null;
    }

    /**
     * Complète ou corrige une action en attente avec la réponse de l'utilisateur :
     * jour manquant d'une réunion, « plutôt à 11 h », « non, pour lundi », nouvelle échéance d'une tâche.
     */
    public function completer(array $action, string $reponse): ?array
    {
        $d = Dates::extraire(Comprehension::normaliser($reponse));
        if (!$d['date'] && !$d['heure']) return null;
        $champs = $action['champs'];
        if ($action['type'] === 'reunion') {
            if ($d['date']) $champs['date'] = $d['date']->toDateString();
            if ($d['heure']) $champs['heure'] = $d['heure'];
            if (empty($champs['date'])) return null;
            $champs['heure'] ??= '09:00';
            return $this->propositionReunion($champs);
        }
        if ($action['type'] === 'tache' && $d['date']) {
            $champs['echeance'] = $d['date']->toDateString();
            $action['champs'] = $champs;
            $action['recap']['Échéance'] = Str::ucfirst(Dates::libelle($d['date']));
            unset($action['statut']);
            return $action;
        }
        return null;
    }

    // ── Tâche ──────────────────────────────────────────────

    private function tache(string $o, string $n): array
    {
        if (!$this->u->can('create:tache_intranet')) return $this->refus('créer des tâches');
        $t = preg_replace([
            "/^.*?\\b(?:cr[ée]+r?|cr[ée]ez|ajoute[rz]?|enregistre[rz]?|programme[rz]?)\\s+(?:moi\\s+)?(?:une|la|un|ma)?\\s*(?:nouvelle\\s+)?t[âa]che\\s*(?:pour\\s+moi)?\\s*(?:qui\\s+consiste\\s+[àa]|intitul[ée]+e?|appel[ée]+e?)?\\s*[:\\-–]?\\s*/iu",
            "/^(?:rappelle[sz]?[- ]moi|rappelez[- ]moi|me\\s+rappeler|n'?oublie[sz]? pas|pense[sz]? [àa]|il faut que je|t[âa]che\\s*:)\\s*(?:de\\s+|d'|que\\s+)?/iu",
            "/\\s*(?:,\\s*)?(?:ajoute|ajouter)\\s+[àa]\\s+mes\\s+t[âa]ches\\s*/iu",
        ], '', $o, 1);
        $priorite = preg_match('/\b(?:urgent|urgente|tres important|en urgence)\b/', $n) ? 'Urgente' : (preg_match('/\b(?:prioritaire|important|importante|en priorite|priorite haute)\b/', $n) ? 'Haute' : 'Normal');
        $t = preg_replace('/\s*(?:,\s*)?(?:c\'est\s+)?(?:tr[èe]s\s+)?(?:urgente?|prioritaire|importante?|en\s+priorit[ée]|en\s+urgence)\b/iu', '', $t);
        [$t, $personne] = $this->extrairePersonne($t);
        $t = $this->sansDates($t);
        $d = Dates::extraire($n);
        $titre = $this->propre($t);
        if ($titre === '') return ['type' => 'aide', 'texte' => $this->v->t('Quel est l\'intitulé de la tâche ? Par exemple : « Crée une tâche : relancer le fournisseur pour vendredi ».', 'Quel est l\'intitulé de la tâche ? Par exemple : « Crée une tâche : relancer le fournisseur pour vendredi ».')];

        $resp = $personne['user'] ?? $this->u;
        $champs = ['titre' => Str::limit($titre, 250, ''), 'echeance' => $d['date']?->toDateString(), 'priorite' => $priorite, 'responsable_id' => $resp->id];
        return [
            'type' => 'tache', 'champs' => $champs,
            'recap' => array_filter([
                'Tâche' => $champs['titre'],
                'Échéance' => $d['date'] ? Str::ucfirst(Dates::libelle($d['date'])) : 'Sans échéance',
                'Priorité' => $priorite,
                'Responsable' => $resp->id === $this->u->id ? $this->v->t('Vous', 'Toi') : trim($resp->prenoms.' '.$resp->name),
            ]),
            'note' => isset($personne['inconnu']) ? 'Je n\'ai pas trouvé « '.$personne['inconnu'].' » dans l\'annuaire : la tâche '.$this->v->t('vous', 'te').' sera attribuée.' : null,
        ];
    }

    // ── Réunion ────────────────────────────────────────────

    private function reunion(string $o, string $n): array
    {
        if (!$this->u->can('create:evenement')) return $this->refus('planifier des réunions dans l\'agenda');
        $d = Dates::extraire($n);
        $duree = 60;
        if (preg_match('/\bpendant (\d{1,2}) ?(?:h|heures?)(?: ?(\d{2}))?\b|\b(\d{1,2}) ?h ?(\d{2})? de duree\b/', $n, $m)) $duree = ((int) (($m[1] ?? '') !== '' ? $m[1] : $m[3])) * 60 + (int) (($m[1] ?? '') !== '' ? ($m[2] ?? 0) : ($m[4] ?? 0));
        elseif (preg_match('/\b(?:pendant |de )?(\d{2,3}) ?min(?:utes?)?\b/', $n, $m)) $duree = (int) $m[1];
        elseif (preg_match('/\b(?:pendant )?une demi heure\b/', $n)) $duree = 30;
        elseif (preg_match('/\b(?:pendant |d )?une heure et demie\b/', $n)) $duree = 90;
        elseif (preg_match('/\bpendant (?:deux|2) heures\b/', $n)) $duree = 120;
        $duree = max(15, min(600, $duree));

        // Participants : « avec Paul et Marie »
        $participants = []; $inconnus = [];
        if (preg_match("/\\bavec\\s+(.+?)(?=\\s+(?:(?:en|par|via|sur)\\s+(?:visio|teams|zoom|meet|skype|webex)|dans\\s+(?:la|le|l'|les)\\b|au\\s+bureau|en\\s+salle|sur|pour|au sujet|[àa] propos|concernant|afin|demain|apr[èe]s|aujourd|ce\\s|cette|la semaine|le\\s+\\d|le\\s+(?:".self::JOURS.")|(?:".self::JOURS.")|[àa]\\s+\\d|vers|dans\\s+\\d|pendant|d'une|de\\s+\\d)|[,.;!?]|$)/iu", $o, $m)) {
            foreach (preg_split('/\s*(?:,|\bet\b|&)\s*/iu', $m[1]) as $nom) {
                $nom = trim(preg_replace('/^(?:moi|toi|lui|elle|eux|les|l\'|la|le)\s*/iu', '', $nom));
                if ($nom === '' || mb_strlen($nom) < 2) continue;
                $u = $this->personne($nom);
                if ($u instanceof User) { if ($u->id !== $this->u->id) $participants[$u->id] = trim($u->prenoms.' '.$u->name); }
                else $inconnus[] = is_int($u) && $u > 1 ? '« '.$nom.' » (plusieurs personnes portent ce nom, précisez le nom complet)' : '« '.$nom.' »';
            }
        }
        // Lieu : « dans la salle du conseil », « au bureau du DG » ; visio : « en visio », « sur Teams », « via Zoom »
        $visio = (bool) preg_match('/\\b(?:en|par|sur|via) (?:visio(?:conference)?|teams|zoom|google meet|meet|skype|webex)\\b/', $n);
        $lieu = null;
        if (preg_match("/\\b(?:dans|[àa]|au|en)\\s+((?:la\\s+|le\\s+|l')?(?:salle|bureau|amphith[ée][âa]tre|amphi|auditorium|locaux|si[èe]ge|agence|cafeteria|caf[ée]t[ée]ria|terrasse|h[ôo]tel)\\b.*?)(?=\\s+(?:avec|sur|pour|au sujet|[àa] propos|concernant|afin|demain|apr[èe]s|aujourd|ce\\s|cette|la semaine|le\\s+\\d|le\\s+(?:".self::JOURS.")|(?:".self::JOURS.")|[àa]\\s+\\d|vers|dans\\s+\\d|pendant|d'une|de\\s+\\d)\\b|[,.;!?]|$)/iu", $o, $ml)) {
            $lieu = Str::limit($this->propre(preg_replace("/^(?:la|le|l')\\s*/iu", '', $ml[1])), 200, '');
        }

        // Sujet : « sur le budget », « pour parler du forum » (lieu et visio retirés pour ne pas s'y mêler)
        $sujet = null;
        $sansDates = preg_replace("/\\s*\\bpendant\\s+[^,.;]+?(?=\\s+(?:avec|sur|pour|au sujet|concernant)\\b|[,.;]|$)/iu", '', $this->sansDates($o));
        if ($lieu !== null) $sansDates = str_ireplace(trim($ml[0]), '', $sansDates);
        $sansDates = preg_replace('/\\s*\\b(?:en|par|sur|via) (?:visio(?:conf[ée]rence)?|teams|zoom|google meet|meet|skype|webex)\\b/iu', '', $sansDates);
        if (preg_match("/\\bpour\\s+((?:pr[ée]parer|valider|lancer|organiser|finaliser|r[ée]viser|[ée]tudier|pr[ée]senter|faire le point)\\b.+)$/iu", $sansDates, $m)
            || preg_match("/\\b(?:sur|au sujet d[eu']|[àa] propos d[eu']|concernant|pour (?:parler|discuter) (?:d[eu']|sur)|pour)\\s+(.+)$/iu", $sansDates, $m)) {
            $sujet = $this->propre(preg_replace(["/\\s*\\bavec\\s+.+$/iu", "/^(?:le|la|les|l')\\s*/iu"], '', $m[1]));
        }
        $titre = $sujet ? 'Réunion : '.$sujet : ($participants ? 'Point avec '.implode(', ', array_slice($participants, 0, 3)) : 'Réunion');

        $champs = ['titre' => Str::limit($titre, 250, ''), 'date' => $d['date']?->toDateString(), 'heure' => $d['heure'], 'duree' => $duree, 'lieu' => $lieu, 'visio' => $visio,
                   'participants' => array_keys($participants), 'participants_noms' => array_values($participants), 'inconnus' => $inconnus];
        if (!$d['date']) {
            return ['type' => 'reunion', 'champs' => $champs, 'manque' => 'date', 'recap' => [],
                    'question' => $this->v->t('Pour quel jour et à quelle heure souhaitez-vous planifier « '.$titre.' » ?', 'Pour quel jour et à quelle heure veux-tu planifier « '.$titre.' » ?')];
        }
        $champs['heure'] ??= '09:00';
        $prop = $this->propositionReunion($champs);
        if (!$d['heure']) $prop['note'] = trim(($prop['note'] ?? '').' Heure par défaut : 9 h, '.$this->v->t('dites-moi', 'dis-moi').' si une autre convient.');
        return $prop;
    }

    private function propositionReunion(array $c): array
    {
        $debut = Carbon::parse($c['date'].' '.$c['heure']);
        $fin = $debut->copy()->addMinutes($c['duree']);
        return [
            'type' => 'reunion', 'champs' => $c,
            'recap' => array_filter([
                'Réunion' => $c['titre'],
                'Quand' => Str::ucfirst(Dates::libelle($debut, $c['heure'])).' – '.Dates::heureLibelle($fin->format('H:i')),
                'Lieu' => ($c['lieu'] ?? null) ?: (!empty($c['visio']) ? 'Visioconférence' : null),
                'Participants' => $c['participants_noms'] ? implode(', ', $c['participants_noms']) : $this->v->t('Vous seul', 'Toi seul'),
            ]),
            'note' => $c['inconnus'] ? 'Non ajouté'.(count($c['inconnus']) > 1 ? 's' : '').' : '.implode(', ', $c['inconnus']).'.' : null,
        ];
    }

    // ── Note ───────────────────────────────────────────────

    private function note(string $o): array
    {
        $t = preg_replace([
            "/^(?:prends?|prenez)\\s+note\\s*(?:que|de|d'|:)?\\s*/iu", "/^not(?:e|ez)\\s*(?:que|ceci|:)?\\s*/iu",
            "/^reten(?:ez|s|ir)\\s*(?:que|:)?\\s*/iu", "/^retiens\\s*(?:que|:)?\\s*/iu", "/^m[ée]mo(?:rise[rz]?)?\\s*(?:que|:)?\\s*/iu",
            "/^.*?\\b(?:ajoute[rz]?|cr[ée]+r?|[ée]cris)\\s+(?:une\\s+)?note\\s*(?:que|:)?\\s*/iu", "/\\s*dans mon bloc[- ]notes\\s*/iu",
        ], '', $o, 1);
        $contenu = $this->propre($t, false);
        if ($contenu === '') return ['type' => 'aide', 'texte' => 'Que dois-je noter ? Par exemple : « Note que le comité est reporté à jeudi ».'];
        $mots = preg_split('/\s+/u', $contenu);
        $titre = Str::ucfirst(implode(' ', array_slice($mots, 0, 7))).(count($mots) > 7 ? '…' : '');
        $contenu = Str::ucfirst($contenu);
        return ['type' => 'note', 'champs' => ['titre' => Str::limit($titre, 190, ''), 'contenu' => Str::limit($contenu, 5000, '')],
                'recap' => ['Note' => Str::limit($contenu, 300)]];
    }

    // ── Mail ───────────────────────────────────────────────

    private function mail(string $o, string $n): array
    {
        if (!$this->u->comptesMail()->exists()) {
            return ['type' => 'aide', 'texte' => $this->v->t('Pour préparer un mail, configurez d\'abord votre compte dans Mail pro.', 'Pour préparer un mail, configure d\'abord ton compte dans Mail pro.')];
        }
        $dest = null; $email = null; $prenom = null;
        if (preg_match('/[\w.+-]+@[\w-]+\.[\w.-]+/u', $o, $m)) $email = $m[0];
        elseif (preg_match("/\\b(?:[àa]|pour)\\s+([\\p{Lu}][\\p{L}'-]+(?:\\s+[\\p{Lu}][\\p{L}'-]+){0,3})/u", $o, $m)) {
            $u = $this->personne($m[1]);
            if ($u instanceof User) { $dest = $u; $email = $u->email; $prenom = Str::ucfirst(Str::lower(explode(' ', trim($u->prenoms ?: $u->name))[0])); }
        }
        $objet = null;
        if (preg_match("/\\b(?:pour|afin de|afin d')\\s+(?:lui|leur)?\\s*((?:demander|dire|rappeler|informer|confirmer|remercier|signaler|annoncer|proposer|inviter|relancer|transmettre|envoyer|pr[ée]venir|f[ée]liciter|souhaiter)\\b.+)$/iu", $o, $m)) {
            $objet = $this->propre($m[1], false);
        } elseif (preg_match("/\\b(?:au sujet d[eu']|concernant|[àa] propos d[eu']|sur)\\s+(.+)$/iu", $o, $m)) {
            $objet = 'faire le point sur '.$this->propre($m[1], false);
        }
        $vous = fn(string $t) => preg_replace(['/\b(?:lui|leur)\b/iu', '/\bsa\b/iu', '/\bson\b/iu', '/\bses\b/iu'], ['vous', 'votre', 'votre', 'vos'], $t);
        $sujet = $objet ? Str::ucfirst(Str::limit(preg_replace('/^(?:lui|leur)\s+/iu', '', $objet), 80, '')) : '';
        $corps = 'Bonjour'.($prenom ? ' '.$prenom : '').",\n\n"
            .($objet ? 'Je me permets de vous écrire pour '.$vous($objet).".\n\n" : "\n\n")
            ."Je vous remercie par avance.\n\nBien cordialement,\n".trim($this->u->prenoms.' '.$this->u->name);
        return [
            'type' => 'mail', 'champs' => ['a' => $email ?? '', 'sujet' => $sujet, 'corps' => $corps],
            'recap' => array_filter(['À' => $dest ? trim($dest->prenoms.' '.$dest->name).' <'.$email.'>' : ($email ?: 'à préciser dans le mail'), 'Objet' => $sujet ?: 'à préciser', 'Message' => Str::limit(str_replace("\n", ' ', $corps), 220)]),
            'note' => 'Je prépare le brouillon dans Mail pro : '.$this->v->t('vous pourrez', 'tu pourras').' le relire et le modifier avant l\'envoi.',
        ];
    }

    // ── Exécution après confirmation ───────────────────────

    /** @return array{texte:string, url?:string, libelle?:string} */
    public function executer(array $action): array
    {
        $c = $action['champs'];
        return match ($action['type']) {
            'tache' => $this->creerTache($c),
            'reunion' => $this->creerReunion($c),
            'note' => $this->creerNote($c),
            'mail' => ['texte' => $this->v->t('Votre brouillon est prêt : relisez-le, ajustez si besoin, puis envoyez.', 'Ton brouillon est prêt : relis-le, ajuste si besoin, puis envoie.'),
                       'url' => route('intranet.mails.create', array_filter(['a' => $c['a'], 'sujet' => $c['sujet'], 'corps' => $c['corps']])), 'libelle' => 'Ouvrir le brouillon'],
            default => ['texte' => 'Je ne sais pas encore faire cela.'],
        };
    }

    private function creerTache(array $c): array
    {
        abort_unless($this->u->can('create:tache_intranet'), 403);
        $tache = DB::transaction(function () use ($c) {
            $t = Tache::create([
                'titre' => $c['titre'], 'created_by' => $this->u->id, 'responsable_id' => $c['responsable_id'],
                'statut_id' => DB::table('intranet_statuts')->where('libelle', 'Non démarré')->value('id'),
                'priorite_id' => DB::table('intranet_priorites')->where('libelle', $c['priorite'] ?? 'Normal')->value('id'),
                'date_debut' => now()->toDateString(), 'date_fin' => $c['echeance'] ?: null,
            ]);
            $t->assignes()->sync([$c['responsable_id']]);
            if (method_exists($t, 'ajouterHistorique')) $t->ajouterHistorique('cree', 'Créée par OKULA à la demande de '.trim($this->u->prenoms.' '.$this->u->name));
            $t->publier('prive');
            return $t;
        });
        return ['texte' => $this->v->une(['C\'est noté !', 'C\'est fait !', 'Voilà !']).' La tâche « '.$tache->titre.' » est créée'
            .($tache->date_fin ? ', échéance '.Dates::libelle($tache->date_fin) : '').'.', 'url' => route('intranet.taches.show', $tache), 'libelle' => 'Voir la tâche'];
    }

    private function creerReunion(array $c): array
    {
        abort_unless($this->u->can('create:evenement'), 403);
        $debut = Carbon::parse($c['date'].' '.$c['heure']);
        $fin = $debut->copy()->addMinutes($c['duree']);
        // Lieu dicté = nom d'une salle des Moyens généraux libre : réservation demandée ; sinon, un bureau
        $salle = null;
        if ($lieu = trim((string) ($c['lieu'] ?? ''))) {
            $salle = \App\Models\Salle::actives()->get()->first(fn($s) => mb_stripos($lieu, $s->nom) !== false || mb_stripos($s->nom, $lieu) !== false);
            if ($salle && !\App\Services\DisponibiliteSalles::estLibre($salle->id, $debut, $fin)) $salle = null;
        }
        $ev = DB::transaction(function () use ($c, $debut, $fin, $salle) {
            $type = DB::table('intranet_type_evenements')->where('nom', 'Réunion interne')->value('id') ?? DB::table('intranet_type_evenements')->orderBy('id')->value('id');
            $e = Evenement::create([
                'titre' => $c['titre'], 'date_debut' => $debut, 'date_fin' => $debut->copy()->addMinutes($c['duree']),
                'type_evenement_id' => $type, 'created_by' => $this->u->id, 'statut' => 'prevu', 'is_public' => false,
                'lieu' => $salle ? $salle->nom : ($c['lieu'] ?? null), 'est_visio' => !empty($c['visio']),
                'portee' => 'interne', 'lieu_type' => $salle ? 'salle' : (!empty($c['lieu']) ? 'bureau' : null),
            ]);
            if ($salle) {
                $r = \App\Models\ReservationSalle::create(['salle_id' => $salle->id, 'evenement_id' => $e->id, 'objet' => $e->titre,
                    'debut' => $debut, 'fin' => $fin, 'nb_participants' => count($c['participants']) + 1, 'demandeur_id' => $this->u->id, 'statut' => 'en_attente']);
                \App\Http\Controllers\Intranet\SalleController::notifierGestionnaires($r);
            }
            $sync = [$this->u->id => ['statut' => 'confirme']];
            foreach ($c['participants'] as $id) $sync[$id] = ['statut' => 'invite'];
            $e->participants()->sync($sync);
            $e->publier('prive', array_map(fn($id) => ['type' => 'user', 'id' => $id], array_keys($sync)));
            return $e;
        });
        $qui = $c['participants_noms'] ? ' avec '.implode(', ', $c['participants_noms']) : '';
        return ['texte' => 'C\'est planifié : « '.$ev->titre.' » '.Dates::libelle($debut, $c['heure']).$qui.'.'
            .($c['participants'] ? ' Les participants verront l\'invitation dans leur agenda.' : '')
            .($salle ? ' La salle « '.$salle->nom.' » est demandée aux Moyens généraux (validation en attente).' : '')
            .' '.$this->v->t('Vous pouvez', 'Tu peux').' y ajouter '.(($c['lieu'] ?? null) || !empty($c['visio']) ? '' : 'le lieu, ').'l\'ordre du jour et des documents.',
            'url' => route('intranet.evenements.show', $ev), 'libelle' => 'Voir dans l\'agenda'];
    }

    private function creerNote(array $c): array
    {
        if (Note::withTrashed()->where('user_id', $this->u->id)->count() >= (defined(Note::class.'::MAX_NOTES') ? Note::MAX_NOTES : 2000)) {
            return ['texte' => 'Votre bloc-notes est plein : supprimez quelques notes pour en ajouter.'];
        }
        Note::create(['user_id' => $this->u->id, 'titre' => $c['titre'], 'contenu' => '<p>'.nl2br(e($c['contenu'])).'</p>']);
        return ['texte' => $this->v->une(['C\'est noté dans '.$this->v->t('votre', 'ton').' bloc-notes.', 'Bien noté !']), 'url' => route('intranet.bloc-notes.index'), 'libelle' => 'Ouvrir le bloc-notes'];
    }

    // ── Outils ─────────────────────────────────────────────

    private function refus(string $quoi): array
    {
        return ['type' => 'aide', 'texte' => $this->v->t('Je suis désolé, vous n\'avez pas le droit de '.$quoi.'.', 'Désolé, tu n\'as pas le droit de '.$quoi.'.')];
    }

    private function sansPolitesse(string $q): string
    {
        $q = trim($q);
        return trim(preg_replace("/^(?:okula\\s*[,:]?\\s*)?(?:bonjour|bonsoir|salut)?\\s*[,!]?\\s*(?:okula\\s*[,:]?\\s*)?(?:est-ce que tu peux|est-ce que vous pouvez|peux-tu|pourrais-tu|pouvez-vous|pourriez-vous|tu peux|vous pouvez|merci de|stp|svp|s'il te pla[îi]t|s'il vous pla[îi]t)?\\s*/iu", '', $q));
    }

    /** Retire les expressions de date et d'heure d'un texte d'origine (casse conservée). */
    private function sansDates(string $t): string
    {
        $j = self::JOURS; $m = self::MOIS;
        $t = preg_replace("/\\s*(?:,\\s*)?(?:pour|d'ici|avant|au plus tard|d[èe]s|le|ce|cette)?\\s*(?:demain|apr[èe]s[- ]demain|aujourd'hui|ce soir|ce matin|cet apr[èe]s[- ]midi|(?:{$j})(?:\\s+prochain)?(?:\\s+\\d{1,2}(?:er)?)?|\\d{1,2}(?:er)?(?:\\/\\d{1,2}(?:\\/\\d{2,4})?|\\s+(?:{$m})(?:\\s+\\d{4})?)|la semaine prochaine|dans \\d+ (?:jours?|semaines?|mois)|(?:la )?fin (?:du mois|de (?:la )?semaine))\\b/iu", '', $t);
        $t = preg_replace("/\\s*(?:[àa]|vers|de)\\s+\\d{1,2}\\s*(?:h|heures?)(?:\\s*\\d{2})?\\b/iu", '', $t);
        return preg_replace("/\\s*(?:[àa]\\s+)?midi\\b/iu", '', $t);
    }

    /** « … pour Paul Ndong » / « assignée à Marie » en fin de phrase. */
    private function extrairePersonne(string $t): array
    {
        if (preg_match("/\\s*(?:,\\s*)?(?:assign[ée]+e?\\s+[àa]|confi[ée]+e?\\s+[àa]|pour|[àa])\\s+([\\p{Lu}][\\p{L}'-]+(?:\\s+[\\p{Lu}][\\p{L}'-]+){0,3})\\s*[.!]?$/u", $t, $m)) {
            $u = $this->personne($m[1]);
            if ($u instanceof User) return [str_replace($m[0], '', $t), ['user' => $u]];
            return [str_replace($m[0], '', $t), ['inconnu' => $m[1]]];
        }
        return [$t, []];
    }

    /** Un collaborateur actif d'après son nom (tous les mots doivent correspondre). User, ou nombre de correspondances. */
    private function personne(string $nom): User|int
    {
        $mots = array_filter(explode(' ', Comprehension::normaliser($nom)), fn($w) => strlen($w) >= 2);
        if (!$mots) return 0;
        $col = fn($c) => "translate(lower(coalesce({$c}, '')), 'àâäáãåéèêëíìîïóòôöõúùûüçñ', 'aaaaaaeeeeiiiiooooouuuucn')";
        $q = User::actif();
        foreach ($mots as $w) $q->where(fn($x) => $x->whereRaw($col('name').' like ?', ["%{$w}%"])->orWhereRaw($col('prenoms').' like ?', ["%{$w}%"]));
        $res = $q->limit(3)->get();
        return $res->count() === 1 ? $res->first() : $res->count();
    }

    private function propre(string $t, bool $majuscule = true): string
    {
        $t = trim(preg_replace('/\s+/u', ' ', $t), " \t\n\r\0\x0B.,;:!?-–");
        $t = preg_replace('/^(?:de |d\'|que |qu\')/iu', '', $t);
        return $majuscule ? Str::ucfirst($t) : $t;
    }
}
