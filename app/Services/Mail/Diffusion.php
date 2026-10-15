<?php

namespace App\Services\Mail;

use App\Models\Intranet\Contact;
use App\Models\Intranet\ContactOrganisation;
use App\Models\Intranet\Groupe;
use App\Models\Intranet\MailListe;
use App\Models\Intranet\SecteurActivite;
use App\Models\Intranet\Service;
use App\Models\User;
use Illuminate\Support\Collection;
use Symfony\Component\Mime\Address;

/**
 * Envoi groupé du Mail pro : listes de diffusion, entités (services de l'annuaire,
 * sous-entités comprises), équipes et groupes de contacts CRM. Dans les champs À / Cc / Cci,
 * un groupe est un jeton remplacé par les adresses à l'envoi :
 *   liste:12, entite:3, equipe:5            — collaborateurs / listes
 *   crm:0                                   — tous les contacts CRM
 *   crmcat:client                           — contacts CRM d'une catégorie
 *   crmorg:7                                — contacts d'une organisation CRM (+ son adresse)
 *   secteur:4                               — contacts des organisations d'un secteur d'activité
 * Les groupes CRM demandent le droit read:contact.
 */
class Diffusion
{
    public const MOTIF_JETON = '/^(?:(liste|entite|equipe|crm|crmorg|secteur):(\d+)|(crmcat):([a-z_]{2,30}))$/';

    public const CATEGORIES_CRM = ['client' => 'Clients', 'fournisseur' => 'Fournisseurs', 'partenaire' => 'Partenaires', 'sponsor' => 'Sponsors', 'prospect' => 'Prospects', 'autre' => 'Autres contacts'];

    /** Groupes proposés à l'utilisateur (autocomplétion / fenêtre Répertoire). */
    public static function groupes(User $user, string $q = '', int $limite = 100): Collection
    {
        $like = '%'.str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $q).'%';
        $filtre = fn($b, string $col) => $q !== '' ? $b->where($col, 'ilike', $like) : $b;

        $listes = $filtre(MailListe::accessibles($user)->withCount('membres'), 'nom')->orderBy('nom')->limit($limite)->get()
            ->map(fn($l) => self::entree("liste:{$l->id}", $l->nom, 'liste',
                $l->membres_count.' membre(s)'.($l->proprietaire_id === $user->id ? '' : ' · liste de '.trim($l->proprietaire?->prenoms.' '.$l->proprietaire?->name))));

        $entites = $filtre(Service::actif(), 'nom')->orderBy('nom')->limit($limite)->get()
            ->map(function ($s) {
                $ids = self::idsEntite($s->id);
                $n = User::actif()->whereHas('services', fn($x) => $x->whereIn('intranet_services.id', $ids)->whereNull('intranet_service_user.date_depart'))->count();
                return self::entree("entite:{$s->id}", $s->nom, 'entite',
                    $s->type_entite_libelle.(count($ids) > 1 ? ' et sous-entités' : '').' · '.$n.' membre(s)');
            });

        $equipes = $filtre(Groupe::query()->withCount('membres'), 'nom')->orderBy('nom')->limit($limite)->get()
            ->map(fn($g) => self::entree("equipe:{$g->id}", $g->nom, 'equipe', $g->membres_count.' membre(s)'));

        $crm = collect();
        if ($user->can('read:contact')) {
            $avecEmail = fn($b) => $b->whereNotNull('email')->where('email', '!=', '');
            $tous = $avecEmail(Contact::query())->count();
            if ($tous && ($q === '' || mb_stripos('tous les contacts crm', $q) !== false)) {
                $crm->push(self::entree('crm:0', 'Tous les contacts CRM', 'crm', $tous.' contact(s)'));
            }
            $parCategorie = $avecEmail(Contact::query())->whereNotNull('categorie')->groupBy('categorie')
                ->selectRaw('categorie, count(*) as n')->pluck('n', 'categorie');
            foreach (self::CATEGORIES_CRM as $code => $nom) {
                if (($parCategorie[$code] ?? 0) && ($q === '' || mb_stripos($nom, $q) !== false)) {
                    $crm->push(self::entree("crmcat:{$code}", 'CRM — '.$nom, 'crm', $parCategorie[$code].' contact(s)'));
                }
            }
            $crm = $crm->concat($filtre(SecteurActivite::query(), 'nom')->orderBy('nom')->limit($limite)->get()
                ->map(function ($sa) use ($avecEmail) {
                    $n = $avecEmail(Contact::whereHas('organisation', fn($o) => $o->where('secteur_id', $sa->id)))->count();
                    return $n ? self::entree("secteur:{$sa->id}", 'Secteur — '.$sa->nom, 'crm', $n.' contact(s)') : null;
                })->filter());
            $crm = $crm->concat($filtre(ContactOrganisation::query()->withCount(['contacts' => fn($c) => $avecEmail($c)]), 'nom')
                ->orderBy('nom')->limit($q === '' ? 30 : $limite)->get()
                ->filter(fn($o) => $o->contacts_count || $o->email)
                ->map(fn($o) => self::entree("crmorg:{$o->id}", $o->nom, 'crmorg', $o->contacts_count.' contact(s)'.($o->email ? " + adresse de l'organisation" : ''))));
        }

        return $listes->concat($entites)->concat($equipes)->concat($crm)->values();
    }

    private static function entree(string $jeton, string $nom, string $type, string $info): array
    {
        return ['valeur' => $jeton, 'nom' => $nom, 'email' => '', 'info' => $info, 'type' => $type];
    }

    public static function estJeton(string $valeur): bool
    {
        return (bool) preg_match(self::MOTIF_JETON, trim($valeur));
    }

    /**
     * Adresses d'un groupe, si l'utilisateur y a accès (null sinon).
     * @return Address[]|null
     */
    public static function adresses(string $jeton, User $user): ?array
    {
        if (!preg_match(self::MOTIF_JETON, trim($jeton), $m)) return null;
        $type = ($m[1] ?? '') !== '' ? $m[1] : $m[3];
        $id = ($m[1] ?? '') !== '' ? $m[2] : $m[4];
        if (in_array($type, ['crm', 'crmcat', 'crmorg', 'secteur'], true) && !$user->can('read:contact')) return null;

        $paires = match ($type) {
            'crm'     => self::membresContacts(Contact::query()),
            'crmcat'  => isset(self::CATEGORIES_CRM[$id]) ? self::membresContacts(Contact::where('categorie', $id)) : null,
            'crmorg'  => ($org = ContactOrganisation::find($id))
                            ? [...($org->email ? [[$org->email, $org->nom]] : []), ...self::membresContacts(Contact::where('organisation_id', $id))]
                            : null,
            'secteur' => SecteurActivite::whereKey($id)->exists()
                            ? self::membresContacts(Contact::whereHas('organisation', fn($o) => $o->where('secteur_id', $id)))
                            : null,
            'liste'  => self::membresListe((int) $id, $user),
            'entite' => self::membresUtilisateurs(User::actif()->whereHas('services', fn($s) => $s
                            ->whereIn('intranet_services.id', self::idsEntite((int) $id))->whereNull('intranet_service_user.date_depart'))),
            'equipe' => Groupe::whereKey($id)->exists()
                            ? self::membresUtilisateurs(User::actif()->whereHas('groupesIntranet', fn($g) => $g->whereKey($id)))
                            : null,
        };
        if ($paires === null) return null;

        $res = [];
        foreach ($paires as [$email, $nom]) {
            if (filter_var($email, FILTER_VALIDATE_EMAIL)) $res[mb_strtolower($email)] = new Address($email, (string) $nom);
        }
        return array_values($res);
    }

    /** Libellé lisible d'un jeton (affichage d'un brouillon, messages d'erreur). */
    public static function libelle(string $jeton): string
    {
        if (!preg_match(self::MOTIF_JETON, $jeton, $m)) return $jeton;
        $type = ($m[1] ?? '') !== '' ? $m[1] : $m[3];
        $id = ($m[1] ?? '') !== '' ? $m[2] : $m[4];
        $nom = match ($type) {
            'liste'   => MailListe::whereKey($id)->value('nom'),
            'entite'  => Service::whereKey($id)->value('nom'),
            'equipe'  => Groupe::whereKey($id)->value('nom'),
            'crm'     => 'Tous les contacts CRM',
            'crmcat'  => isset(self::CATEGORIES_CRM[$id]) ? 'CRM — '.self::CATEGORIES_CRM[$id] : null,
            'crmorg'  => ContactOrganisation::whereKey($id)->value('nom'),
            'secteur' => ($n = SecteurActivite::whereKey($id)->value('nom')) ? 'Secteur — '.$n : null,
        };
        return $nom ?? $jeton;
    }

    private static function membresListe(int $id, User $user): ?array
    {
        $liste = MailListe::accessibles($user)->whereKey($id)->with('membres.utilisateur', 'membres.contact')->first();
        if (!$liste) return null;
        return $liste->membres->map(function ($m) {
            // Adresse à jour : celle du compte ou du contact s'il existe encore, sinon celle enregistrée
            if ($m->type === 'collaborateur') {
                return $m->utilisateur && $m->utilisateur->statut ? [$m->utilisateur->email, trim($m->utilisateur->prenoms.' '.$m->utilisateur->name)] : null;
            }
            if ($m->type === 'contact' && $m->contact) {
                return [$m->contact->email ?: $m->email, trim($m->contact->prenoms.' '.$m->contact->nom)];
            }
            return [$m->email, $m->nom];
        })->filter()->values()->all();
    }

    private static function membresContacts($requete): array
    {
        return $requete->whereNotNull('email')->where('email', '!=', '')->get(['email', 'nom', 'prenoms'])
            ->map(fn($c) => [$c->email, trim($c->prenoms.' '.$c->nom)])->all();
    }

    /** Type d'un jeton (liste, entite, equipe, crm, crmcat, crmorg, secteur). */
    public static function typeJeton(string $jeton): ?string
    {
        return preg_match(self::MOTIF_JETON, trim($jeton), $m) ? (($m[1] ?? '') !== '' ? $m[1] : $m[3]) : null;
    }

    private static function membresUtilisateurs($requete): array
    {
        return $requete->get(['id', 'email', 'name', 'prenoms'])
            ->map(fn($u) => [$u->email, trim($u->prenoms.' '.$u->name)])->all();
    }

    /** L'entité et toutes ses sous-entités actives. */
    public static function idsEntite(int $id): array
    {
        static $enfants = null;
        $enfants ??= Service::actif()->whereNotNull('parent_id')->get(['id', 'parent_id'])->groupBy('parent_id')->map->pluck('id');
        $ids = [$id];
        for ($i = 0; $i < count($ids) && $i < 500; $i++) {
            foreach ($enfants[$ids[$i]] ?? [] as $e) if (!in_array($e, $ids, true)) $ids[] = $e;
        }
        return $ids;
    }
}
