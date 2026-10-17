<?php

namespace App\Services\Assistant;

/**
 * Rédige les réponses d'OKULA en phrases naturelles à partir des résultats des outils
 * (nombre, premiers éléments, cas « rien à signaler »), au vouvoiement ou au tutoiement.
 */
class Redaction
{
    public function __construct(private Voix $v) {}

    public function reponse(string $outil, array $r, array $p = []): string
    {
        if (!empty($r['refus'])) {
            return $this->v->t("Je suis désolé, vous n'avez pas accès à ", "Désolé, tu n'as pas accès à ")
                .preg_replace('/^.*accès (?:à|aux) /u', '', $r['resume']).'. '
                .$this->v->t("Un administrateur peut vous ouvrir ce droit si besoin.", "Un administrateur peut t'ouvrir ce droit si besoin.");
        }
        $n = (int) ($r['total'] ?? 0);
        $els = $r['elements'] ?? [];
        $premier = $els[0] ?? null;
        $q = fn(?array $e) => $e ? '« '.$e['titre'].' »' : '';
        $quand = fn(?array $e) => $e && !empty($e['meta']) ? ' ('.mb_strtolower(mb_substr($e['meta'], 0, 1)).mb_substr($e['meta'], 1).')' : '';
        $plus = $n > count($els) ? ' '.$this->v->t('Je vous affiche les '.count($els).' premiers.', 'Je t\'affiche les '.count($els).' premiers.') : '';
        $per = $this->periode($p['periode'] ?? null);
        $mien = ($p['portee'] ?? null) && in_array($p['portee'], ['miennes', 'miens', 'assignes'], true);
        $rech = !empty($p['recherche']) ? ' pour « '.$p['recherche'].' »' : '';

        return match ($outil) {
            'taches' => $this->taches($n, $p, $premier, $q, $quand, $plus, $per, $mien),
            'agenda' => $n === 0
                ? $this->v->une(['Rien de prévu'.($per ?: ' à venir').' dans '.$this->v->t('votre', 'ton').' agenda.', $this->v->t('Votre', 'Ton').' agenda est libre'.($per ?: '').'.'])
                : ($n === 1 ? 'Vous avez une réunion'.$per.' : '.$q($premier).$quand($premier).'.' : $this->v->t('Vous avez ', 'Tu as ').$n.' réunions ou événements'.$per.'. Le prochain : '.$q($premier).$quand($premier).'.'.$plus),
            'absences' => $n === 0
                ? $this->v->une(['Personne n\'est absent'.($per ?: " aujourd'hui").'.', 'Aucune absence'.($per ?: " aujourd'hui").', toute l\'équipe est là.'])
                : $n.' absence'.($n > 1 ? 's' : '').($per ?: " aujourd'hui").($rech ?: '').' : '.collect($els)->take(3)->map(fn($e) => $e['titre'])->implode(', ').($n > 3 ? '…' : '').'.',
            'courriers' => $n === 0
                ? $this->v->t('Aucun courrier en attente pour vous.', 'Aucun courrier en attente pour toi.').' '.$this->v->une(['Tout est à jour.', 'Bonne nouvelle !'])
                : $n.' courrier'.($n > 1 ? 's' : '').(($p['statut'] ?? '') === 'urgents' ? ' urgent'.($n > 1 ? 's' : '') : '').' à traiter. Le premier : '.$q($premier).$quand($premier).'.'.$plus,
            'mails' => $n === 0
                ? $this->v->t('Aucun mail en attente de traitement : votre boîte est à jour.', 'Aucun mail en attente : ta boîte est à jour.')
                : $n.' mail'.($n > 1 ? 's' : '').' à traiter. '.$this->v->t('Le plus urgent', 'Le plus urgent').' : '.$q($premier).$quand($premier).'.'.$plus,
            'projets' => $n === 0 ? 'Aucun projet ne correspond'.$rech.'.' : ($n === 1 ? 'Voici le projet '.$q($premier).$quand($premier).'.' : $n.' projets'.$rech.'. '.$this->v->t('Je vous', 'Je te').' les présente ci-dessous.'),
            'collaborateurs' => $n === 0 ? 'Je ne trouve personne'.$rech.' dans l\'annuaire.'
                : ($n === 1 ? 'Voici la fiche de '.($premier['titre'] ?? '').(!empty($premier['sous_titre']) ? ', '.$premier['sous_titre'] : '').'.' : $n.' collaborateurs'.$rech.' dans l\'annuaire.'.$plus),
            'contacts' => $n === 0 ? 'Aucun contact'.$rech.' dans le CRM.' : ($n === 1 ? 'Voici le contact '.$q($premier).'.' : $n.' contacts'.$rech.' dans le CRM.'.$plus),
            'factures' => $n === 0 ? 'Aucune facture ne correspond.' : $n.' facture'.($n > 1 ? 's' : '').' : la première est '.$q($premier).$quand($premier).'.'.$plus,
            'opportunites' => $n === 0 ? 'Aucune opportunité ne correspond.' : $n.' opportunité'.($n > 1 ? 's' : '').' dans le pipeline'.$rech.'.'.$plus,
            'notes' => $n === 0 ? 'Je ne trouve aucune note'.$rech.'.' : ($n === 1 ? 'Voici '.$this->v->t('votre', 'ta').' note '.$q($premier).'.' : $n.' notes'.$rech.'.'.$plus),
            default => $n === 0 ? 'Je ne trouve rien'.$rech.'.' : $n.' résultat'.($n > 1 ? 's' : '').$rech.'.'.$plus,
        };
    }

    private function taches(int $n, array $p, ?array $premier, $q, $quand, string $plus, string $per, bool $mien): string
    {
        $statut = $p['statut'] ?? 'a_faire';
        $qui = $mien || !isset($p['portee']) ? $this->v->t('Vous avez ', 'Tu as ') : 'Il y a ';
        if ($n === 0) {
            return match ($statut) {
                'en_retard' => $this->v->une(['Aucune tâche en retard, bravo !', 'Rien en retard : tout est dans les temps.']),
                'terminees' => 'Aucune tâche terminée'.$per.'.',
                default => $this->v->une([$this->v->t('Vous n\'avez', 'Tu n\'as').' aucune tâche à faire'.$per.'.', 'Rien à faire'.$per.' : '.$this->v->t('vous êtes à jour', 'tu es à jour').' !']),
            };
        }
        $lib = match ($statut) { 'en_retard' => 'en retard', 'terminees' => 'terminée'.($n > 1 ? 's' : ''), 'en_cours' => 'en cours', default => 'à faire' };
        $prio = ($p['priorite'] ?? null) === 'haute' ? ' prioritaire'.($n > 1 ? 's' : '') : '';
        $debut = $qui.($n === 1 ? 'une tâche' : $n.' tâches').$prio.' '.$lib.$per.'.';
        if ($n === 1) return $qui.'une tâche'.$prio.' '.$lib.$per.' : '.$q($premier).$quand($premier).'.';
        return $debut.' '.($statut === 'en_retard' ? 'La plus ancienne' : 'La plus proche').' : '.$q($premier).$quand($premier).'.'.$plus;
    }

    private function periode(?string $p): string
    {
        return match ($p) {
            'aujourdhui' => " aujourd'hui", 'demain' => ' demain', 'semaine' => ' cette semaine',
            'semaine_prochaine' => ' la semaine prochaine', 'mois' => ' ce mois-ci', 'a_venir' => ' à venir', default => '',
        };
    }
}
