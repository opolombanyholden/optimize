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
| **Mail pro — envoi groupé** | **Listes de diffusion** (privées, partagées avec des personnes, entités ou équipes, publiques) ; envoi à une **entité** de l'annuaire (sous-entités comprises) ou à une **équipe** ; dédoublonnage ; 300 destinataires au maximum |

1 nouvelle migration : `2026_10_15_100000_create_mail_listes` (tables `mail_listes`, `mail_liste_membres`, `mail_liste_acces`). Additive et réversible.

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
php artisan db:seed --class=PermissionsPropresSeeder --force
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

## Retour arrière
```bash
cd ~/public_html
php artisan down
php artisan migrate:rollback --step=1 --force     # retire les tables des listes de diffusion
tar xzf ~/backups/optimize-site-<STAMP>.tar.gz -C ~/public_html
php artisan optimize:clear && php artisan config:cache && php artisan route:cache && php artisan view:cache
php artisan up
```
