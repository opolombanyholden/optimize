<?php

namespace App\Services\Assistant;

use App\Models\Absence;
use App\Models\Facture;
use App\Models\Intranet\Contact;
use App\Models\Intranet\Courrier;
use App\Models\Intranet\Evenement;
use App\Models\Intranet\MailSuivi;
use App\Models\Intranet\Note;
use App\Models\Intranet\Opportunite;
use App\Models\Intranet\Projet;
use App\Models\Intranet\Tache;
use App\Models\User;
use App\Services\Social\ShareableResolver;
use App\Support\Proprietaire;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * Outils de l'assistant : chaque outil interroge un module avec les droits de l'utilisateur
 * (droit global, droit « propre » limité à ses enregistrements, sinon refus) et rend un résultat
 * structuré { titre, resume, elements[], lien_tout, refus? } affiché sous forme de cartes.
 *
 * Les mêmes définitions servent au moteur local et à Claude (outils / « tool use »).
 */
class Outils
{
    private const LIMITE = 25;

    public const PERIODES = ['aujourdhui', 'demain', 'semaine', 'semaine_prochaine', 'mois', 'a_venir'];

    /**
     * Champs où chercher les mots du paramètre « recherche », par outil (option « champs » : clés séparées par des virgules ;
     * par défaut, tous). « @organisation » désigne le nom de l'organisation liée.
     */
    public const CHAMPS = [
        'collaborateurs' => ['nom' => ['name', 'Nom'], 'prenoms' => ['prenoms', 'Prénoms'], 'poste' => ['poste', 'Poste'], 'email' => ['email', 'Email'],
                             'email_secondaire' => ['email_secondaire', 'Email secondaire'], 'telephone' => ['contact', 'Téléphone'], 'matricule' => ['matricule', 'Matricule'], 'bureau' => ['bureau', 'Bureau']],
        'contacts'       => ['nom' => ['nom', 'Nom'], 'prenoms' => ['prenoms', 'Prénoms'], 'email' => ['email', 'Email'], 'poste' => ['poste', 'Poste'], 'organisation' => ['@organisation', 'Organisation']],
        'absences'       => ['nom' => ['noms', 'Nom'], 'prenoms' => ['prenoms', 'Prénoms']],
        'projets'        => ['nom' => ['nom', 'Nom'], 'code' => ['code_projet', 'Code']],
        'agenda'         => ['titre' => ['titre', 'Titre'], 'lieu' => ['lieu', 'Lieu']],
        'courriers'      => ['objet' => ['objet', 'Objet'], 'reference' => ['reference', 'Référence'], 'expediteur' => ['expediteur', 'Expéditeur']],
        'opportunites'   => ['titre' => ['titre', 'Titre'], 'reference' => ['reference', 'Référence'], 'organisation' => ['@organisation', 'Organisation']],
        'factures'       => ['numero' => ['numero', 'Numéro'], 'objet' => ['objet', 'Objet'], 'reference' => ['reference_externe', 'Référence externe']],
        'notes'          => ['titre' => ['titre', 'Titre'], 'contenu' => ['contenu', 'Contenu']],
    ];

    /** Libellés des champs de recherche d'un outil : [clé => libellé]. */
    public static function champs(string $outil): array
    {
        return array_map(fn($c) => $c[1], self::CHAMPS[$outil] ?? []);
    }

    /** Ne garde que les clés de champs connues de l'outil, dans l'ordre de la carte : « nom,email ». */
    public static function champsValides(string $outil, ?string $valeur): string
    {
        $voulus = array_map('trim', explode(',', (string) $valeur));
        return implode(',', array_values(array_filter(array_keys(self::CHAMPS[$outil] ?? []), fn($k) => in_array($k, $voulus, true))));
    }

    /** Définitions (nom, description, paramètres) — format des outils de l'API Claude. */
    public static function definitions(): array
    {
        $periode = ['type' => 'string', 'enum' => self::PERIODES, 'description' => 'Période relative'];
        $recherche = ['type' => 'string', 'description' => 'Titre ou nom (tous les mots doivent y figurer)'];
        $champs = fn(string $outil) => ['champs' => ['type' => 'string', 'description' => 'Champs où chercher, séparés par des virgules, parmi : '.implode(', ', array_keys(self::CHAMPS[$outil])).' (par défaut : tous)']];
        $defs = [
            ['name' => 'taches', 'description' => "Tâches (intranet / projets). Par défaut : les tâches à faire de l'utilisateur.",
             'input_schema' => ['type' => 'object', 'properties' => [
                 'portee' => ['type' => 'string', 'enum' => ['miennes', 'toutes'], 'description' => "miennes = dont l'utilisateur est responsable ou assigné"],
                 'statut' => ['type' => 'string', 'enum' => ['a_faire', 'en_cours', 'en_retard', 'terminees', 'toutes']],
                 'periode' => $periode + ['description' => "Échéance dans la période"],
                 'priorite' => ['type' => 'string', 'enum' => ['haute']],
                 'projet' => ['type' => 'string', 'description' => 'Nom ou code du projet'],
                 'recherche' => $recherche]]],
            ['name' => 'projets', 'description' => 'Projets.',
             'input_schema' => ['type' => 'object', 'properties' => [
                 'portee' => ['type' => 'string', 'enum' => ['miens', 'tous'], 'description' => "miens = chef de projet, membre ou auteur"],
                 'statut' => ['type' => 'string', 'enum' => ['en_cours', 'en_retard', 'termines', 'tous']],
                 'recherche' => $recherche]]],
            ['name' => 'agenda', 'description' => "Réunions et événements de l'agenda.",
             'input_schema' => ['type' => 'object', 'properties' => [
                 'periode' => $periode,
                 'portee' => ['type' => 'string', 'enum' => ['miens', 'tous'], 'description' => "miens = organisés par l'utilisateur ou auxquels il participe"],
                 'recherche' => $recherche]]],
            ['name' => 'absences', 'description' => 'Absences et congés des collaborateurs (qui est absent).',
             'input_schema' => ['type' => 'object', 'properties' => [
                 'periode' => $periode,
                 'portee' => ['type' => 'string', 'enum' => ['miennes', 'toutes']],
                 'statut' => ['type' => 'string', 'enum' => ['en_attente', 'validees', 'toutes']],
                 'recherche' => ['type' => 'string', 'description' => 'Nom ou prénoms du collaborateur absent']]]],
            ['name' => 'courriers', 'description' => 'Courriers (arrivée / départ).',
             'input_schema' => ['type' => 'object', 'properties' => [
                 'portee' => ['type' => 'string', 'enum' => ['assignes', 'tous'], 'description' => "assignes = à traiter par l'utilisateur"],
                 'statut' => ['type' => 'string', 'enum' => ['en_attente', 'urgents', 'tous']],
                 'recherche' => $recherche]]],
            ['name' => 'opportunites', 'description' => 'Opportunités commerciales du CRM (pipeline).',
             'input_schema' => ['type' => 'object', 'properties' => [
                 'portee' => ['type' => 'string', 'enum' => ['miennes', 'toutes']],
                 'statut' => ['type' => 'string', 'enum' => ['ouvertes', 'gagnees', 'perdues', 'toutes']],
                 'recherche' => $recherche]]],
            ['name' => 'factures', 'description' => 'Factures (finance).',
             'input_schema' => ['type' => 'object', 'properties' => [
                 'statut' => ['type' => 'string', 'enum' => ['impayees', 'en_retard', 'reglees', 'toutes']],
                 'recherche' => $recherche]]],
            ['name' => 'contacts', 'description' => 'Contacts du CRM : coordonnées, organisation.',
             'input_schema' => ['type' => 'object', 'properties' => ['recherche' => ['description' => 'Nom, prénoms, poste, email ou organisation du contact'] + $recherche], 'required' => ['recherche']]],
            ['name' => 'collaborateurs', 'description' => "Annuaire des collaborateurs (agents, utilisateurs) : poste, email, téléphone. Sans recherche : la liste de l'annuaire.",
             'input_schema' => ['type' => 'object', 'properties' => ['recherche' => ['description' => 'Nom, prénoms, poste ou email du collaborateur (vide = tout l\'annuaire)'] + $recherche]]],
            ['name' => 'mails', 'description' => "Mails classés « à traiter » ou prioritaires de l'utilisateur (Mail pro).",
             'input_schema' => ['type' => 'object', 'properties' => ['statut' => ['type' => 'string', 'enum' => ['a_traiter', 'en_retard']]]]],
            ['name' => 'notes', 'description' => "Notes personnelles du bloc-notes de l'utilisateur.",
             'input_schema' => ['type' => 'object', 'properties' => ['recherche' => $recherche]]],
            ['name' => 'recherche', 'description' => "Recherche globale dans les contenus partageables (actualités, annonces, documents, projets, tâches…).",
             'input_schema' => ['type' => 'object', 'properties' => ['recherche' => $recherche], 'required' => ['recherche']]],
        ];
        foreach ($defs as &$d) if (isset(self::CHAMPS[$d['name']])) $d['input_schema']['properties'] += $champs($d['name']);
        return $defs;
    }

    public static function noms(): array
    {
        return array_column(self::definitions(), 'name');
    }

    public static function libelle(string $outil): string
    {
        return ['taches' => 'Tâches', 'projets' => 'Projets', 'agenda' => 'Agenda', 'absences' => 'Absences', 'courriers' => 'Courriers',
                'opportunites' => 'Opportunités', 'factures' => 'Factures', 'contacts' => 'Contacts CRM', 'collaborateurs' => 'Annuaire',
                'mails' => 'Mails', 'notes' => 'Bloc-notes', 'recherche' => 'Recherche'][$outil] ?? $outil;
    }

    /** Exécute un outil ; paramètres inconnus ignorés. */
    public static function executer(string $outil, array $p, User $u): array
    {
        if (!in_array($outil, self::noms(), true)) return self::resultat('Outil inconnu', [], null, "Je ne sais pas encore répondre à ce type de demande.");
        $p = array_map(fn($v) => is_string($v) ? trim($v) : $v, array_filter($p, fn($v) => $v !== null && $v !== ''));
        return (new self)->{$outil}($p, $u);
    }

    // ═══ Outils ═════════════════════════════════════════════

    private function taches(array $p, User $u): array
    {
        $portee = $p['portee'] ?? 'miennes';
        $statut = $p['statut'] ?? 'a_faire';
        $q = Tache::query()->with(['statut:id,libelle,couleur', 'priorite:id,libelle', 'projet:id,nom']);
        if ($portee === 'miennes') $q->assigneesA($u->id);
        elseif (!$this->acces($u, 'tache_intranet', $q)) return $this->refus('les tâches');

        match ($statut) {
            'a_faire'   => $q->whereHas('statut', fn($s) => $s->whereNotIn('libelle', ['Terminé', 'Annulé'])),
            'en_cours'  => $q->whereHas('statut', fn($s) => $s->where('libelle', 'En cours')),
            'en_retard' => $q->enRetard(),
            'terminees' => $q->whereHas('statut', fn($s) => $s->where('libelle', 'Terminé')),
            default     => null,
        };
        if ($per = $this->periode($p['periode'] ?? null)) $q->whereBetween('date_fin', $per);
        if (($p['priorite'] ?? null) === 'haute') $q->whereHas('priorite', fn($s) => $s->whereIn('libelle', ['Haute', 'Urgente']));
        if (!empty($p['projet'])) $q->whereHas('projet', fn($s) => $this->filtrerMots($s, ['nom', 'code_projet'], $p['projet']));
        if (!empty($p['recherche'])) $this->filtrerMots($q, ['titre'], $p['recherche']);

        $total = (clone $q)->count();
        $taches = $q->orderByRaw('date_fin IS NULL')->orderBy('date_fin')->limit(self::LIMITE)->get();
        $libStatut = ['a_faire' => 'à faire', 'en_cours' => 'en cours', 'en_retard' => 'en retard', 'terminees' => 'terminées', 'toutes' => ''][$statut] ?? '';
        $titre = trim(($portee === 'miennes' ? 'Vos tâches ' : 'Tâches ').$libStatut).$this->suffixePeriode($p['periode'] ?? null);

        return $this->resultat($titre, $taches->map(fn(Tache $t) => $this->element(
            $t->titre, $t->projet?->nom ? 'Projet : '.$t->projet->nom : 'Tâche autonome',
            $t->date_fin ? 'Échéance '.$this->date($t->date_fin).($t->date_fin->isPast() && !in_array($t->statut?->libelle, ['Terminé', 'Annulé'], true) ? ' · en retard' : '') : 'Sans échéance',
            $t->statut?->libelle, $t->date_fin?->isPast() && !in_array($t->statut?->libelle, ['Terminé', 'Annulé'], true) ? 'danger' : 'secondary',
            route('intranet.taches.show', $t), 'fa-list-check'
        )), route('intranet.taches.index'), null, $total);
    }

    private function projets(array $p, User $u): array
    {
        $portee = $p['portee'] ?? 'miens';
        $q = Projet::query()->with(['statut:id,libelle', 'chefProjet:id,name,prenoms']);
        if ($portee === 'miens') {
            $q->where(fn($w) => $w->where('chef_projet_id', $u->id)->orWhere('created_by', $u->id)->orWhereHas('membres', fn($m) => $m->where('users.id', $u->id))->orWhere(fn($c) => $c->dansCommissionDe($u->id)));
        } elseif (!$this->acces($u, 'projet_intranet', $q)) return $this->refus('les projets');
        match ($p['statut'] ?? 'en_cours') {
            'en_cours'  => $q->whereHas('statut', fn($s) => $s->whereNotIn('libelle', ['Terminé', 'Annulé'])),
            'en_retard' => $q->where('date_fin', '<', now())->whereHas('statut', fn($s) => $s->whereNotIn('libelle', ['Terminé', 'Annulé'])),
            'termines'  => $q->whereHas('statut', fn($s) => $s->where('libelle', 'Terminé')),
            default     => null,
        };
        if (!empty($p['recherche'])) $this->chercher($q, 'projets', $p);
        $total = (clone $q)->count();
        return $this->resultat(($portee === 'miens' ? 'Vos projets' : 'Projets').' '.(['en_cours' => 'en cours', 'en_retard' => 'en retard', 'termines' => 'terminés'][$p['statut'] ?? 'en_cours'] ?? ''),
            $q->orderBy('date_fin')->limit(self::LIMITE)->get()->map(fn(Projet $x) => $this->element(
                $x->nom, 'Chef de projet : '.(trim($x->chefProjet?->prenoms.' '.$x->chefProjet?->name) ?: 'à préciser'),
                'Avancement '.(int) $x->avancement.' %'.($x->date_fin ? ' · fin prévue '.$this->date($x->date_fin) : ''),
                $x->statut?->libelle, 'secondary', route('intranet.projets.show', $x), 'fa-diagram-project')),
            route('intranet.projets.index'), null, $total);
    }

    private function agenda(array $p, User $u): array
    {
        $periode = $p['periode'] ?? 'semaine';
        $q = Evenement::query()->where('statut', '!=', 'annule');
        if (($p['portee'] ?? 'miens') === 'miens') {
            $q->where(fn($w) => $w->where('created_by', $u->id)->orWhereHas('participants', fn($x) => $x->where('users.id', $u->id)));
        } else {
            if (!$this->acces($u, 'evenement', $q)) return $this->refus("l'agenda");
            $q->where(fn($w) => $w->where('is_public', true)->orWhere('created_by', $u->id)->orWhereHas('participants', fn($x) => $x->where('users.id', $u->id)));
        }
        [$debut, $fin] = $this->periode($periode);
        $q->entreDates($debut, $fin);
        if (!empty($p['recherche'])) $this->chercher($q, 'agenda', $p);
        $total = (clone $q)->count();
        return $this->resultat((($p['portee'] ?? 'miens') === 'miens' ? 'Vos réunions et événements' : 'Agenda').$this->suffixePeriode($periode),
            $q->orderBy('date_debut')->limit(self::LIMITE)->get()->map(fn(Evenement $e) => $this->element(
                $e->titre, trim(($e->lieu ?: '').($e->est_visio ? ' · visioconférence' : ''), ' ·') ?: null,
                ($e->journee_entiere ? $this->date($e->date_debut) : $e->date_debut->translatedFormat('l j M · H\hi')),
                null, 'secondary', route('intranet.evenements.show', $e), 'fa-calendar-day')),
            route('intranet.calendrier'), null, $total);
    }

    private function absences(array $p, User $u): array
    {
        $q = Absence::query()->with('employee:id,noms,prenoms,user_id');
        if (($p['portee'] ?? 'toutes') === 'miennes') $q->whereHas('employee', fn($e) => $e->where('user_id', $u->id));
        elseif (!$this->acces($u, 'absence', $q)) return $this->refus('les absences');
        [$debut, $fin] = $this->periode($p['periode'] ?? 'aujourdhui');
        $q->where('debut', '<=', $fin)->where('fin', '>=', $debut);
        match ($p['statut'] ?? 'toutes') { 'en_attente' => $q->where('statut', 1), 'validees' => $q->where('statut', 2), default => null };
        if (!empty($p['recherche'])) $q->whereHas('employee', fn($e) => $this->chercher($e, 'absences', $p));
        $total = (clone $q)->count();
        return $this->resultat('Absences'.$this->suffixePeriode($p['periode'] ?? 'aujourdhui'),
            $q->orderBy('debut')->limit(self::LIMITE)->get()->map(fn(Absence $a) => $this->element(
                trim($a->employee?->prenoms.' '.$a->employee?->noms) ?: 'Collaborateur', $a->label ?: $a->type_abscence,
                'Du '.$this->date($a->debut).' au '.$this->date($a->fin),
                [1 => 'En attente', 2 => 'Validée', 3 => 'Refusée'][$a->statut] ?? null, (int) $a->statut === 2 ? 'success' : 'warning',
                route('rh.absences.show', $a), 'fa-user-clock')),
            route('rh.absences.index'), 'Aucune absence sur cette période.', $total);
    }

    private function courriers(array $p, User $u): array
    {
        $q = Courrier::query();
        if (($p['portee'] ?? 'assignes') === 'assignes') $q->assignesAUser($u->id);
        elseif (!$this->acces($u, 'courrier', $q)) return $this->refus('les courriers');
        match ($p['statut'] ?? 'en_attente') { 'en_attente' => $q->enAttente(), 'urgents' => $q->where('urgent', true)->enAttente(), default => null };
        if (!empty($p['recherche'])) $this->chercher($q, 'courriers', $p);
        $total = (clone $q)->count();
        return $this->resultat((($p['portee'] ?? 'assignes') === 'assignes' ? 'Courriers à traiter' : 'Courriers en attente'),
            $q->orderByRaw('echeance_traitement IS NULL')->orderBy('echeance_traitement')->limit(self::LIMITE)->get()->map(fn(Courrier $c) => $this->element(
                $c->objet, trim(($c->reference ? $c->reference.' · ' : '').($c->type === 'depart' ? 'Départ' : 'Arrivée').($c->expediteur ? ' · '.$c->expediteur : '')),
                $c->echeance_traitement ? 'À traiter avant le '.$this->date($c->echeance_traitement) : ($c->date_reception ? 'Reçu le '.$this->date($c->date_reception) : null),
                $c->urgent ? 'Urgent' : $c->statut_libelle, $c->urgent ? 'danger' : 'secondary', route('intranet.courriers.show', $c), 'fa-envelope')),
            route('intranet.courriers.index'), null, $total);
    }

    private function opportunites(array $p, User $u): array
    {
        $q = Opportunite::query()->with(['etape:id,nom,est_gagnee,est_perdue,est_finale', 'organisation:id,nom']);
        if (!$this->acces($u, 'opportunite', $q)) return $this->refus('les opportunités');
        if (($p['portee'] ?? 'toutes') === 'miennes') $q->where(fn($w) => $w->where('responsable_id', $u->id)->orWhere('created_by', $u->id));
        match ($p['statut'] ?? 'ouvertes') {
            'ouvertes' => $q->where(fn($w) => $w->whereNull('etape_id')->orWhereHas('etape', fn($e) => $e->where('est_finale', false))),
            'gagnees'  => $q->whereHas('etape', fn($e) => $e->where('est_gagnee', true)),
            'perdues'  => $q->whereHas('etape', fn($e) => $e->where('est_perdue', true)),
            default    => null,
        };
        if (!empty($p['recherche'])) $this->chercher($q, 'opportunites', $p);
        $total = (clone $q)->count();
        return $this->resultat('Opportunités '.(['ouvertes' => 'en cours', 'gagnees' => 'gagnées', 'perdues' => 'perdues'][$p['statut'] ?? 'ouvertes'] ?? ''),
            $q->orderByDesc('valeur')->limit(self::LIMITE)->get()->map(fn(Opportunite $o) => $this->element(
                $o->titre, $o->organisation?->nom, $this->montant($o->valeur, $o->devise).($o->date_echeance ? ' · échéance '.$this->date($o->date_echeance) : ''),
                $o->etape?->nom, 'secondary', route('intranet.opportunites.show', $o), 'fa-bullseye')),
            route('intranet.opportunites.index'), null, $total);
    }

    private function factures(array $p, User $u): array
    {
        $q = Facture::query();
        if (!$this->acces($u, 'facture', $q)) return $this->refus('les factures');
        match ($p['statut'] ?? 'impayees') {
            'impayees'  => $q->whereIn('statut', [1, 2]),
            'en_retard' => $q->whereIn('statut', [1, 2])->whereDate('date_echeance', '<', today()),
            'reglees'   => $q->where('statut', 3),
            default     => $q->where('statut', '!=', 4),
        };
        if (!empty($p['recherche'])) $this->chercher($q, 'factures', $p);
        $total = (clone $q)->count();
        $reste = (clone $q)->sum(\DB::raw('montant_ttc - COALESCE(montant_regle, 0)'));
        return $this->resultat('Factures '.(['impayees' => 'non réglées', 'en_retard' => 'en retard de paiement', 'reglees' => 'réglées'][$p['statut'] ?? 'impayees'] ?? ''),
            $q->orderBy('date_echeance')->limit(self::LIMITE)->get()->map(fn(Facture $f) => $this->element(
                $f->numero.' — '.Str::limit((string) $f->objet, 60), $f->tiers_libelle ?? null,
                'Reste '.$this->montant($f->montant_ttc - (float) $f->montant_regle).($f->date_echeance ? ' · échéance '.$this->date($f->date_echeance) : ''),
                $f->statut_libelle, $f->statut_couleur, route('finance.factures.show', $f), 'fa-file-invoice-dollar')),
            route('finance.factures.index'), null, $total, in_array($p['statut'] ?? 'impayees', ['impayees', 'en_retard'], true) ? 'Montant restant dû : '.$this->montant($reste).'.' : null);
    }

    private function contacts(array $p, User $u): array
    {
        if (empty($p['recherche'])) return $this->resultat('Contacts', [], null, 'Quel contact cherchez-vous ? Donnez un nom ou une organisation.');
        $q = Contact::query()->with('organisation:id,nom');
        if (!$this->acces($u, 'contact', $q)) return $this->refus('les contacts du CRM');
        $this->chercher($q, 'contacts', $p);
        $total = (clone $q)->count();
        return $this->resultat('Contacts « '.$p['recherche'].' »', $q->orderBy('nom')->limit(self::LIMITE)->get()->map(fn(Contact $c) => $this->element(
            trim($c->prenoms.' '.$c->nom), trim(($c->poste ? $c->poste.' · ' : '').($c->organisation?->nom ?? ''), ' ·') ?: null,
            implode(' · ', array_filter([$c->mobile ?: $c->telephone, $c->email])) ?: null, null, 'secondary', route('intranet.contacts.show', $c), 'fa-address-card')),
            route('intranet.contacts.index'), null, $total);
    }

    private function collaborateurs(array $p, User $u): array
    {
        $q = User::actif();
        if (!empty($p['recherche'])) $this->chercher($q, 'collaborateurs', $p);
        $total = (clone $q)->count();
        return $this->resultat(empty($p['recherche']) ? "Annuaire des collaborateurs" : 'Annuaire « '.$p['recherche'].' »', $q->orderBy('name')->limit(self::LIMITE)->get()->map(fn(User $c) => $this->element(
            trim($c->prenoms.' '.$c->name), $c->poste, implode(' · ', array_filter([$c->email, $c->contact])) ?: null, null, 'secondary',
            route('intranet.annuaire.collaborateurs.show', $c->id), 'fa-id-badge')), route('intranet.annuaire.collaborateurs.index'), null, $total);
    }

    private function mails(array $p, User $u): array
    {
        $q = MailSuivi::where('user_id', $u->id)->where(fn($x) => $x->whereIn('statut', ['a_traiter', 'en_attente'])
            ->orWhere(fn($w) => $w->whereIn('priorite', ['haute', 'urgente'])->where(fn($y) => $y->whereNull('statut')->orWhere('statut', '!=', 'traite'))));
        if (($p['statut'] ?? null) === 'en_retard') $q->whereNotNull('echeance')->whereDate('echeance', '<', today());
        $total = (clone $q)->count();
        return $this->resultat('Mails à traiter', $q->orderByRaw('echeance IS NULL')->orderBy('echeance')->limit(self::LIMITE)->get()->map(fn(MailSuivi $m) => $this->element(
            $m->sujet ?: '(sans objet)', $m->correspondant, $m->echeance ? 'À traiter avant le '.$this->date($m->echeance) : ($m->date_mail ? 'Reçu le '.$this->date($m->date_mail) : null),
            $m->priorite ? ucfirst($m->priorite) : null, in_array($m->priorite, ['haute', 'urgente'], true) ? 'danger' : 'secondary',
            $m->uid ? route('intranet.mails.show', ['compte' => $m->compte_id, 'uid' => $m->uid, 'dossier' => $m->dossier]) : route('intranet.mails.a-traiter'), 'fa-at')),
            route('intranet.mails.a-traiter'), 'Aucun mail classé « à traiter ». Classez vos mails depuis Mail pro.', $total);
    }

    private function notes(array $p, User $u): array
    {
        $q = Note::where('user_id', $u->id);
        if (!empty($p['recherche'])) $this->chercher($q, 'notes', $p);
        $total = (clone $q)->count();
        return $this->resultat('Vos notes'.(!empty($p['recherche']) ? ' « '.$p['recherche'].' »' : ''), $q->orderByDesc('epinglee')->orderByDesc('updated_at')->limit(self::LIMITE)->get()->map(fn(Note $n) => $this->element(
            $n->titre ?: 'Sans titre', Str::limit(trim(html_entity_decode(strip_tags(str_replace('</p>', ' ', (string) $n->contenu)))), 90), 'Modifiée '.$n->updated_at->diffForHumans(),
            $n->epinglee ? 'Épinglée' : null, 'warning', route('intranet.bloc-notes.index'), 'fa-note-sticky')), route('intranet.bloc-notes.index'), null, $total);
    }

    private function recherche(array $p, User $u): array
    {
        if (empty($p['recherche'])) return $this->resultat('Recherche', [], null, 'Que voulez-vous rechercher ?');
        $res = ShareableResolver::search($u, $p['recherche'], 4);
        return $this->resultat('Résultats pour « '.$p['recherche'].' »', collect($res)->take(self::LIMITE)->map(fn($r) => $this->element(
            $r['title'], $r['label'], $r['excerpt'] ? Str::limit($r['excerpt'], 90) : null, null, 'secondary', $r['url'], $r['icon'] ?? 'fa-magnifying-glass')),
            null, 'Rien trouvé pour cette recherche.', count($res));
    }

    // ═══ Outils internes ═══════════════════════════════════

    /** Applique les droits de lecture : global, « propre » (filtré), sinon refus (false). */
    private function acces(User $u, string $entite, Builder $q): bool
    {
        if (Proprietaire::possede($u, "read:{$entite}")) return true;
        if (isset(Proprietaire::entites()[$entite]) && Proprietaire::possede($u, "read:{$entite}:propre")) {
            Proprietaire::restreindreRequete($q, $u, $entite);
            return true;
        }
        return false;
    }

    private function refus(string $quoi): array
    {
        return ['titre' => 'Accès non autorisé', 'resume' => "Vous n'avez pas le droit de consulter {$quoi}.", 'elements' => [], 'total' => 0, 'lien_tout' => null, 'refus' => true];
    }

    private function resultat(string $titre, $elements, ?string $lienTout, ?string $vide = null, ?int $total = null, ?string $complement = null): array
    {
        $elements = collect($elements)->values()->all();
        $total ??= count($elements);
        $resume = $total === 0 ? ($vide ?? 'Aucun résultat.')
            : ($total === 1 ? '1 résultat.' : $total.' résultats'.($total > count($elements) ? ' (les '.count($elements).' premiers affichés)' : '').'.');
        return ['titre' => $titre, 'resume' => trim($resume.' '.($complement ?? '')), 'elements' => $elements, 'total' => $total, 'lien_tout' => $total > count($elements) || $total > 0 ? $lienTout : null];
    }

    private function element(string $titre, ?string $sousTitre, ?string $meta, ?string $badge, string $couleur, ?string $url, string $icone): array
    {
        return ['titre' => Str::limit($titre, 140), 'sous_titre' => $sousTitre ? Str::limit($sousTitre, 140) : null, 'meta' => $meta, 'badge' => $badge, 'couleur' => $couleur, 'url' => $url, 'icone' => $icone];
    }

    /** Période relative → [début, fin]. */
    public function periode(?string $periode): ?array
    {
        return match ($periode) {
            'aujourdhui'        => [today()->startOfDay(), today()->endOfDay()],
            'demain'            => [today()->addDay()->startOfDay(), today()->addDay()->endOfDay()],
            'semaine'           => [now()->startOfWeek(), now()->endOfWeek()],
            'semaine_prochaine' => [now()->addWeek()->startOfWeek(), now()->addWeek()->endOfWeek()],
            'mois'              => [now()->startOfMonth(), now()->endOfMonth()],
            'a_venir'           => [now(), now()->addDays(30)->endOfDay()],
            default             => null,
        };
    }

    private function suffixePeriode(?string $periode): string
    {
        return ['aujourdhui' => " aujourd'hui", 'demain' => ' demain', 'semaine' => ' cette semaine', 'semaine_prochaine' => ' la semaine prochaine', 'mois' => ' ce mois-ci', 'a_venir' => ' à venir'][$periode] ?? '';
    }

    private const ACCENTS = ['àâäáãåéèêëíìîïóòôöõúùûüçñ', 'aaaaaaeeeeiiiiooooouuuucn'];

    /** Expression SQL d'une colonne en minuscules et sans accents. */
    private function sansAccent(string $col): string
    {
        return "translate(lower(coalesce({$col}::text, '')), '".self::ACCENTS[0]."', '".self::ACCENTS[1]."')";
    }

    /** Recherche des mots de « recherche » dans les champs retenus de l'outil (option « champs », tous par défaut). */
    private function chercher(Builder $q, string $outil, array $p): void
    {
        $carte = self::CHAMPS[$outil];
        $cles = array_filter(explode(',', self::champsValides($outil, $p['champs'] ?? null))) ?: array_keys($carte);
        $colonnes = array_values(array_filter(array_map(fn($k) => $carte[$k][0], $cles), fn($c) => $c[0] !== '@'));
        $organisation = in_array('organisation', $cles, true) && isset($carte['organisation']);
        $this->filtrerMots($q, $colonnes, $p['recherche'], $organisation
            ? fn($w, $mot) => $w->orWhereHas('organisation', fn($o) => $o->whereRaw($this->sansAccent('nom').' like ?', ['%'.$mot.'%'])) : null);
    }

    /** Chaque mot recherché doit apparaître dans l'une des colonnes (sans tenir compte des accents ni de la casse). */
    private function filtrerMots(Builder $q, array $colonnes, string $texte, ?callable $relation = null): void
    {
        foreach (array_unique(explode(' ', Comprehension::normaliser($texte))) as $mot) {
            if (strlen($mot) < 2) continue;
            $q->where(function ($w) use ($colonnes, $mot, $relation) {
                foreach ($colonnes as $c) $w->orWhereRaw($this->sansAccent($c).' like ?', ['%'.$mot.'%']);
                if ($relation) $relation($w, $mot);
            });
        }
    }

    private function like(string $t): string
    {
        return '%'.str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $t).'%';
    }

    private function date($d): string
    {
        return Carbon::parse($d)->translatedFormat('j M Y');
    }

    private function montant($m, ?string $devise = null): string
    {
        return number_format((float) $m, 0, ',', ' ').' '.($devise ?: 'XAF');
    }
}
