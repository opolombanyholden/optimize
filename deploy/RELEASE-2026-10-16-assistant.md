# Mise en production — Assistant IA OptimiZe — 16/10/2026

Serveur : **net.anpiconnect.ga** — LWS `web43`, compte cPanel `anpiconnect`, application dans `~/public_html`.
Archive : `deploy/dist/optimize-20261016-assistant.zip` (commit `e61bf20`, différentiel depuis `66d687b`, dernier déploiement confirmé).
SHA-256 : `5c0470d1390802fb1e88fddf85a66e3de46011998bfea2387e7e154295d5f861`

## Contenu
| | |
|---|---|
| **Assistant IA** (menu Intranet, en tête ; bouton baguette magique dans la barre du haut) | Conversation comme dans les assistants IA courants : question **écrite ou dictée** (micro, transcription Whisper sur le poste, rien n'est envoyé), réponse avec la liste cliquable des éléments trouvés, historique des conversations, suggestions, lecture à voix haute facultative, avis 👍 / 👎 |
| **Données consultables** | Tâches, projets, agenda, absences, courriers, opportunités, factures, contacts CRM, annuaire, mails à traiter, notes, recherche globale. **Uniquement ce que l'utilisateur a le droit de voir** (mêmes droits que les écrans, y compris « sur ses propres données ») |
| **Moteur hybride** | Moteur local (immédiat, sans service externe). Si une question n'est pas comprise et qu'une clé Claude est configurée, bouton **Demander à Claude** : Claude choisit les recherches, le serveur les exécute avec les droits de l'utilisateur, et seuls les résultats autorisés sont transmis (sans liens). Limite : 30 questions par heure et par utilisateur |
| **Apprentissage collaboratif** (Administration → Assistant IA) | Une question résolue 3 fois de la même façon par Claude, sans avis négatif, est apprise : le moteur local y répond ensuite pour tout le monde. 2 avis négatifs la retirent. Les administrateurs voient les statistiques (part du moteur local, de Claude, des questions non comprises), valident, corrigent ou rejettent les expressions, et **associent à une recherche les questions fréquentes non comprises** |

1 nouvelle migration :
```
2026_10_17_100000_create_assistant   (assistant_conversations, assistant_messages, assistant_expressions)
```

## Déploiement (terminal cPanel)
```bash
cd ~/public_html
sha256sum optimize-20261016-assistant.zip     # doit afficher 5c0470d1…5f861
test -f optimize-20261016-assistant.zip || { echo "ZIP ABSENT — arrêt"; exit 1; }
mkdir -p ~/backups && STAMP=$(date +%Y%m%d-%H%M%S)
env_val() { grep "^$1=" .env | cut -d= -f2- | tr -d '"'; }
PGPASSWORD="$(env_val DB_PASSWORD)" pg_dump -h "$(env_val DB_HOST)" -p "$(env_val DB_PORT)" \
  -U "$(env_val DB_USERNAME)" -d "$(env_val DB_DATABASE)" -F c -f ~/backups/optimize-db-$STAMP.dump
tar czf ~/backups/optimize-site-$STAMP.tar.gz --exclude=./.git --exclude=./storage/logs --exclude=./storage/framework --exclude=./vendor .

php artisan down --retry=60
unzip -o optimize-20261016-assistant.zip -d ~/public_html
php artisan migrate --force
php artisan optimize:clear && php artisan config:cache && php artisan route:cache && php artisan view:cache && php artisan event:cache
php artisan up
rm -f optimize-20261016-assistant.zip
tail -20 storage/logs/laravel.log
```
⚠️ Ne pas relancer `RolePermissionSeeder` en production.

### Activer le recours à Claude (facultatif)
Sans clé, l'assistant fonctionne avec le seul moteur local (le bouton « Demander à Claude » n'apparaît pas). Pour l'activer, ajouter au `.env` de production une clé API Anthropic (console.anthropic.com), puis recharger la configuration :
```bash
cd ~/public_html
nano .env        # ajouter : ANTHROPIC_API_KEY=sk-ant-…   (facultatif : ASSISTANT_CLAUDE_MAX_HEURE=30)
php artisan config:cache
```
Le serveur doit pouvoir joindre `https://api.anthropic.com` (HTTPS sortant).

## Recette
- [ ] Intranet → **Assistant IA** : écrire « Quelles sont mes tâches à faire ? » → réponse « Moteur local » avec la liste cliquable
- [ ] Cliquer sur le micro, dire « Affiche les tâches que j'ai à faire », recliquer → la question transcrite s'affiche et reçoit sa réponse (première fois : téléchargement de Whisper, environ 77 Mo)
- [ ] « Qui est absent aujourd'hui ? », « Mes réunions de la semaine », « Factures impayées » → réponses cohérentes avec les écrans
- [ ] Avec un compte agent : les factures ou absences des autres ne sont pas listées s'il n'en a pas le droit (« Accès non autorisé »)
- [ ] Question incompréhensible → suggestions (et « Demander à Claude » si la clé est configurée)
- [ ] Administration → **Assistant IA** : la question incomprise apparaît dans « Questions fréquentes non comprises » → **Associer** à « Tâches » → reposer la question : réponse du moteur local
- [ ] Mobile : le bouton ☰ de l'assistant ouvre l'historique, le champ et le micro restent accessibles

## Retour arrière
```bash
cd ~/public_html
php artisan down
php artisan migrate:rollback --step=1 --force     # retire les tables de l'assistant
tar xzf ~/backups/optimize-site-<STAMP>.tar.gz -C ~/public_html     # remplacer <STAMP> par la date de la sauvegarde
php artisan optimize:clear && php artisan config:cache && php artisan route:cache && php artisan view:cache
php artisan up
```
