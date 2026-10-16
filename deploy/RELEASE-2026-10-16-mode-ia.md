# Mise en production — Mode IA OptimiZe — 16/10/2026

Serveur : **net.anpiconnect.ga** — LWS `web43`, compte cPanel `anpiconnect`, application dans `~/public_html`.
Archive : `deploy/dist/optimize-20261016-mode-ia.zip` (commit `b87fb0c`, différentiel depuis `66d687b`, dernier déploiement confirmé). Elle remplace `optimize-20261016-mode-ia.zip`, qui n'a pas été déployé.
SHA-256 : `7b13cc7cdabffda5faee3ec463f40fac179ef62ab51b1fabc2b3d236ab807ed6`

## Contenu
| | |
|---|---|
| **Mode IA** (carte « Mode IA » dans la fenêtre de choix des espaces, lien en tête du menu Intranet, bouton baguette magique dans la barre du haut) | Espace dédié avec sa propre barre latérale, repliable comme les autres (nouvelle conversation, historique des conversations, apprentissage pour les administrateurs). Un **orbe animé** (à la manière de Siri) symbolise l'IA : il respire au repos, réagit à la voix pendant l'écoute, tourbillonne pendant la réflexion et pulse quand il parle ; le toucher lance la dictée. L'assistant se présente sous le nom d'**OptimiZe**. Conversation comme dans les assistants IA courants : question **écrite ou dictée** (micro, transcription Whisper sur le poste, rien n'est envoyé), réponse avec la liste cliquable des éléments trouvés, historique des conversations, suggestions, lecture à voix haute facultative, avis 👍 / 👎 |
| **Données consultables** | Tâches, projets, agenda, absences, courriers, opportunités, factures, contacts CRM, annuaire, mails à traiter, notes, recherche globale. **Uniquement ce que l'utilisateur a le droit de voir** (mêmes droits que les écrans, y compris « sur ses propres données ») |
| **Moteur hybride** | Moteur local (immédiat, sans service externe). Si une question n'est pas comprise et qu'une clé Claude est configurée, bouton **Demander à Claude** : Claude choisit les recherches, le serveur les exécute avec les droits de l'utilisateur, et seuls les résultats autorisés sont transmis (sans liens). Limite : 30 questions par heure et par utilisateur |
| **Apprentissage collaboratif** (Mode IA → Apprentissage, ou Administration → Apprentissage IA) | Une question résolue 3 fois de la même façon par Claude, sans avis négatif, est apprise : le moteur local y répond ensuite pour tout le monde. 2 avis négatifs la retirent. Les administrateurs voient les statistiques (part du moteur local, de Claude, des questions non comprises), valident, corrigent ou rejettent les expressions, et **associent à une recherche les questions fréquentes non comprises** |

1 nouvelle migration :
```
2026_10_17_100000_create_assistant   (assistant_conversations, assistant_messages, assistant_expressions)
```

## Déploiement (terminal cPanel)
```bash
cd ~/public_html
sha256sum optimize-20261016-mode-ia.zip     # doit afficher 7b13cc7c…807ed6
test -f optimize-20261016-mode-ia.zip || { echo "ZIP ABSENT — arrêt"; exit 1; }
mkdir -p ~/backups && STAMP=$(date +%Y%m%d-%H%M%S)
env_val() { grep "^$1=" .env | cut -d= -f2- | tr -d '"'; }
PGPASSWORD="$(env_val DB_PASSWORD)" pg_dump -h "$(env_val DB_HOST)" -p "$(env_val DB_PORT)" \
  -U "$(env_val DB_USERNAME)" -d "$(env_val DB_DATABASE)" -F c -f ~/backups/optimize-db-$STAMP.dump
tar czf ~/backups/optimize-site-$STAMP.tar.gz --exclude=./.git --exclude=./storage/logs --exclude=./storage/framework --exclude=./vendor .

php artisan down --retry=60
unzip -o optimize-20261016-mode-ia.zip -d ~/public_html
php artisan migrate --force
php artisan optimize:clear && php artisan config:cache && php artisan route:cache && php artisan view:cache && php artisan event:cache
php artisan up
rm -f optimize-20261016-mode-ia.zip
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
- [ ] Fenêtre de choix des espaces → **Mode IA** : l'orbe s'anime, « Bonjour …, je suis OptimiZe. » ; le chevron de la barre du haut (ou « Réduire le menu ») replie la barre latérale
- [ ] Écrire « Quelles sont mes tâches à faire ? » → réponse « Moteur local » avec la liste cliquable
- [ ] Toucher l'orbe (ou le micro), dire « Affiche les tâches que j'ai à faire », recliquer → la question transcrite s'affiche et reçoit sa réponse (première fois : téléchargement de Whisper, environ 77 Mo)
- [ ] « Qui est absent aujourd'hui ? », « Mes réunions de la semaine », « Factures impayées » → réponses cohérentes avec les écrans
- [ ] Avec un compte agent : les factures ou absences des autres ne sont pas listées s'il n'en a pas le droit (« Accès non autorisé »)
- [ ] Question incompréhensible → suggestions (et « Demander à Claude » si la clé est configurée)
- [ ] Mode IA → **Apprentissage** : la question incomprise apparaît dans « Questions fréquentes non comprises » → **Associer** à « Tâches » → reposer la question : réponse du moteur local
- [ ] Mobile : l'orbe et le champ restent visibles ; ☰ ouvre la barre latérale avec l'historique

## Retour arrière
```bash
cd ~/public_html
php artisan down
php artisan migrate:rollback --step=1 --force     # retire les tables de l'assistant
tar xzf ~/backups/optimize-site-<STAMP>.tar.gz -C ~/public_html     # remplacer <STAMP> par la date de la sauvegarde
php artisan optimize:clear && php artisan config:cache && php artisan route:cache && php artisan view:cache
php artisan up
```
