<?php

namespace App\Services;

use App\Mail\AvisMail;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

/**
 * Prévient les personnes à qui un contenu est assigné ou destiné, sur trois canaux :
 *  - intranet : notification (cloche de la barre du haut, page « Notifications ») ;
 *  - mail : message à leur adresse professionnelle (mailer de l'application, .env MAIL_*) ;
 *  - push : téléphone / ordinateur où l'application est installée (App\Services\Push).
 * L'auteur de l'action n'est jamais prévenu de sa propre action. Mail et push suivent les
 * préférences de chacun (Mon compte › Application) ; la notification intranet est toujours créée.
 */
class Notifier
{
    public const TYPE = 'App\\Notifications\\Avis';

    /** Au-delà, pas de mail (diffusion très large : la notification intranet suffit). */
    private const MAX_MAILS = 300;

    /**
     * @param iterable<User|int> $destinataires
     * @param array{titre:string, corps?:string, url?:string, tag?:string, icone?:string, systeme?:bool} $message
     *        systeme : notification émise par l'application (badge…) : personne n'en est exclu, aucun auteur affiché
     */
    public static function envoyer(iterable $destinataires, string $categorie, array $message): void
    {
        $auteur = empty($message['systeme']) ? auth()->user() : null;
        $ids = collect($destinataires)->map(fn($u) => $u instanceof User ? $u->id : (int) $u)->filter()->unique()
            ->reject(fn($id) => $id === $auteur?->id)->values();
        if ($ids->isEmpty()) return;
        $users = User::query()->withoutGlobalScopes()->whereIn('id', $ids)->where('statut', 1)
            ->get(['id', 'name', 'prenoms', 'email', 'extra_attributes']);
        if ($users->isEmpty()) return;

        $donnees = [
            'categorie' => $categorie,
            'titre'     => mb_substr($message['titre'], 0, 200),
            'corps'     => mb_substr(trim(strip_tags((string) ($message['corps'] ?? ''))), 0, 500),
            'url'       => $message['url'] ?? null,
            'icone'     => $message['icone'] ?? (self::ICONES[$categorie] ?? 'fa-bell'),
            'auteur'    => $auteur ? trim(($auteur->prenoms ?? '').' '.$auteur->name) : null,
            'tag'       => $message['tag'] ?? null,
        ];

        // 1. Intranet
        $maintenant = now();
        $json = json_encode($donnees, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        foreach ($users->chunk(500) as $lot) {
            DB::table('notifications')->insert($lot->map(fn(User $u) => [
                'id' => (string) Str::uuid(), 'type' => self::TYPE,
                'notifiable_type' => User::class, 'notifiable_id' => $u->id,
                'data' => $json, 'read_at' => null, 'created_at' => $maintenant, 'updated_at' => $maintenant,
            ])->values()->all());
        }

        // 2. Push (préférences « push » de chacun)
        Push::envoyer($users->pluck('id'), $categorie, $message);

        // 3. Mail, après l'envoi de la page (aucune attente pour l'auteur)
        $mails = $users->filter(fn(User $u) => self::accepteMail($u, $categorie) && filter_var($u->email, FILTER_VALIDATE_EMAIL));
        if ($mails->isNotEmpty() && $mails->count() <= self::MAX_MAILS && self::mailConfigure()) {
            defer(fn() => self::envoyerMails($mails, $donnees));
        }
    }

    public const ICONES = [
        'taches' => 'fa-list-check', 'agenda' => 'fa-calendar-day', 'rh' => 'fa-user-clock', 'messages' => 'fa-comments',
        'contenus' => 'fa-bullhorn', 'courrier' => 'fa-envelope-open-text', 'projets' => 'fa-diagram-project',
        'validations' => 'fa-stamp', 'incidents' => 'fa-triangle-exclamation', 'salles' => 'fa-door-open',
    ];

    public static function accepteMail(User $u, string $categorie): bool
    {
        return (bool) data_get($u->extra_attributes, "mail.$categorie", true);
    }

    /** Son à l'arrivée d'une notification (page ouverte) : désactivé tant que l'utilisateur ne l'active pas. */
    public static function accepteSon(User $u, string $categorie): bool
    {
        return (bool) data_get($u->extra_attributes, "son.$categorie", false);
    }

    /** Un serveur d'envoi est configuré (.env MAIL_*) : sinon, pas de tentative d'envoi. */
    public static function mailConfigure(): bool
    {
        $m = config('mail.default');
        if (in_array($m, ['log', 'array', null, ''], true)) return false;
        return $m !== 'smtp' || (bool) config('mail.mailers.smtp.host');
    }

    private static function envoyerMails(Collection $users, array $donnees): void
    {
        @set_time_limit(0);
        foreach ($users as $u) {
            try {
                Mail::to($u->email, trim(($u->prenoms ?? '').' '.$u->name))->send(new AvisMail($donnees, $u));
            } catch (\Throwable $e) {
                logger()->warning("Notification par mail non envoyée à {$u->email} : ".$e->getMessage());
            }
        }
    }

    // ═══ Cibles (personnes, équipes, entités) → personnes ═══

    /**
     * Personnes désignées par des cibles : une personne, les membres d'une équipe de travail,
     * ou les membres d'une entité de l'organigramme et de ses sous-entités.
     * @param array<int, array{type:string, id:int|string}> $cibles
     */
    public static function personnes(array $cibles): Collection
    {
        $ids = collect();
        foreach ($cibles as $c) {
            $id = (int) ($c['id'] ?? 0);
            if ($id <= 0) continue;
            $ids = $ids->merge(match ($c['type'] ?? null) {
                'user'   => [$id],
                'groupe' => DB::table('intranet_groupe_user')->where('groupe_id', $id)->pluck('user_id'),
                'entite', 'service' => DB::table('organisation_user')
                    ->whereIn('organisation_id', \App\Models\Organisation::idsAvecSousEntites($id))
                    ->where(fn($q) => $q->whereNull('date_depart')->orWhere('date_depart', '>=', now()->toDateString()))
                    ->pluck('user_id'),
                default  => [],
            });
        }
        return $ids->map(fn($v) => (int) $v)->unique()->values();
    }

    /** Contenu publié pour un public restreint : prévient les personnes nouvellement ciblées. */
    public static function contenuPartage(\Illuminate\Database\Eloquent\Model $contenu, iterable $ids): void
    {
        [$type, $url] = self::descriptionContenu($contenu);
        $tag = Str::kebab(class_basename($contenu)).'-'.$contenu->getKey();
        // Déjà prévenus à l'instant pour ce contenu (invitation, assignation…) : pas de seconde notification
        $recents = DB::table('notifications')->where('created_at', '>=', now()->subMinutes(5))
            ->whereRaw("(data::jsonb)->>'tag' = ?", [$tag])->pluck('notifiable_id')->map(fn($v) => (int) $v);
        $ids = collect($ids)->map(fn($v) => (int) $v)->diff($recents);
        if ($ids->isEmpty()) return;
        $titre = (string) ($contenu->title ?? $contenu->titre ?? $contenu->nom ?? $contenu->label ?? $contenu->objet ?? '');
        if ($titre === '' && isset($contenu->contenu)) $titre = Str::limit(trim(strip_tags((string) $contenu->contenu)), 80);
        self::envoyer($ids, 'contenus', [
            'titre' => $type.' partagé'.(in_array($type, ['Annonce', 'Actualité', 'Archive', 'Publication', 'Tâche', 'Opportunité', 'Activité'], true) ? 'e' : '').' avec vous : '.$titre,
            'corps' => Str::limit(trim(strip_tags((string) ($contenu->extrait ?? $contenu->description ?? ''))), 240),
            'url'   => $url,
            'tag'   => $tag,
            'icone' => self::ICONES_CONTENUS[class_basename($contenu)] ?? 'fa-share-nodes',
        ]);
    }

    private const ICONES_CONTENUS = [
        'Annonce' => 'fa-bullhorn', 'News' => 'fa-newspaper', 'Evenement' => 'fa-calendar-day', 'Ressource' => 'fa-folder-open',
        'Media' => 'fa-photo-film', 'Archive' => 'fa-box-archive', 'WikiArticle' => 'fa-book', 'Tache' => 'fa-list-check',
        'Courrier' => 'fa-envelope-open-text', 'Projet' => 'fa-diagram-project', 'Rapport' => 'fa-file-lines', 'Post' => 'fa-comment-dots',
    ];

    /** @return array{0:string, 1:?string} libellé du type, lien vers le contenu */
    private static function descriptionContenu(\Illuminate\Database\Eloquent\Model $c): array
    {
        $types = [
            'Annonce' => ['Annonce', 'intranet.annonces.show'], 'News' => ['Actualité', 'intranet.news.show'],
            'Evenement' => ['Événement', 'intranet.evenements.show'], 'Ressource' => ['Document', 'intranet.ressources.show'],
            'Media' => ['Média', 'intranet.mediatheque.show'], 'Archive' => ['Archive', 'intranet.archives.show'],
            'WikiArticle' => ['Article', 'intranet.wiki.show'], 'Tache' => ['Tâche', 'intranet.taches.show'],
            'Courrier' => ['Courrier', 'intranet.courriers.show'], 'Projet' => ['Projet', 'intranet.projets.show'],
            'Rapport' => ['Rapport', 'intranet.rapports.show'], 'Template' => ['Modèle', 'intranet.templates.show'],
            'Post' => ['Publication', 'social.posts.show'], 'Contact' => ['Contact', 'intranet.contacts.show'],
            'Opportunite' => ['Opportunité', 'intranet.opportunites.show'],
        ];
        [$libelle, $route] = $types[class_basename($c)] ?? ['Contenu', null];
        if (class_basename($c) === 'Ressource' && $c->est_dossier) {
            return ['Dossier', route('intranet.ressources.index', ['dossier' => $c->getKey()])];
        }
        try {
            return [$libelle, $route ? route($route, $c) : null];
        } catch (\Throwable) {
            return [$libelle, null];
        }
    }

}
