# Mise en production — droits « sur ses propres données » + faille d'écriture (15/10/2026)

Serveur : **net.anpiconnect.ga** — LWS `web43`, compte cPanel `anpiconnect`, application dans `~/public_html`.
Archive : `deploy/dist/optimize-20261015-droits.zip`. Elle ne contient aucune migration ni dépendance nouvelle.

## Ce qui change
| | |
|---|---|
| **Faille corrigée** | 124 routes de création / modification / suppression n'exigeaient qu'un droit de **lecture** : le rôle `user` (agents) pouvait modifier ou supprimer des employés, paies, absences… Le contrôle exige désormais l'action réelle (`create:`, `update:`, `delete:`, `validate:`…). |
| **Droits « propres »** | 176 nouveaux droits `read / update / publish / delete : <entité> : propre` sur 44 entités (affiliés, absences, paie, projets, tâches, courriers…). Avec un droit « propre » seul, l'utilisateur ne voit et ne modifie que **ses** enregistrements (sa fiche employé, ses créations). Visibles dans Administration → Rôles, rubrique « Sur ses propres données » de chaque entité. |
| **Attribution** | super-admin et admin reçoivent les nouveaux droits ; **aucun autre rôle**, à cocher selon les besoins. |
| **Correctifs** | Affiliés : les pages fiche / modification / suppression recevaient un enregistrement vide (paramètre de route). Finance : la page « Nouvelle opération » plantait (colonne fournisseur, date). |

⚠️ **Effet pour les agents (rôle `user`)** : ils gardent la consultation, mais n'ont plus accès aux formulaires de création ni aux modifications dans les modules qui n'exigeaient que la lecture. Si certains agents doivent créer ou modifier (ex. leurs absences), il faut leur donner le droit correspondant dans Administration → Rôles (`update:absence:propre`, ou `create:absence`).

## Déploiement (terminal cPanel)
```bash
cd ~/public_html
sha256sum optimize-20261015-droits.zip
test -f optimize-20261015-droits.zip || { echo "ZIP ABSENT — arrêt"; exit 1; }
mkdir -p ~/backups && STAMP=$(date +%Y%m%d-%H%M%S)
env_val() { grep "^$1=" .env | cut -d= -f2- | tr -d '"'; }
PGPASSWORD="$(env_val DB_PASSWORD)" pg_dump -h "$(env_val DB_HOST)" -p "$(env_val DB_PORT)" \
  -U "$(env_val DB_USERNAME)" -d "$(env_val DB_DATABASE)" -F c -f ~/backups/optimize-db-$STAMP.dump
tar czf ~/backups/optimize-site-$STAMP.tar.gz --exclude=./.git --exclude=./storage/logs --exclude=./storage/framework --exclude=./vendor .

unzip -o optimize-20261015-droits.zip -d ~/public_html
php artisan db:seed --class=PermissionsPropresSeeder --force     # « 176 droits « propres » en place. »
php artisan permission:cache-reset
php artisan optimize:clear && php artisan config:cache && php artisan route:cache && php artisan view:cache && php artisan event:cache
rm -f optimize-20261015-droits.zip
tail -20 storage/logs/laravel.log
```
⚠️ Ne pas relancer `RolePermissionSeeder` en production : il réinitialise les droits de tous les rôles.

## Recette
- [ ] Compte **admin** : créer / modifier / supprimer un affilié → OK
- [ ] Compte **agent** (rôle user) : la liste des affiliés s'affiche ; « Nouveau » → *accès refusé* (403)
- [ ] Administration → Rôles → un rôle : la rubrique **Sur ses propres données** apparaît sous chaque entité concernée
- [ ] Administration → Permissions : badges verts (propres) à côté des badges bleus (globaux)

## Retour arrière
```bash
cd ~/public_html
tar xzf ~/backups/optimize-site-<STAMP>.tar.gz -C ~/public_html
php artisan optimize:clear && php artisan config:cache && php artisan route:cache && php artisan view:cache
```
Les permissions « propres » restent en base. Elles sont sans effet avec l'ancien code.
