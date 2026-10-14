# Changement d'adresse : anpiconnect.ga → net.anpiconnect.ga (14/10/2026)

Serveur : LWS `web43.lws-hosting.com`, compte cPanel `anpiconnect`, application à la racine de `~/public_html`.
⚠️ Ne pas confondre avec `web39` (autre application).

**Objectif**
- L'application répond sur **https://net.anpiconnect.ga**, qui devient l'adresse officielle (`APP_URL`).
- **https://anpiconnect.ga** (et `www.`) affiche une page **« Accès fermé »** avec un bouton vers la nouvelle adresse.
  - On n'y entre qu'avec le **code d'accès**.
  - Une fois connecté, seuls les rôles **super-admin** et **admin** y restent.
  - Un agent connecté est renvoyé vers net.anpiconnect.ga.
  - L'API (`/api/*`) y répond 403.

Archive : `deploy/dist/optimize-20261014-adresse.zip`. Elle contient le verrou et le correctif « Utilisateurs : contact vide ». Il n'y a ni migration ni dépendance nouvelle.

Le verrou est **inactif tant que `VERROU_HOTES` n'est pas défini** dans `.env`. Le code peut donc être déployé avant la bascule, sans effet visible.

---

## 1. Créer le sous-domaine (cPanel, ~10 min + propagation DNS)

1. cPanel → **Domaines** → **Créer un nouveau domaine**
   - Domaine : `net.anpiconnect.ga`
   - ✅ Cocher **« Partager la racine du document (/home/anpiconnect/public_html) avec anpiconnect.ga »**
   - **Envoyer**
2. **DNS** : si la zone `anpiconnect.ga` est gérée chez LWS, l'enregistrement est créé automatiquement. Sinon, ajoutez chez le gestionnaire du domaine un enregistrement `A` `net` pointant vers la même IP que `anpiconnect.ga`.
3. cPanel → **SSL/TLS Status** → cocher `net.anpiconnect.ga` → **Run AutoSSL**. Attendez que le cadenas soit vert.

Vérification dans le terminal cPanel :
```bash
dig +short anpiconnect.ga; dig +short net.anpiconnect.ga        # même IP attendue
curl -sI https://net.anpiconnect.ga/login | head -1              # HTTP/1.1 200 (ou HTTP/2 200)
```
Ne passez à l'étape 3 que lorsque ces deux contrôles sont bons.

## 2. Déployer le code (sans effet tant que l'étape 3 n'est pas faite)

Chargez `optimize-20261014-adresse.zip` dans `public_html` avec le Gestionnaire de fichiers.
```bash
cd ~/public_html
sha256sum optimize-20261014-adresse.zip          # comparer avec optimize-20261014-adresse.zip.sha256
test -f optimize-20261014-adresse.zip || { echo "ZIP ABSENT — arrêt"; exit 1; }
mkdir -p ~/backups && STAMP=$(date +%Y%m%d-%H%M%S)
tar czf ~/backups/optimize-site-$STAMP.tar.gz --exclude=./.git --exclude=./storage/logs --exclude=./storage/framework --exclude=./vendor .
unzip -o optimize-20261014-adresse.zip -d ~/public_html
php artisan optimize:clear && php artisan config:cache && php artisan route:cache && php artisan view:cache && php artisan event:cache
rm -f optimize-20261014-adresse.zip
curl -sI https://anpiconnect.ga/login | head -1  # toujours 200 : le verrou n'est pas encore actif
```

## 3. Bascule (`.env`)

```bash
cd ~/public_html
cp .env ~/backups/env-$(date +%Y%m%d-%H%M%S)
grep -E '^(APP_URL|SESSION_DOMAIN|SESSION_SECURE_COOKIE)=' .env
```
`SESSION_DOMAIN` doit être **absent ou vide**. Avec une valeur comme `.anpiconnect.ga`, les sessions des deux adresses se mélangeraient : commentez la ligne avec un `#`.

Choisir le code d'accès (il n'est pas affiché ; seule son empreinte est écrite dans `.env`) :
```bash
cd ~/public_html
read -s -p "Code d'accès pour anpiconnect.ga : " CODE; echo
HASH=$(CODE="$CODE" php -r 'echo password_hash(getenv("CODE"), PASSWORD_BCRYPT);'); unset CODE
sed -i '/^VERROU_HOTES=/d; /^VERROU_CODE=/d' .env
sed -i 's#^APP_URL=.*#APP_URL=https://net.anpiconnect.ga#' .env
printf "\nVERROU_HOTES=anpiconnect.ga,www.anpiconnect.ga\nVERROU_CODE='%s'\n" "$HASH" >> .env
grep -E '^(APP_URL|VERROU_HOTES)=' .env; grep -c '^VERROU_CODE=' .env
php artisan config:cache
```
Conservez ce code dans un endroit sûr : il n'est pas récupérable. Pour le changer, relancez ce bloc ; les accès déjà ouverts sont alors annulés.

## 4. Contrôles
```bash
curl -s -o /dev/null -w "%{http_code}\n" https://net.anpiconnect.ga/login   # 200
curl -s -o /dev/null -w "%{http_code}\n" https://anpiconnect.ga/login       # 403 (page « Accès fermé »)
curl -s https://anpiconnect.ga/api/v1/finance/transactions                                     # {"message":"Adresse fermée. ..."}
tail -20 storage/logs/laravel.log
```
Recette en navigation privée :
- [ ] `https://anpiconnect.ga` affiche « Accès fermé » et le bouton **Aller sur net.anpiconnect.ga**
- [ ] Un mauvais code affiche « Code d'accès incorrect » (5 essais par minute au maximum)
- [ ] Avec le bon code, la page de connexion s'ouvre. Un compte **admin** entre ; un compte **agent** voit « Cette adresse est réservée à l'administration »
- [ ] `https://net.anpiconnect.ga` : connexion normale pour tous. Les liens des mails et notifications pointent vers `net.anpiconnect.ga`

## Retour arrière
```bash
cd ~/public_html
cp ~/backups/env-XXXXXXXX-XXXXXX .env      # .env d'avant la bascule (étape 3)
php artisan config:cache
```
Le verrou redevient inactif et `APP_URL` revient à `https://anpiconnect.ga`. Le sous-domaine peut rester en place.

## À savoir
- Les utilisateurs devront se reconnecter une fois sur la nouvelle adresse (les sessions sont propres à chaque adresse).
- Les comptes mail (IMAP/SMTP) et leurs mots de passe ne sont pas concernés (`APP_KEY` inchangée).
- Mettre à jour les favoris, raccourcis et documents qui citent l'ancienne adresse.

---

## Mise à jour : page réduite à « Accès refusé. »
`https://anpiconnect.ga` n'affiche plus que **« Accès refusé. »**, sans lien ni formulaire (l'API répond de même en 403).
Le champ du code d'accès se trouve uniquement à l'adresse discrète **`https://anpiconnect.ga/acces-verrouille`**. Une fois le code saisi, la suite ne change pas : seuls les comptes admin et super-admin entrent.
