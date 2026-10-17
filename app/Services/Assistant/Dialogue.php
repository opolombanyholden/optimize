<?php

namespace App\Services\Assistant;

use App\Models\Assistant\Conversation;
use App\Models\User;

/**
 * Savoir-vivre et fil de la conversation d'OKULA : salutations, remerciements, présentation,
 * aide, choix du tutoiement, point de la journée, accueil proactif et relances (« et demain ? »).
 */
class Dialogue
{
    public function __construct(private User $u, private Voix $v) {}

    /**
     * Échanges courants. @return array{texte: string, intention: string, donnees?: array}|null
     */
    public function courant(string $question): ?array
    {
        $n = Comprehension::normaliser($question);
        $mots = explode(' ', $n);
        $court = count($mots) <= 6;
        $a = fn(string $motif) => (bool) preg_match('/^(?:'.$motif.')$/', $n);
        $contient = fn(string $motif) => (bool) preg_match('/\b(?:'.$motif.')\b/', $n);
        $p = $this->v->prenom;

        // Registre : « tutoie-moi », « vouvoie-moi »
        if ($contient('tutoie moi|tu peux me tutoyer|on peut se tutoyer|tutoyons nous|tutoie')) {
            Voix::definirTutoiement($this->u, true);
            return ['intention' => 'registre', 'texte' => "Avec plaisir, {$p} ! On se tutoie. Qu'est-ce que je peux faire pour toi ?"];
        }
        if ($contient('vouvoie moi|vouvoyez moi|vous pouvez me vouvoyer|vouvoie')) {
            Voix::definirTutoiement($this->u, false);
            return ['intention' => 'registre', 'texte' => "Entendu, {$p}, je vous vouvoie. Que puis-je faire pour vous ?"];
        }

        // Présentation
        if ($contient('qui es tu|tu es qui|t es qui|qui etes vous|presente toi|presentez vous|comment tu t appelles|comment t appelles tu|ton nom|quel est ton nom|c est quoi okula|qui est okula')) {
            return ['intention' => 'presentation', 'texte' => "Je suis OKULA, l'assistant IA d'OptimiZe. Je ".$this->v->t('vous aide', "t'aide")." à suivre "
                .$this->v->t('vos', 'tes')." tâches, réunions, courriers et mails, à retrouver un collègue ou un contact, et je peux créer une tâche, "
                ."planifier une réunion, prendre une note ou préparer un mail. Mon nom s'inspire des masques gabonais : la sagesse au service de "
                .$this->v->t('votre', 'ton')." quotidien."];
        }

        // Aide
        if ($a('aide|help|\?|que sais tu faire|que peux tu faire|tu sais faire quoi|qu est ce que tu sais faire|qu est ce que tu peux faire|que pouvez vous faire|comment ca marche|comment t utiliser|exemples?')) {
            return ['intention' => 'aide', 'texte' => $this->v->t('Volontiers ! Voici ce que vous pouvez me demander :', 'Volontiers ! Voici ce que tu peux me demander :')."\n"
                ."- **Faire le point** : « Fais-moi le point de la journée »\n"
                ."- **Consulter** : « Mes tâches en retard », « Mes réunions de demain », « Qui est absent aujourd'hui ? », « Le numéro de Paul »\n"
                ."- **Agir** : « Crée une tâche : relancer le fournisseur pour vendredi », « Planifie une réunion avec Marie jeudi à 10 h sur le budget », "
                ."« Note que le comité est reporté », « Écris un mail à Paul pour lui demander le rapport »\n"
                ."- **Enchaîner** : après une réponse, « et demain ? », « et celles en retard ? »\n"
                .$this->v->t('Je vous demande toujours confirmation avant d\'enregistrer quoi que ce soit.', 'Je te demande toujours confirmation avant d\'enregistrer quoi que ce soit.')];
        }

        // Point de la journée
        if ($contient('fais moi le point|faites moi le point|fais le point|le point de (?:la|ma) journee|point du jour|ma journee|quoi de neuf|resume de (?:la|ma) journee|briefing|qu est ce que j ai aujourd hui|programme du jour|mon programme')) {
            return ['intention' => 'point'] + $this->point();
        }

        if (!$court) return null;

        // Salutations seules
        if ($a('(?:bonjour|bonsoir|salut|coucou|hello|bjr|bsr|hey|yo)(?: okula)?(?: (?:a toi|a vous|tout le monde))?')) {
            return ['intention' => 'salutation', 'texte' => $this->v->salutation().' ! '.$this->v->une([
                $this->v->t('Ravi de vous retrouver. Voulez-vous que je fasse le point de votre journée ?', 'Ravi de te retrouver. Tu veux que je fasse le point de ta journée ?'),
                $this->v->t('Que puis-je faire pour vous aujourd\'hui ?', 'Qu\'est-ce que je peux faire pour toi aujourd\'hui ?'),
                $this->v->t('Je suis à votre écoute. On commence par le point de la journée ?', 'Je suis là. On commence par le point de la journée ?'),
            ])];
        }
        if ($contient('comment (?:ca|vas tu|allez vous) va|ca va|comment vas tu|comment allez vous|la forme|tu vas bien|vous allez bien')) {
            return ['intention' => 'humeur', 'texte' => $this->v->une(['Très bien, merci !', 'En pleine forme, merci de demander !']).' '
                .$this->v->t('Et vous, '.$p.' ? Je peux vous aider sur quelque chose ?', 'Et toi, '.$p.' ? Je peux t\'aider sur quelque chose ?')];
        }
        if ($contient('merci|thanks|parfait merci|super merci|top merci|nickel')) {
            return ['intention' => 'merci', 'texte' => trim($this->v->une(['Avec plaisir, '.$p.' !', 'Je '.$this->v->t('vous en prie', "t'en prie").' !', 'Toujours ravi d\'aider !'])
                .' '.$this->v->une(['', $this->v->t('N\'hésitez pas si vous avez besoin d\'autre chose.', 'N\'hésite pas si tu as besoin d\'autre chose.')]))];
        }
        if ($contient('au revoir|a plus|a bientot|bonne journee|bonne soiree|bonne nuit|a demain|bye|ciao|bon week end')) {
            $soir = (int) now()->format('G') >= 17;
            return ['intention' => 'au_revoir', 'texte' => $this->v->une(['À bientôt, '.$p.' !', 'Au revoir, '.$p.' !']).' '
                .($soir ? $this->v->t('Passez une bonne soirée.', 'Bonne soirée !') : $this->v->t('Belle journée à vous.', 'Belle journée !'))];
        }
        if ($contient('bravo|super|genial|excellent|top|parfait|bien joue|tu es fort|merveilleux')) {
            return ['intention' => 'compliment', 'texte' => $this->v->une(['Merci, ça me fait plaisir !', 'Merci beaucoup !']).' '
                .$this->v->t('On continue ?', 'On continue ?')];
        }
        if ($contient('ce n est pas ca|c est pas ca|pas du tout|tu te trompes|faux|n importe quoi|tu n as pas compris|mauvaise reponse')) {
            return ['intention' => 'desaccord', 'texte' => $this->v->t('Désolé, je me suis trompé. Pouvez-vous reformuler, par exemple en précisant le module (tâches, réunions, courriers…) ou la période ?',
                'Désolé, je me suis trompé. Tu peux reformuler, par exemple en précisant le module (tâches, réunions, courriers…) ou la période ?')];
        }
        return null;
    }

    /** Point de la journée : tâches, retards, réunions, courriers et mails, en quelques phrases. */
    public function point(): array
    {
        $o = fn(string $outil, array $p) => Outils::executer($outil, $p, $this->u);
        $retard = $o('taches', ['portee' => 'miennes', 'statut' => 'en_retard']);
        $jour = $o('taches', ['portee' => 'miennes', 'statut' => 'a_faire', 'periode' => 'aujourdhui']);
        $agenda = $o('agenda', ['portee' => 'miens', 'periode' => 'aujourdhui']);
        $courriers = $o('courriers', ['portee' => 'assignes']);
        $mails = $o('mails', []);

        $phrases = [];
        $nb = fn(array $r) => empty($r['refus']) ? (int) ($r['total'] ?? 0) : 0;
        $titre = fn(array $r) => $r['elements'][0]['titre'] ?? '';
        $meta = fn(array $r) => $r['elements'][0]['meta'] ?? '';

        $phrases[] = $this->v->salutation().', voici le point de '.$this->v->t('votre', 'ta').' journée.';
        $phrases[] = match (true) {
            $nb($agenda) === 0 => $this->v->t('Votre agenda est libre aujourd\'hui.', 'Ton agenda est libre aujourd\'hui.'),
            $nb($agenda) === 1 => 'Une réunion est prévue : « '.$titre($agenda).' » ('.mb_strtolower($meta($agenda)).').',
            default => $nb($agenda).' réunions sont prévues ; la prochaine : « '.$titre($agenda).' » ('.mb_strtolower($meta($agenda)).').',
        };
        $phrases[] = match (true) {
            $nb($jour) === 0 => 'Aucune tâche n\'arrive à échéance aujourd\'hui.',
            $nb($jour) === 1 => 'Une tâche arrive à échéance aujourd\'hui : « '.$titre($jour).' ».',
            default => $nb($jour).' tâches arrivent à échéance aujourd\'hui, dont « '.$titre($jour).' ».',
        };
        if ($nb($retard)) $phrases[] = '**'.$nb($retard).' tâche'.($nb($retard) > 1 ? 's sont' : ' est').' en retard**, la plus ancienne : « '.$titre($retard).' ».';
        if ($nb($courriers)) $phrases[] = $nb($courriers).' courrier'.($nb($courriers) > 1 ? 's attendent' : ' attend').' '.$this->v->t('votre', 'ton').' traitement.';
        if ($nb($mails)) $phrases[] = $nb($mails).' mail'.($nb($mails) > 1 ? 's sont classés' : ' est classé').' « à traiter ».';
        $calme = !$nb($retard) && !$nb($courriers) && !$nb($mails);
        $phrases[] = $calme
            ? $this->v->une(['Rien d\'urgent à signaler, belle journée en perspective !', 'Tout est sous contrôle.'])
            : $this->v->t('Voulez-vous que je vous détaille l\'un de ces points ?', 'Tu veux que je te détaille l\'un de ces points ?');

        $donnees = array_values(array_filter([$retard, $agenda, $jour, $courriers, $mails], fn($r) => empty($r['refus']) && !empty($r['elements'])));
        return ['texte' => implode(' ', $phrases), 'donnees' => $donnees];
    }

    /** Message d'accueil proactif (ouverture du Mode IA) : signale l'essentiel sans le détailler. */
    public function accueil(): string
    {
        $retard = Outils::executer('taches', ['portee' => 'miennes', 'statut' => 'en_retard'], $this->u)['total'] ?? 0;
        $agenda = Outils::executer('agenda', ['portee' => 'miens', 'periode' => 'aujourdhui'], $this->u);
        $nbAgenda = empty($agenda['refus']) ? (int) ($agenda['total'] ?? 0) : 0;
        $bouts = [];
        if ($nbAgenda) $bouts[] = $nbAgenda === 1 ? 'une réunion aujourd\'hui' : $nbAgenda.' réunions aujourd\'hui';
        if ($retard) $bouts[] = $retard === 1 ? 'une tâche en retard' : $retard.' tâches en retard';
        if (!$bouts) return $this->v->t('Rien d\'urgent pour l\'instant. Que puis-je faire pour vous ?', 'Rien d\'urgent pour l\'instant. Qu\'est-ce que je peux faire pour toi ?');
        return $this->v->t('Vous avez ', 'Tu as ').implode(' et ', $bouts).'. '.$this->v->t('Voulez-vous que je fasse le point ?', 'Tu veux que je fasse le point ?');
    }

    /**
     * Relance de la question précédente : « et demain ? », « et celles en retard ? », « et pour Paul ? ».
     * @return array{outil: string, parametres: array}|null
     */
    public function relance(string $question, Conversation $conv): ?array
    {
        $outil = $conv->memoire('outil');
        if (!$outil || Comprehension::nommeUnOutil($question)) return null;
        $n = Comprehension::normaliser($question);
        if (!preg_match('/^(?:et|ou|mais|plutot|aussi|sinon|alors|les|celles?|ceux|celui|seulement|uniquement|juste|que|pour|de|du|des|avec|sans)\b/', $n)
            && count(explode(' ', $n)) > 4) return null;
        $nouveaux = (new Comprehension)->parametresPour($outil, $question);
        if (!$nouveaux) return null;
        $avant = $conv->memoire('parametres', []);
        // Une nouvelle période, un nouveau statut ou une nouvelle personne remplacent l'ancien critère
        return ['outil' => $outil, 'parametres' => array_filter(array_merge($avant, $nouveaux), fn($v) => $v !== null && $v !== '')];
    }
}
