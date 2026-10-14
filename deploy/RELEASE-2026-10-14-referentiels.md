# Mise en production — version « Référentiels & utilisateurs ANPI » (14/10/2026)

Serveur : **anpiconnect.ga** — LWS `web43.lws-hosting.com`, compte cPanel `anpiconnect`, application à la racine de `~/public_html`.
⚠️ Ne pas confondre avec `web39` (même nom de compte, autre application : `portail.anpiconnect.net`).

**Mode de déploiement : zip uploadé via cPanel + commandes dans le terminal cPanel.**

Version en production avant cette mise à jour : `3232504` (version « Messagerie »).

Archive : `deploy/dist/optimize-20261014-referentiels.zip` (non versionnée), qui contient :
- le **code modifié** depuis `3232504` ;
- les **2 nouvelles migrations** ;
- **tous les seeders** (`database/seeders/`) ;
- les **données exportées de la base de référence** (`database/seeders/donnees/*.json`) : référentiels, organigramme et comptes utilisateurs.

Aucune nouvelle dépendance Composer.

> 🔒 `database/seeders/donnees/users.json` contient des données personnelles et les empreintes des mots de passe.
> Le dossier n'est pas dans Git. Il est **supprimé du serveur** à la fin de la procédure. Ne pas transmettre le zip par mail ni le laisser sur un espace partagé.

---

## Ce qui change

| Domaine | Changements |
|---|---|
| **Référentiels** | 9 nouveaux référentiels gérables (Administration → Référentiels) : types d'organisation, types d'événement, catégories de modèles et du wiki, étapes du pipeline CRM, secteurs d'activité, pays, modes de règlement, entités. Activation / désactivation, ordre, import / export ; suppression bloquée si la valeur est utilisée |
| **Formulaires** | Les listes ne proposent plus que les valeurs actives (la valeur déjà choisie d'une fiche reste affichée) |
| **Utilisateurs** | Champ **Poste** = liste déroulante du référentiel RH « Postes » (avec recherche) ; nouveau champ **email secondaire** (facultatif) ; import / export mis à jour |
| **Postes** | 107 postes de l'ANPI-Gabon (état des effectifs au 20/02/2026, intitulés harmonisés) |
| **Données** | Organigramme (10 types, 40 organisations) et 157 comptes utilisateurs |

### 2 nouvelles migrations (additives, réversibles)
```
2026_10_14_140000_normaliser_referentiels_sans_ecran   (colonnes code / ordre / statut sur 9 tables)
2026_10_14_150000_add_email_secondaire_to_users
```

### Seeders à lancer
| Seeder | Effet |
|---|---|
| `PostesAnpiSeeder` | Crée ou met à jour les 107 postes (par code) |
| `DonneesAnpiSeeder` | **Ajoute uniquement ce qui manque** : une ligne déjà présente (même code, libellé ou email) n'est **ni modifiée ni supprimée**. Il peut être relancé sans risque. Les comptes créés gardent le mot de passe d'origine et devront le changer à la première connexion |

⚠️ Ne **pas** lancer `php artisan db:seed` sans `--class` : cela exécuterait aussi les seeders de démonstration.

---

## Déploiement pas à pas

Toutes les commandes se lancent dans le **terminal cPanel** de `web43`.

### 0. Diagnostic (lecture seule)
```bash
cd ~/public_html && hostname && grep -E '^(APP_URL|DB_CONNECTION|DB_DATABASE)=' .env
php artisan migrate:status | tail -3          # dernière migration : 2026_10_14_130000_create_mail_suivis = Ran
php artisan tinker --execute 'echo "users=".App\Models\User::count()." organisations=".App\Models\Organisation::count()." postes=".DB::table("postes")->count().PHP_EOL;'
```
Le nom d'hôte doit contenir `web43` et `APP_URL` doit valoir `https://anpiconnect.ga`. Notez les compteurs : ils serviront au contrôle final.

### 1. Sauvegarde (obligatoire)
```bash
cd ~/public_html
mkdir -p ~/backups && STAMP=$(date +%Y%m%d-%H%M%S) && echo "Horodatage : $STAMP"
env_val() { grep "^$1=" .env | cut -d= -f2- | tr -d '"'; }
PGPASSWORD="$(env_val DB_PASSWORD)" pg_dump -h "$(env_val DB_HOST)" -p "$(env_val DB_PORT)" \
  -U "$(env_val DB_USERNAME)" -d "$(env_val DB_DATABASE)" -F c -f ~/backups/optimize-db-$STAMP.dump
tar czf ~/backups/optimize-site-$STAMP.tar.gz --exclude=./.git --exclude=./storage/logs --exclude=./storage/framework .
ls -lh ~/backups/ | tail -4
```

### 2. Upload du zip
cPanel → **Gestionnaire de fichiers** → `public_html` → **Charger** `optimize-20261014-referentiels.zip` (ne pas l'extraire depuis le gestionnaire).
```bash
cd ~/public_html && ls -l optimize-20261014-referentiels.zip && sha256sum optimize-20261014-referentiels.zip
```
L'empreinte doit être identique à celle du fichier `optimize-20261014-referentiels.zip.sha256`.

### 3. Mise à jour
```bash
cd ~/public_html
test -f optimize-20261014-referentiels.zip || { echo "ZIP ABSENT — arrêt"; exit 1; }
php artisan down --retry=60

unzip -o optimize-20261014-referentiels.zip -d ~/public_html

php artisan optimize:clear
php artisan migrate:status | grep -i pending     # 2 migrations 2026_10_14_1[45]0000 attendues
php artisan migrate --force

php artisan db:seed --class=PostesAnpiSeeder --force
php artisan db:seed --class=DonneesAnpiSeeder --force   # affiche « ajouté(s) / déjà présent(s) » par table

php artisan config:cache
php artisan route:cache
php artisan view:cache
php artisan event:cache
chmod -R 775 storage bootstrap/cache

php artisan up

# Nettoyage des données personnelles
rm -rf ~/public_html/database/seeders/donnees
rm -f ~/public_html/optimize-20261014-referentiels.zip
```

### 4. Contrôles techniques
```bash
cd ~/public_html
php artisan migrate:status | tail -3             # les 2 migrations 2026_10_14_1[45]0000 : Ran
php artisan tinker --execute 'echo "users=".App\Models\User::count()." organisations=".App\Models\Organisation::count()." postes=".DB::table("postes")->count().PHP_EOL;'
curl -sI https://anpiconnect.ga/login | head -1  # HTTP 200
tail -30 storage/logs/laravel.log                # aucune nouvelle erreur
ls database/seeders/donnees 2>/dev/null || echo "données personnelles supprimées : OK"
```

### 5. Recette fonctionnelle (navigation privée)
- [ ] **Administration → Référentiels** : les groupes Système, Intranet, CRM et Finance apparaissent ; *Types d'organisation* liste les 10 types
- [ ] **Administration → Organisations** : l'organigramme (40 entités) s'affiche ; *Nouvelle organisation* propose les types
- [ ] **Administration → Utilisateurs** : *Nouvel utilisateur* → le champ **Poste** est une liste avec recherche, le champ **Email secondaire** est présent
- [ ] **RH → Référentiels → Postes** : 107 postes ou plus
- [ ] Connexion avec un compte importé (mot de passe communiqué aux agents) → changement de mot de passe demandé

---

## Retour arrière
```bash
cd ~/public_html
php artisan down
STAMP=XXXXXXXX-XXXXXX                                    # horodatage de la sauvegarde de l'étape 1
env_val() { grep "^$1=" .env | cut -d= -f2- | tr -d '"'; }
PGPASSWORD="$(env_val DB_PASSWORD)" pg_restore -h "$(env_val DB_HOST)" -p "$(env_val DB_PORT)" \
  -U "$(env_val DB_USERNAME)" -d "$(env_val DB_DATABASE)" --clean --if-exists ~/backups/optimize-db-$STAMP.dump
tar xzf ~/backups/optimize-site-$STAMP.tar.gz -C ~/public_html
php artisan optimize:clear
php artisan config:cache && php artisan route:cache && php artisan view:cache
php artisan up
```
La restauration de la base est nécessaire ici : les seeders ont ajouté des données, que `migrate:rollback` ne retirerait pas.

---

## Pour une prochaine mise à jour des données
En local : `php artisan donnees:exporter`. Cette commande régénère `database/seeders/donnees/*.json` depuis la base locale (comptes de démo exclus). Il suffit ensuite de joindre ce dossier au zip et de relancer `DonneesAnpiSeeder` sur le serveur.
