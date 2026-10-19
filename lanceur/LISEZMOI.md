# Lanceur OptimiZe

Petite application installable (PWA) **indépendante de Laravel** : au premier démarrage, elle demande
l'adresse du serveur OptimiZe de l'organisation, vérifie qu'il s'agit bien d'un serveur OptimiZe
(`GET {serveur}/api/instance`), la mémorise sur l'appareil, puis ouvre ce serveur à chaque lancement.

- Plusieurs serveurs peuvent être mémorisés ; « Changer de serveur » (`?changer=1`) ramène à l'écran de choix.
- Le serveur ouvert passe par `{serveur}/pwa/lanceur?l=…`, qui retient l'adresse du lanceur pour afficher
  « Changer de serveur » dans Mon compte › Application.
- L'écran fonctionne hors connexion (service worker `sw.js`).
- Les serveurs doivent être en **https** (seul `localhost` est accepté en http, pour les essais).

## Hébergement

Fichiers statiques à publier tels quels sur n'importe quel hébergement **https** :
un sous-domaine dédié (ex. `app.mondomaine.com` pointant sur ce dossier), GitHub Pages, Netlify…
Aucun réglage côté serveur OptimiZe : `/api/instance` est déjà autorisé depuis toute origine.

Ce dossier ne fait pas partie des mises à jour du serveur OptimiZe (à exclure des zips de déploiement).

## Applications natives

Ce même écran servira de point de départ aux applications mobiles et de bureau (Capacitor / Electron) :
seule la mémorisation de l'adresse et l'ouverture du serveur changent de mécanisme.
