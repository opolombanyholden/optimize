<?php

namespace App\Services\Assistant;

use App\Models\Assistant\Expression;
use App\Models\Intranet\Projet;
use Illuminate\Support\Str;

/**
 * Moteur local de compréhension (sans IA externe) : transforme une question en français en
 * { outil, parametres }, ou null si la demande n'est pas comprise.
 *
 *  1. Expressions apprises (validées) : correspondance exacte, puis modèles à variables
 *     (« numero de {nom} »), puis proche (mots communs).
 *  2. Règles : mots-clés par module + période, statut, portée (« mes »…), projet, nom recherché.
 */
class Comprehension
{
    /** Mots-clés (normalisés) qui désignent chaque outil, avec leur poids. */
    private const INTENTIONS = [
        'taches'         => ['tache' => 3, 'taches' => 3, 'todo' => 3, 'a faire' => 2, 'travail' => 1, 'activites' => 1, 'livrable' => 1],
        'projets'        => ['projet' => 3, 'projets' => 3, 'portefeuille' => 2],
        'agenda'         => ['reunion' => 3, 'reunions' => 3, 'agenda' => 3, 'evenement' => 3, 'evenements' => 3, 'rendez vous' => 3, 'rdv' => 3, 'calendrier' => 3, 'seminaire' => 2, 'atelier' => 1, 'planning' => 2],
        'absences'       => ['absent' => 3, 'absents' => 3, 'absente' => 3, 'absence' => 3, 'absences' => 3, 'conge' => 3, 'conges' => 3, 'malade' => 2, 'en mission' => 1],
        'courriers'      => ['courrier' => 3, 'courriers' => 3, 'lettre' => 2, 'lettres' => 2, 'bordereau' => 1],
        'opportunites'   => ['opportunite' => 3, 'opportunites' => 3, 'pipeline' => 3, 'affaire' => 2, 'affaires' => 2, 'prospect' => 2, 'prospects' => 2, 'vente' => 1, 'ventes' => 1],
        'factures'       => ['facture' => 3, 'factures' => 3, 'impaye' => 3, 'impayes' => 3, 'impayee' => 3, 'impayees' => 3, 'creance' => 2, 'creances' => 2],
        'contacts'       => ['contact' => 3, 'contacts' => 3, 'client' => 2, 'clients' => 2, 'partenaire' => 1, 'coordonnees' => 2],
        'collaborateurs' => ['collegue' => 3, 'collegues' => 3, 'collaborateur' => 3, 'collaborateurs' => 3, 'annuaire' => 3, 'agents' => 3, 'agent' => 2, 'utilisateurs' => 3, 'utilisateur' => 2, 'personnel' => 3, 'effectif' => 2, 'effectifs' => 2, 'employes' => 3, 'salaries' => 3, 'qui est' => 2, 'poste de' => 2, 'telephone de' => 2, 'numero de' => 2, 'email de' => 2, 'mail de' => 1],
        'mails'          => ['mail' => 2, 'mails' => 3, 'email' => 2, 'emails' => 3, 'courriel' => 3, 'courriels' => 3, 'messagerie' => 1, 'boite' => 1],
        'notes'          => ['note' => 2, 'notes' => 3, 'bloc notes' => 3, 'pense bete' => 3, 'memo' => 2],
        'recherche'      => ['cherche' => 2, 'recherche' => 2, 'trouve' => 2, 'trouver' => 2, 'retrouve' => 2],
    ];

    /** Mots sans valeur pour la recherche. */
    private const VIDES = ['le', 'la', 'les', 'un', 'une', 'des', 'de', 'du', 'd', 'l', 'a', 'au', 'aux', 'et', 'ou', 'en', 'pour', 'par', 'sur', 'dans', 'avec',
        'mes', 'mon', 'ma', 'nos', 'notre', 'tes', 'ton', 'ta', 'vos', 'votre', 'je', 'j', 'moi', 'me', 'm', 'nous', 'on', 'il', 'elle', 'ils', 'qui', 'que', 'qu', 'quoi',
        'quel', 'quelle', 'quels', 'quelles', 'est', 'sont', 'ai', 'as', 'avons', 'avez', 'ont', 'y', 'ce', 'cette', 'ces', 'cet', 'ci', 'la', 'affiche', 'afficher',
        'montre', 'montrer', 'donne', 'donner', 'liste', 'lister', 'voir', 'veux', 'voudrais', 'peux', 'pourrais', 'tu', 'vous', 's', 'il', 'te', 'plait', 'stp', 'svp',
        'merci', 'combien', 'quand', 'comment', 'ou', 'dis', 'dit', 'besoin', 'faut', 'doit', 'dois', 'tout', 'tous', 'toutes', 'toute', 'aujourd', 'hui', 'demain',
        'semaine', 'mois', 'prochaine', 'prochain', 'prochaines', 'prochains', 'cours', 'retard', 'urgent', 'urgente', 'urgents', 'urgentes', 'terminees', 'termines',
        'finies', 'faites', 'non', 'pas', 'encore', 'ouvertes', 'gagnees', 'perdues', 'attente', 'aujourdhui', 'jour', 'ce', 'actuellement', 'maintenant', 'bonjour', 'salut',
        'optimize', 'assistant', 'traiter', 'traite', 'gerer', 'faire', 'fais', 'fait', 'repondre', 'suivre', 'lire', 'consulter', 'savoir', 'connaitre', 'rappelle', 'rappeler', 'quoi', 'ya', 'aije', 'suis', 'etre', 'avoir', 'liees', 'lies', 'lie', 'liee', 'actuel', 'actuels', 'actuelles', 'actuelle', 'restant', 'restants', 'restantes', 'restante', 'reste', 'numero', 'telephone', 'email', 'mail', 'poste', 'coordonnees', 'chez', 'avant', 'apres', 'depuis', 'sujet', 'concernant', 'propos'];

    /** Variable d'un modèle : {nom}, {projet}… */
    public const VARIABLE = '/\{([a-z][a-z0-9_]{0,29})\}/';
    /** Mots de politesse tolérés en fin de question. */
    private const POLITESSE = '(?: (?:s il (?:te|vous) plait|svp|stp|merci|please))*';
    /** Articles retirés au début d'une valeur capturée (« de paul » → « paul »). */
    private const ARTICLES = ['le', 'la', 'les', 'l', 'du', 'de', 'des', 'd', 'un', 'une', 'au', 'aux', 'a'];

    /** Normalise un modèle en gardant ses variables : « Numéro de {Nom complet} » → « numero de {nom_complet} ». */
    public static function normaliserModele(string $texte): string
    {
        $parts = preg_split('/\{\s*([^{}]*?)\s*\}/u', $texte, -1, PREG_SPLIT_DELIM_CAPTURE);
        $out = [];
        foreach ($parts as $i => $part) {
            if ($i % 2 === 0) { $out[] = self::normaliser($part); continue; }
            $v = substr(str_replace(' ', '_', self::normaliser($part)), 0, 30);
            if ($v !== '' && ctype_alpha($v[0])) $out[] = '{'.$v.'}';
        }
        return trim(preg_replace('/\s+/', ' ', implode(' ', array_filter($out, fn($x) => $x !== ''))));
    }

    /** @return string[] variables d'un modèle, dans l'ordre */
    public static function variables(string $modele): array
    {
        preg_match_all(self::VARIABLE, $modele, $m);
        return $m[1];
    }

    /**
     * Compare une question normalisée à un modèle. Des mots peuvent précéder le modèle
     * (« bonjour, quel est le numero de paul »), et des formules de politesse le suivre.
     * @return array<string,string>|null valeurs des variables, ou null si la question ne correspond pas
     */
    public static function correspondre(string $modele, string $n, ?string $original = null): ?array
    {
        $parts = preg_split(self::VARIABLE, $modele, -1, PREG_SPLIT_DELIM_CAPTURE);
        $morceaux = []; $noms = [];
        foreach ($parts as $i => $part) {
            if ($i % 2 === 0) { if (trim($part) !== '') $morceaux[] = preg_quote(trim($part), '/'); }
            else { $morceaux[] = '(.+?)'; $noms[] = $part; }
        }
        if (!$noms || !preg_match('/^(?:.*? )?'.implode(' ', $morceaux).self::POLITESSE.'$/', $n, $m, PREG_OFFSET_CAPTURE)) return null;
        $origine = $original !== null ? self::motsOriginaux($original, $n) : null;
        $valeurs = [];
        foreach ($noms as $k => $nom) {
            [$texte, $position] = $m[$k + 1];
            $debut = substr_count(substr($n, 0, $position), ' ');
            $mots = explode(' ', trim($texte));
            while (count($mots) > 1 && in_array($mots[0], self::ARTICLES, true)) { array_shift($mots); $debut++; }
            $valeurs[$nom] = $origine ? implode(' ', array_slice($origine, $debut, count($mots))) : implode(' ', $mots);
        }
        return $valeurs;
    }

    /** Mots de la question d'origine (casse et accents conservés), alignés sur ceux de la question normalisée. */
    private static function motsOriginaux(string $original, string $n): ?array
    {
        $mots = [];
        foreach (preg_split('/[^\p{L}\p{N}]+/u', $original, -1, PREG_SPLIT_NO_EMPTY) as $jeton) {
            $normes = array_values(array_filter(explode(' ', self::normaliser($jeton)), fn($x) => $x !== ''));
            foreach ($normes as $x) $mots[] = count($normes) === 1 ? $jeton : $x;
        }
        return count($mots) === count(explode(' ', $n)) ? $mots : null;
    }

    /** Remplace les {variables} dans une chaîne ; null si une variable utilisée n'a pas de valeur. */
    public static function remplacer(?string $texte, array $valeurs): ?string
    {
        if ($texte === null) return null;
        $manque = false;
        $r = preg_replace_callback(self::VARIABLE, function ($m) use ($valeurs, &$manque) {
            if (!isset($valeurs[$m[1]]) || $valeurs[$m[1]] === '') { $manque = true; return ''; }
            return $valeurs[$m[1]];
        }, $texte);
        return $manque ? null : $r;
    }

    public static function normaliser(string $texte): string
    {
        $t = Str::lower(Str::ascii($texte));
        $t = preg_replace("/[^a-z0-9]+/", ' ', $t);
        return trim(preg_replace('/\s+/', ' ', $t));
    }

    /** @return array{outil:string, parametres:array, source:string}|null */
    public function comprendre(string $question): ?array
    {
        $n = self::normaliser($question);
        if ($n === '') return null;

        // 1. Expressions apprises (validées), avec leurs déclinaisons
        $validees = Expression::where('statut', 'validee')->get(['id', 'expression', 'declinaisons', 'outil', 'parametres', 'reponse']);
        foreach ($validees as $e) if (in_array($n, $e->formes(), true)) return $this->resolution($e, []);

        // Modèles à variables : le plus précis (le plus de texte fixe) l'emporte
        $retenu = null; $precision = -1;
        foreach ($validees as $e) foreach ($e->formes() as $forme) {
            if (!str_contains($forme, '{') || ($valeurs = self::correspondre($forme, $n, $question)) === null) continue;
            $p = strlen(preg_replace(self::VARIABLE, '', $forme));
            if ($p > $precision) { $precision = $p; $retenu = [$e, $valeurs]; }
        }
        if ($retenu) return $this->resolution($retenu[0], $retenu[1]);

        // Formulation proche (mots communs)
        $mots = array_values(array_unique(explode(' ', $n)));
        $meilleure = null; $score = 0;
        foreach ($validees as $e) foreach ($e->formes() as $forme) {
            if (str_contains($forme, '{')) continue;
            $em = array_unique(explode(' ', $forme));
            $s = count(array_intersect($mots, $em)) / max(1, count(array_unique([...$mots, ...$em])));
            if ($s > $score) { $score = $s; $meilleure = $e; }
        }
        if ($meilleure && $score >= 0.8) return $this->resolution($meilleure, []);

        // 2. Règles
        $scores = [];
        $avecEspaces = ' '.$n.' ';
        foreach (self::INTENTIONS as $outil => $cles) {
            foreach ($cles as $cle => $poids) {
                if (str_contains($avecEspaces, ' '.$cle.' ')) $scores[$outil] = ($scores[$outil] ?? 0) + $poids;
            }
        }
        // « mail » dans « mail de Paul » relève de l'annuaire, pas de la boîte mail
        if (isset($scores['mails'], $scores['collaborateurs']) && preg_match('/\b(mail|email|telephone|numero) de\b/', $n)) unset($scores['mails']);
        if (!$scores) return null;
        arsort($scores);
        $outil = array_key_first($scores);
        // « recherche » seule ne l'emporte que s'il n'y a pas de module identifié
        if ($outil === 'recherche' && count($scores) > 1) { unset($scores['recherche']); $outil = array_key_first($scores); }

        return ['outil' => $outil, 'parametres' => $this->parametres($outil, $n, $mots), 'source' => 'regles'];
    }

    /** Résolution issue d'une expression apprise : variables remplacées dans les paramètres et la réponse. */
    private function resolution(Expression $e, array $valeurs): array
    {
        $p = [];
        foreach ($e->parametres ?? [] as $cle => $val) {
            $v = is_string($val) ? self::remplacer($val, $valeurs) : $val;
            if ($v !== null && $v !== '') $p[$cle] = $v;
        }
        return array_filter([
            'outil' => $e->outil, 'parametres' => $p, 'source' => 'expression', 'expression_id' => $e->id,
            'reponse' => self::remplacer($e->reponse, $valeurs), 'variables' => $valeurs ?: null,
        ], fn($v) => $v !== null);
    }

    /** Paramètres d'une question pour un outil donné (utilisé pour les relances : « et demain ? »). */
    public function parametresPour(string $outil, string $question): array
    {
        $n = self::normaliser($question);
        return $this->parametres($outil, $n, array_values(array_unique(explode(' ', $n))));
    }

    /** La question nomme-t-elle explicitement un module (tâches, réunions, factures…) ? */
    public static function nommeUnOutil(string $question): bool
    {
        $avecEspaces = ' '.self::normaliser($question).' ';
        foreach (self::INTENTIONS as $outil => $cles) {
            if ($outil === 'recherche') continue;
            foreach (array_keys($cles) as $cle) if (str_contains($avecEspaces, ' '.$cle.' ')) return true;
        }
        return false;
    }

    private function parametres(string $outil, string $n, array $mots): array
    {
        $p = [];
        $a = fn(string $motif) => (bool) preg_match('/\b(?:'.$motif.')\b/', $n);

        // Période
        $p['periode'] = match (true) {
            $a("aujourd hui|aujourdhui|ce jour|ce matin|cet apres midi|ce soir") => 'aujourdhui',
            $a('demain') => 'demain',
            $a('semaine prochaine|la semaine qui vient') => 'semaine_prochaine',
            $a('cette semaine|la semaine|de la semaine|hebdo') => 'semaine',
            $a('ce mois|le mois|du mois|mensuel') => 'mois',
            $a('a venir|prochaines?|prochains?|bientot') => 'a_venir',
            default => null,
        };

        // Portée : « mes / je / moi » → les miennes ; « toutes / équipe / tout le monde » → tout
        $miennes = $a("mes|mon|ma|je|j|moi|me|m");
        $toutes = $a('toutes|tous|equipe|service|tout le monde|ensemble|global');
        $portees = ['taches' => ['miennes', 'toutes'], 'projets' => ['miens', 'tous'], 'agenda' => ['miens', 'tous'], 'absences' => ['miennes', 'toutes'],
                    'courriers' => ['assignes', 'tous'], 'opportunites' => ['miennes', 'toutes']];
        if (isset($portees[$outil])) {
            if ($toutes && !$miennes) $p['portee'] = $portees[$outil][1];
            elseif ($miennes) $p['portee'] = $portees[$outil][0];
        }
        // « qui est absent » vise tout le monde
        if ($outil === 'absences' && $a('qui') && !$miennes) $p['portee'] = 'toutes';

        // Statut
        $statut = match ($outil) {
            'taches' => match (true) { $a('en retard|retard|depasse|depassees') => 'en_retard', $a('terminees?|finies?|faites?|achevees?|bouclees?') => 'terminees', $a('en cours') => 'en_cours', default => null },
            'projets' => match (true) { $a('en retard|retard') => 'en_retard', $a('termines?|clotures?|finis?') => 'termines', $a('tous') => 'tous', default => null },
            'absences' => $a('en attente|a valider|a approuver') ? 'en_attente' : null,
            'courriers' => match (true) { $a('urgents?|urgentes?') => 'urgents', $a('tous les courriers') => 'tous', default => null },
            'opportunites' => match (true) { $a('gagnees?|signees?|remportees?') => 'gagnees', $a('perdues?') => 'perdues', default => null },
            'factures' => match (true) { $a('en retard|echues?|retard') => 'en_retard', $a('reglees?|payees?') && !$a('non|impayees?|pas') => 'reglees', default => null },
            'mails' => $a('en retard|retard') ? 'en_retard' : null,
            default => null,
        };
        if ($statut) $p['statut'] = $statut;
        if ($outil === 'taches' && $a('urgentes?|prioritaires?|importantes?|critiques?')) $p['priorite'] = 'haute';

        // Projet nommé (« pour le projet X », « du projet X »)
        if (in_array($outil, ['taches'], true) && preg_match('/\bprojet (.+)$/', $n, $m)) {
            $nom = trim(implode(' ', array_slice(array_diff(explode(' ', $m[1]), self::VIDES), 0, 5)));
            if ($nom !== '') $p['projet'] = $this->projetConnu($nom) ?? $nom;
        }

        // Mots restants → recherche (noms, sujets)
        $cles = [];
        foreach (self::INTENTIONS as $c) foreach (array_keys($c) as $k) foreach (explode(' ', $k) as $w) $cles[$w] = true;
        $restants = array_values(array_filter($mots, fn($w) => strlen($w) > 1 && !in_array($w, self::VIDES, true) && !isset($cles[$w]) && !ctype_digit($w)));
        if (isset($p['projet'])) $restants = array_values(array_diff($restants, explode(' ', self::normaliser($p['projet'])), ['projet']));
        if ($restants && in_array($outil, ['contacts', 'collaborateurs', 'recherche', 'notes', 'absences', 'factures', 'opportunites', 'courriers', 'projets', 'agenda'], true)) {
            $p['recherche'] = implode(' ', array_slice($restants, 0, 4));
        }
        return array_filter($p, fn($v) => $v !== null);
    }

    private function projetConnu(string $nom): ?string
    {
        return Projet::where('nom', 'ilike', '%'.str_replace(['%', '_'], ['\\%', '\\_'], $nom).'%')->value('nom');
    }
}
