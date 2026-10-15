# Mise en production cumulative — 15/10/2026

Serveur : **net.anpiconnect.ga** — LWS `web43`, compte cPanel `anpiconnect`, application dans `~/public_html`.
Archive : `deploy/dist/optimize-20261015-cumul.zip`. Elle reprend tout ce qui a été fait depuis le commit `c9cba0f` (page « Accès refusé »), dernier déploiement confirmé, et remplace les zips intermédiaires.

## Contenu
| | |
|---|---|
| **Verrou** | Formulaire du code d'accès sur `https://anpiconnect.ga/code` |
| **Droits** | Droits « sur ses propres données » ; la lecture ne suffit plus pour créer, modifier ou supprimer (voir `RELEASE-2026-10-15-droits-propres.md`) |
| **Menu mobile** | Le menu latéral et la messagerie instantanée réagissent de nouveau (erreur JavaScript corrigée) |
| **Mail pro — destinataires** | Suggestions depuis l'annuaire des collaborateurs et le CRM ; bouton **Répertoire** ; enregistrement facultatif des adresses inconnues comme contacts CRM |
| **Newsletters** (Intranet → Communication → Newsletters) | **Rédaction libre** dans un éditeur visuel complet (titres, polices, tailles, couleurs, alignement, listes, liens, images insérées et redimensionnables, plein écran) et blocs (titre, texte, image, bouton, séparateur, **contenus de l'intranet** : actualités, annonces, événements, wiki, documents), aperçu en direct ordinateur / mobile, envoi de test, envoi via un compte Mail pro en copie cachée par lots de 50, publication sans envoi, archive en ligne pour tous, duplication. Droits `create / update / delete / publish : newsletter` (et « propres ») donnés à super-admin et admin |
| **Corbeille** (Administration → Corbeille, super-admin uniquement) | Tout ce que les utilisateurs suppriment y arrive, avec l'auteur et la date ; restauration ou suppression définitive (unitaire, sélection, ou toute une catégorie). Les emails, codes, matricules… d'éléments en corbeille redeviennent disponibles : **un utilisateur supprimé peut être recréé**. Suppression douce étendue (éléments de projet, KPI, jalons, listes de diffusion, plannings, soldes de congés, avancements, exercices, comptes, lignes, entités…) |
| **Groupes CRM** | Dans les mails, les newsletters et les listes de diffusion : **tous les contacts CRM**, par **catégorie** (clients, partenaires, fournisseurs, sponsors, prospects), par **organisation** (avec son adresse) ou par **secteur d'activité** ; droit `read:contact` requis. Dans une liste, un groupe ajouté devient ses contacts, un par un |
| **Mail pro — envoi groupé** | **Listes de diffusion** (privées, partagées avec des personnes, entités ou équipes, publiques) ; envoi à une **entité** de l'annuaire (sous-entités comprises) ou à une **équipe** ; dédoublonnage ; 300 destinataires au maximum |

3 nouvelles migrations :
```
2026_10_15_100000_create_mail_listes   (mail_listes, mail_liste_membres, mail_liste_acces)
2026_10_15_110000_create_newsletters   (intranet_newsletters)
2026_10_16_100000_corbeille            (colonnes deleted_at, corbeille_journal, contraintes uniques limitées aux éléments actifs)
```
La migration `corbeille` remplace les contraintes uniques des tables à corbeille par des index partiels (`WHERE deleted_at IS NULL`). Elle n'échoue pas sur des doublons existants, puisqu'elle rend la règle plus souple. Son retour arrière garde ces index.

## Déploiement (terminal cPanel)
```bash
cd ~/public_html
sha256sum optimize-20261015-cumul.zip
test -f optimize-20261015-cumul.zip || { echo "ZIP ABSENT — arrêt"; exit 1; }
mkdir -p ~/backups && STAMP=$(date +%Y%m%d-%H%M%S)
env_val() { grep "^$1=" .env | cut -d= -f2- | tr -d '"'; }
PGPASSWORD="$(env_val DB_PASSWORD)" pg_dump -h "$(env_val DB_HOST)" -p "$(env_val DB_PORT)" \
  -U "$(env_val DB_USERNAME)" -d "$(env_val DB_DATABASE)" -F c -f ~/backups/optimize-db-$STAMP.dump
tar czf ~/backups/optimize-site-$STAMP.tar.gz --exclude=./.git --exclude=./storage/logs --exclude=./storage/framework --exclude=./vendor .

php artisan down --retry=60
unzip -o optimize-20261015-cumul.zip -d ~/public_html
php artisan migrate --force
php artisan db:seed --class=NewsletterPermissionsSeeder --force   # droits newsletter + tous les droits « propres »
php artisan permission:cache-reset
php artisan optimize:clear && php artisan config:cache && php artisan route:cache && php artisan view:cache && php artisan event:cache
php artisan up
rm -f optimize-20261015-cumul.zip
tail -20 storage/logs/laravel.log
```
⚠️ Ne pas relancer `RolePermissionSeeder` en production.

## Recette
- [ ] Mobile : le bouton du menu et le bouton de messagerie s'ouvrent
- [ ] Mail pro → **Listes de diffusion** : créer une liste (un collaborateur, un contact CRM, une adresse libre), **Écrire** → la liste apparaît dans « À »
- [ ] Nouveau message → **Répertoire** → onglets Collaborateurs / Contacts CRM / Groupes
- [ ] Adresse inconnue dans « À » → encadré « Adresses absentes de vos répertoires »
- [ ] Annuaire → Services : rattacher des collaborateurs pour pouvoir écrire à une entité
- [ ] Intranet → Communication → **Newsletters** → Nouvelle newsletter : « Contenu de l'intranet » → « Les 3 plus récents », un bloc Texte, Enregistrer → l'aperçu se met à jour
- [ ] Envoyer → « M'envoyer un test » : le mail arrive avec ses images
- [ ] Supprimer un utilisateur, puis le recréer avec le même email → accepté ; **Administration → Corbeille** (super-admin) : l'ancien compte y figure, « supprimé par » renseigné ; « Restaurer » est refusé tant que l'email est repris
- [ ] Un agent (rôle user) voit l'archive des newsletters publiées mais pas le bouton « Nouvelle newsletter"

## Retour arrière
```bash
cd ~/public_html
php artisan down
php artisan migrate:rollback --step=3 --force     # retire corbeille_journal, les newsletters et les listes de diffusion
tar xzf ~/backups/optimize-site-<STAMP>.tar.gz -C ~/public_html
php artisan optimize:clear && php artisan config:cache && php artisan route:cache && php artisan view:cache
php artisan up
```
