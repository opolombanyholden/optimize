# OptimiZe — Guide projet pour Claude Code

> ERP modulaire intégré développé par Yubile Technologie. Stack Laravel 12 + Bootstrap 5.

## Vue d'ensemble

OptimiZe est une **solution de gestion intégrée d'entreprise** combinant un intranet collaboratif et plusieurs sous-ensembles ERP. La cible est l'usage interne pour des organisations africaines (devise par défaut XAF).

Le projet est à **~85% complet**. Modules core fonctionnels, quelques modules en cours.

## Stack technique

| Couche | Technologie |
|---|---|
| Backend | Laravel 12 (PHP 8.3) |
| Base de données | **PostgreSQL 17** (migré depuis MySQL le 2026-05-08) |
| Frontend | Blade + Bootstrap 5 + Font Awesome 6 + Inter font |
| Permissions | Spatie Laravel-Permission |
| Multi-select / search | Tom Select 2.3 |
| WYSIWYG | Jodit 4.22 (intranet, hébergé dans `public/js/vendor/jodit`) ; Quill 2.0 pour mails, newsletters, signatures, `/social` |
| Calendrier | FullCalendar 6 |
| Drag & drop | SortableJS |
| Server local | MAMP (Apache port 8888) ou `php artisan serve` (port 8000) |

### Connexion DB
```env
DB_CONNECTION=pgsql
DB_HOST=127.0.0.1
DB_PORT=5432
DB_DATABASE=optimiz
DB_USERNAME=optimiz
DB_PASSWORD=passe@2026
```

Backup MySQL initial : `storage/backups/mysql_optimiz_*.sql`

## Architecture des sous-ensembles

```
optimiz/
├── INTRANET (portal central)
│   ├── Communication : Annonces, News
│   ├── Agenda : Calendrier, Événements
│   ├── CRM : Contacts, Organisations, Opportunités, Pipeline
│   ├── Documents & GED : Courrier, Ressources, Médiathèque, Archives, Templates
│   ├── Connaissances : Wiki
│   └── Annuaire : Collaborateurs, Services, Équipes
│
├── ERP sous-ensembles (modules autonomes)
│   ├── Finance & Budget       (✅ complet)
│   ├── RH & Paiement          (✅ complet)
│   ├── Achat & Approvisionnement (✅ complet)
│   ├── Moyens Généraux        (✅ complet)
│   ├── Projets/Tâches PMP     (🟡 quasi complet)
│   └── Objectifs & KPI        (🔴 à démarrer)
│
└── ADMINISTRATION
    ├── Organisations
    ├── Utilisateurs / Rôles / Permissions
    └── Paramétrage (rôles projet, statuts, etc.)
```

## Conventions clés

### Routes
- Préfixes par sous-ensemble : `intranet.*`, `projet.*`, `finance.*`, `rh.*`, `appro.*`, `mg.*`, `admin.*`
- Resources : utiliser `->parameters(['taches' => 'tache'])` quand le pluriel français est tronqué par Laravel (ex: `taches` → `{tach}` par défaut)

### Modèles polymorphiques
4 systèmes polymorphiques existent et sont réutilisables :
- **HasPiecesJointes** (table `intranet_pieces_jointes`) — médias attachables à n'importe quel modèle
- **HasValidation** (tables `intranet_valideurs` + `intranet_historique_validations`) — workflow de clôture pour Projet/Phase/Jalon/Tâche
- **HasProtection** (table `intranet_demandes_modification`) — verrouillage des entités avec contenu, demandes de modif/suppression nécessitent approbation super-admin
- **HasCommentaires** + **HasLikes** + **HasVues** + **HasPublication** — interactions sociales

### Cascade calculée (PMP)
Avancement et coûts cascadent automatiquement :
```
Tâches (avec ponderation %) → Phase (cout_estime/cout_reel) → Projet (budget_consomme)
```
Tâche dans un projet (projet, phase ou jalon) : `ponderation` obligatoire (> 0), contrôlée aussi dans `Tache::saving`. Dates réelles et temps (`heures_estimees`, `temps_reel_heures`) calculés dans `Tache::suivreDatesEtTemps()`, jamais saisis (`config/taches.php`). Le responsable ou un assigné démarre sa tâche : `taches.demarrer` (`estConfieeA`, `peutDemarrer`). Tâche hors projet : pondération vidée ; validée → statut Terminé et avancement 100 %.

Les méthodes : `Projet::recalculerAvancement()`, `ProjetPhase::cout_estime`, `Tache::cout_total_reel`.

### Statuts ERP legacy
Les anciennes tables ERP (`absences`, `commande_fournisseurs`, `dysfonctionnements`) utilisent **`statut` en INTEGER** (1 = en attente / en cours / ouvert), pas en string. PostgreSQL est strict — toujours passer un int.

### Permissions (`action:entite`) et droits « propres »
- Le middleware `permission:` est `App\Http\Middleware\PermissionOuPropre` (alias redéfini dans `bootstrap/app.php`), même syntaxe que Spatie.
- **La lecture ne suffit pas pour écrire** : sur une route `create/store/edit/update/destroy` (ou une écriture POST/PUT/DELETE), `read:x` est remplacé par l'action réelle (`create:x`, `update:x`, `delete:x`, `validate:x`…, voir `actionRequise()`). Aperçus, RSVP et générations restent en lecture.
- **Droits sur ses propres données** : `{read|update|publish|delete}:{entite}:propre`. La règle de propriété de chaque entité est déclarée dans `config/proprietes.php` (fiche employé liée, `created_by`, relation…). Un utilisateur qui n'a que la version « propre » voit des listes filtrées (portée globale `ScopeProprietaire`) et ne peut ni ouvrir, ni modifier, ni réattribuer l'enregistrement d'un autre.
- Nouvelle entité : ajouter les permissions au `RolePermissionSeeder` et, si elle a un propriétaire, une ligne dans `config/proprietes.php` puis `php artisan db:seed --class=PermissionsPropresSeeder`.
- Dans les vues, passer le modèle : `@can('update:affilie', $affilie)` accepte le propriétaire.
- **Auteur ≠ concerné** : le 3ᵉ élément facultatif d'une ligne de `config/proprietes.php` réserve les écritures (update/publish/delete) à l'auteur ; les personnes concernées (assignés, responsable, membres, `valideur`) ne font que lire. Leurs actions propres sont vérifiées dans le contrôleur (soumettre une tâche : route en `read:` + nom `soumettre` ; valider : `validate:x` + `estValideur()`).
- **Auto-assignation** : l'auteur non assigné d'une tâche, projet, événement, courrier, opportunité, objectif ou plan d'action s'assigne d'un clic (`App\Support\AutoAssignation`, `@include('_partials.auto-assignation', ['modele' => $x])`) ; ne remplace jamais une personne désignée.
- **Verrou de l'auteur** : avec un droit « propre », l'auteur modifie / supprime son enregistrement tant qu'il n'est ni validé ni pris en main par un autre (section `verrous` de `config/proprietes.php`, `App\Support\Verrou`). Bloque seulement les routes `edit/update/destroy` (redirection + message) ; les actions de suivi (soumettre, fermer, accuser réception) restent permises. Un droit global n'est jamais verrouillé. Vues : `@modifiable($m)` / `@modifiable($m, 'delete')` et le badge `intranet._partials.verrou`.
- Rôle agent (`user`) : `php artisan droits:agent --essai` puis sans `--essai` (liste dans `App\Console\Commands\DroitsAgent`). Les tableaux de bord d'ensemble (RH, Finance, Logistique, Objectifs) exigent un droit global (`Proprietaire::accesGlobal`).

### Filtres avancés des listes (façon CRM)
- `config/filtres.php` (champs, choix, dates, tris par liste ; pas de fonction anonyme dans les valeurs : config:cache) + `App\Support\FiltresListe`. Contrôleur : `->filtresAvances('liste')` avant les `orderBy` ; vue : `@include('_partials.filtres', ['liste' => 'liste'])`. Adresse : `f[champ][o]`, `f[champ][v][]`, `ftri`, `fsens`.
- S'ajoute aux droits (ET) : ne montre jamais plus. Filtres enregistrés par personne : `filtres_enregistres`.

### Filtre par collaborateur et supervision
- `App\Support\FiltreCollaborateur` : super-admin (tous) et responsables d'entité (`organisations.chefs`, entités + sous-entités) choisissent un collaborateur (session). Les pages `*.index|feed|calendrier` des modules intranet/rh/projet dont la route a **une seule** permission `read:x` sont réduites via la portée `ScopeCollaborateur` (règles de `config/proprietes.php` + `FiltreCollaborateur::CONCERNE`). Ne donne aucun droit supplémentaire.
- Le super-admin voit toutes les publications privées. Supervision messagerie/mails (`supervision.*`) : super-admin seul, lecture seule, journalisée (`activity_log`, log `supervision`).

### Envois de fichiers
- Tout champ fichier déclare ce qu'il attend : validation `\App\Support\Fichiers::regles('image'|'document'|'piece'|'ged'|…, $maxKo)` et vue `accept="{{ \App\Support\Fichiers::accept('image') }}"` (profils dans `config/fichiers.php`).
- Filet global : le middleware `FichiersSurs` refuse partout code, scripts, SVG/HTML, exécutables, doubles extensions (`x.php.jpg`) et PHP caché dans un fichier ; `storage/app/public/.htaccess` interdit toute exécution.

### Sécurité des contenus et des projets
- Texte riche affiché avec `{!! !!}` : déclarer le champ avec le cast `\App\Casts\HtmlNettoye` (nettoyage à l'enregistrement) ; contenus existants : `php artisan securite:nettoyer-html --essai`.
- Contenus publiés (annonce, actualité, événement, courrier, document, média, archive, wiki, modèle, rapport) : `App\Support\Visibilite` cache les privés hors de portée dans les listes et renvoie 404 à l'ouverture.
- Module PMP (`/projet`) : `App\Http\Middleware\AccesProjet` (lecture, membres du projet, décisions au chef/sponsor/créateur ou `update:projet_intranet`, demandes de suppression au super-admin).

### Commissions de projet
- `ProjetCommission` (pivot `intranet_projet_commission_user`, rôle responsable / adjoint / membre), page `projet.commissions.*`. Phases, jalons et tâches portent `commission_id` (trait `HasCommission` : même projet, notification). Une tâche sans commission suit celle de son jalon, sinon de sa phase (`commissionEffective`) ; elle est « à faire » pour la commission si elle lui est confiée directement ou si personne ne l'a en charge (`confieeACommissionDe`).
- Les personnes d'une commission font partie du projet (`AccesProjet`, règle `commission` de `config/proprietes.php`). Gestion : niveau GESTION ; responsable et adjoint : mission et membres seulement.

### Commentaires
- `App\Support\Commentaires` (types, droits, notifications) + `CommentaireController` + `@include('_partials.commentaires', ['modele' => $x])`. Qui peut ouvrir un contenu non métier peut le commenter ; l'auteur du contenu peut fermer (`commentaires_actifs`). Nouveau type : trait `HasCommentaires`, ligne dans `TYPES`, include dans la fiche. Commenter ne verrouille pas une tâche (`HasProtection`). Publications de `/social` : type `publication` (`Post::accessibleA`).
- Émoticônes : `@include('_partials.emoticones')` dans un formulaire (`public/js/emoticones.js`, chargé partout ; insère au curseur du champ `contenu`, ou `['cible' => '#id']`, éditeur Quill accepté via `element.emQuill`).

### Mail → tâche
- Bouton « Convertir en tâche » d'un mail → `taches.create?mail_compte=&mail_uid=&mail_dossier=` (formulaire habituel prérempli), puis `taches.store` : `App\Services\Mail\MailVersTache` copie les pièces cochées et lie le mail (`mail_suivi_liens`). Propriétaire du compte seulement ; un échec de la boîte mail n'annule jamais la tâche.

### Éditeur de texte façon Word
- Champ rédigé : `@include('_partials.editeur', ['nom' => 'description', 'valeur' => $x->description ?? '', 'type' => 'standard'])` ; types `document` (page A4), `standard`, `compact`, `note`. Le partiel gère `old()`. Code : `public/js/editeur.js` (`window.Editeur`), `public/css/editeur.css`.
- Le champ reste un `<textarea>` : `element.value = html` met l'éditeur à jour (modales « Modifier ») ; pour lire tout de suite après une frappe, `Editeur.lire(element)`. Passer une description à un `onclick` avec `{{ Js::from($x->description ?? '') }}`, jamais `addslashes`.
- Côté serveur : cast `HtmlNettoye` sur le champ (et le modèle dans `NettoyerHtml`) ; longueur : `TexteRiche::longueur(min, max)`. Affichage : `{!! TexteRiche::html($v) !!}` (fiche, accepte les anciens textes simples) ou `{{ TexteRiche::texte($v, 120) }}` (liste, export).

### Pointage par QR code
- `PointPointage` (un lieu) : QR imprimé `/p/q/{token}` (PDF A4, A5, étiquettes) et QR d'écran `/p/e/{ecran_token}`, signé et renouvelé toutes les 30 s (`/p/s/…`). Gestion `rh.pointages.points.*`, présences `rh.pointages.suivi`. Pages publiques : `PointageLieuController` (scan gardé 10 min en session, puis `/p/ici`).
- `PointageMethodService::enregistrer()` est le seul point d'entrée (arrivée / départ, double scan ignoré 5 min). « À valider » (`requires_validation_n1`, statut 0) : loin du lieu, position absente, télétravail, départ sans arrivée. Seule la distance est conservée, jamais la position.
- Heures de pointage : toujours `Pointage::maintenant()` (fuseau `pointage.fuseau`, l'application est en UTC), jamais `now()`.
- Middleware `global:read:paie` (`DroitGlobal`) en plus de `permission:` pour les pages qui concernent tout le monde : `permission:` accepte aussi le droit « propre ».

### Salles de réunion, rédaction, implication
- Salles (MG) : `Salle`, `ReservationSalle` (en attente = créneau bloqué ; validée ; refusée ; annulée), `DisponibiliteSalles`, permissions `*:salle` (`SallesPermissionsSeeder`). Une réunion peut porter `salle_id` → demande synchronisée (report, annulation).
- Rapports : types `Rapport::TYPES` (cr, reunion, mission…), modèles `ModelesRapport`, actions à mener → tâches.
- Implication : `SuiviActivite` (pages/minutes par jour), `journal_connexions`, `Engagement` (score, classement, badges), barème `config/engagement.php`.
- Challenge « Les plus actifs » (remplace le score `Engagement` quand un challenge couvre le mois) : `App\Models\Challenge\*`, journal `challenge_points` (une action = une ligne, index unique sur la source), plafonds appliqués au calcul (`Services\Challenge\Classement`), prix et tirage (`Services\Challenge\Palmares`). Points automatiques : `ChallengeServiceProvider` (contributions, consultations, démarches, idées) + `SuiviActivite` (connexion active) + `SondageController::repondre`. Pages `challenge.*` (participation vérifiée dans les contrôleurs : `read:challenge`), pilotage `challenge.gestion.*` (`update`/`validate`/`export:challenge`). Défauts : `config/challenge.php`. Permissions : `ChallengePermissionsSeeder`. Agents inéligibles aux récompenses : table `classement_exclusions`, `App\Support\Ineligibles` (retirés des classements, palmarès, tirage, badges, effectif des services ; score personnel conservé), page `challenge.gestion.ineligibles` (`update:challenge`).
- Sondages et quiz (`intranet.sondages.*`, `Sondage` + publication) et boîte à idées (`intranet.idees.*`, `Idee`, décision `validate:idee`).

### Corbeille et unicité
- Les suppressions passent par SoftDeletes ; `App\Support\Corbeille` + `corbeille_journal` (qui a supprimé quoi). Écran **Administration → Corbeille**, super-admin uniquement : restaurer / supprimer définitivement.
- Les contraintes d'unicité des tables à corbeille sont des index partiels `WHERE deleted_at IS NULL`, et les règles `unique` / `exists` ignorent la corbeille (`App\Support\VerificateurPresence`). Un email ou un code d'un élément supprimé est donc réutilisable ; une restauration en conflit est refusée.
- Nouvelle table à corbeille : ajouter `softDeletes()` + le trait ; toute contrainte unique doit être créée en index partiel (`->where('deleted_at', null)` n'existe pas en Blueprint : `DB::statement('CREATE UNIQUE INDEX … WHERE deleted_at IS NULL')`). Pas d'`upsert()` sur ces tables.

### Liens optionnels
- Tâche peut être liée à un projet (`projet_id` nullable) ou autonome
- Tâche peut être liée à un objectif stratégique (`objectif_id` nullable)
- Projet peut être lié à un objectif stratégique (`objectif_id` nullable)
- Toujours utiliser `?->` pour ces relations dans les vues

## Patterns Blade utilisés

### Partials réutilisables
- `intranet._partials.media-display` — affichage médias avec lightbox
- `intranet._partials.media-section` — upload (multipart/form-data requis)
- `intranet._partials.lightbox` — zoom images plein écran
- `intranet._partials.publication-section` + `publication-scripts` — visibilité (public/privé/cibles)
- `projet._partials.projet-header` — tabs navigation PMP
- `projet._partials.modales-cloture` — workflow validation
- `projet._partials.modales-protection` — demandes modif/suppression

### Tableaux de bord cliquables
- Chaque chiffre mène à la liste correspondante, filtrée seulement si l'index lit vraiment le paramètre ; chaque ligne mène à sa fiche (`<a class="x">` qui garde le style de la carte, pas de `onclick`).
- Ne lier que vers ce que le lecteur peut ouvrir (`@can`) ; sur l'accueil, chiffres et listes passent par la portée « propre » et `Visibilite::restreindre` pour qu'un clic donne la même liste que le chiffre.
- Blade : une directive collée à une lettre (`@endif@if`, `mois@else`) n'est pas compilée → toujours une espace avant `@`.

### Imprimer / PDF / Excel des tableaux de bord
- `config/exports.php` (nom de route → titre) : la barre (`_partials/exporter`, `public/js/exporter.js`) s'ajoute seule depuis `layouts/app`. Tout se fait dans le navigateur, sur ce que la page montre (droits inchangés). PDF : html2canvas-pro + jsPDF (`public/js/vendor`) ; Excel : tables HTML, chiffres (`CHIFFRES`) et listes (`LISTES`) lus dans la page ; compléter ces deux tableaux pour un nouveau type de carte.

### Sidebar contextuel
Variable `$mod` détectée par `request()->routeIs(...)` dans `resources/views/layouts/partials/sidebar.blade.php`. Quand on ajoute des routes dans un nouveau sous-ensemble, mettre à jour la détection.

### Tom Select dans modales Bootstrap
- Toujours `dropdownParent: 'body'` pour éviter le clipping
- Initialiser sur l'événement `shown.bs.modal` (pas `DOMContentLoaded`) pour éviter problèmes de dimensions
- z-index `.ts-dropdown` doit être > z-index modale (≥ 10060)

## Comptes de démo

| Email | Password | Rôle |
|---|---|---|
| admin@optimize.local | password | super-admin |
| test@optimize.local | password | user |

## Commandes fréquentes

```bash
# Reset complet DB + données démo
php artisan migrate:fresh --seed
php artisan db:seed --class=ProjetDemoSeeder

# Vider les caches
php artisan view:clear && php artisan route:clear && php artisan config:clear

# Server dev
php artisan serve  # port 8000 par défaut
```

## Tests

⚠️ **Aucun test automatisé pour le moment** (P0 du backlog). Quand on en ajoute :
- Pest preferé à PHPUnit pour la lisibilité
- Tester d'abord le workflow critique : auth, création projet, validation clôture, cascade avancement

## Documentation source

- `conception/CAHIER_DES_CHARGES_GLOBAL_ERP_OPTIMIZE.md` — spec fonctionnelle complète
- `conception/cahier_conception_Gestion_Projet_PMP_13042026.docx` — détails PMP
- `conception/cahier_conception_Strategie_Gouvernance_13042026.docx` — gouvernance & objectifs

## Pièges connus à éviter

1. **Ne pas mocker** la DB dans les tests — toujours hit PostgreSQL réel (les check constraints comptent)
2. **`->after()` ignoré sur PostgreSQL** — l'ordre des colonnes ne change pas, c'est OK
3. **Enums** : déclarés en MySQL `enum(...)`, convertis en `varchar + check constraint` côté Postgres. Les valeurs sont strict (case + accents)
4. **Slugs auto** : générés dans `Tache::booted()` — toujours unique
5. **Soft deletes** : actifs sur Projet, Phase, Tâche — utiliser `withTrashed()` si besoin

## Roadmap actuelle (priorités)

1. 🔴 Annuaire (Collaborateurs/Services/Équipes) — en cours
2. 🔴 Objectifs & KPI — à démarrer
3. 🟡 Tests Pest — à mettre en place
4. 🟡 Compléter `TacheProjetController` (CRUD complet)
5. 🟢 Messagerie pro — différé
6. ✅ Scan carte de visite (Contacts › Nouveau : IA d'OKULA si connectée, sinon OCR Tesseract dans le navigateur — `public/js/carte-visite.js`)
