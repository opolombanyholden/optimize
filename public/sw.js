/*
 * Service worker d'OptimiZe (application installable).
 *  - fichiers statiques (CSS, JS, images, bibliothèques des CDN) en cache : démarrage rapide
 *  - pages : toujours demandées au serveur (données personnelles, jamais mises en cache),
 *    avec la page « Pas de connexion » en secours
 *  - notifications push : affichage et ouverture de la bonne page au clic
 *  - partage depuis le téléphone (share_target) : reçu ici, puis remis à la page /partager
 */
const VERSION = 'v3';   // v3 : icônes propres à l'instance (/pwa/icone/…) ; v2 : purge des copies CDN « opaques »
const STATIQUE = 'optimize-statique-' + VERSION;
const PARTAGE = 'optimize-partage';
const HORS_LIGNE = '/hors-ligne.html';
const CDN = /^https:\/\/(cdn\.jsdelivr\.net|unpkg\.com|cdnjs\.cloudflare\.com|fonts\.googleapis\.com|fonts\.gstatic\.com)\//;

self.addEventListener('install', function (e) {
    e.waitUntil(caches.open(STATIQUE).then(c => c.addAll([HORS_LIGNE, '/pwa/icone/icone-192.png'])).then(() => self.skipWaiting()));
});

self.addEventListener('activate', function (e) {
    e.waitUntil(caches.keys()
        .then(cles => Promise.all(cles.filter(k => k.startsWith('optimize-statique-') && k !== STATIQUE).map(k => caches.delete(k))))
        .then(() => self.clients.claim()));
});

self.addEventListener('fetch', function (e) {
    const req = e.request, url = new URL(req.url);

    if (req.method === 'POST' && url.origin === location.origin && url.pathname === '/partager') {
        e.respondWith(recevoirPartage(req));
        return;
    }
    if (req.method !== 'GET') return;

    // Pages : réseau d'abord, page hors connexion en secours
    if (req.mode === 'navigate') {
        e.respondWith(fetch(req).catch(() => caches.match(HORS_LIGNE)));
        return;
    }
    // Fichiers statiques du site : servis depuis le cache puis rafraîchis en arrière-plan
    if (url.origin === location.origin && /^\/(css|js|img|build|fonts|vendor)\//.test(url.pathname) && url.pathname !== '/sw.js') {
        e.respondWith(caches.open(STATIQUE).then(function (c) {
            return c.match(req).then(function (enCache) {
                const reseau = fetch(req).then(function (r) { if (r.ok) c.put(req, r.clone()); return r; }).catch(() => enCache);
                return enCache || reseau;
            });
        }));
        return;
    }
    // Bibliothèques des CDN (adresses versionnées) : cache d'abord.
    // Une même adresse peut être chargée en mode simple sur une page et avec contrôle d'intégrité (CORS) sur une autre :
    // on ne garde que les réponses CORS, et on ne ressert jamais une copie « opaque » à une demande CORS.
    if (CDN.test(req.url)) {
        e.respondWith(caches.open(STATIQUE).then(c => c.match(req).then(function (enCache) {
            if (enCache && !(req.mode === 'cors' && enCache.type === 'opaque')) return enCache;
            return fetch(req).then(function (r) {
                if (r.ok && r.type === 'cors') c.put(req, r.clone());
                return r;
            });
        })));
    }
});

// ── Partage : texte, lien et fichiers gardés le temps que la page /partager les récupère ──
async function recevoirPartage(req) {
    try {
        const form = await req.formData();
        const c = await caches.open(PARTAGE);
        for (const k of await c.keys()) await c.delete(k);
        const fichiers = form.getAll('fichiers').filter(f => f && f.size);
        const liste = [];
        for (let i = 0; i < fichiers.length && i < 10; i++) {
            const f = fichiers[i], cle = '/partager/fichier/' + i;
            await c.put(cle, new Response(f, { headers: { 'Content-Type': f.type || 'application/octet-stream' } }));
            liste.push({ cle, nom: f.name, type: f.type, taille: f.size });
        }
        await c.put('/partager/donnees', new Response(JSON.stringify({
            titre: form.get('titre') || '', texte: form.get('texte') || '', lien: form.get('lien') || '', fichiers: liste, recu: Date.now(),
        }), { headers: { 'Content-Type': 'application/json' } }));
    } catch (err) { /* la page /partager indiquera qu'il n'y a rien à traiter */ }
    return Response.redirect('/partager', 303);
}

// ── Notifications push ──
self.addEventListener('push', function (e) {
    let d = {};
    try { d = e.data ? e.data.json() : {}; } catch (err) { d = { corps: e.data ? e.data.text() : '' }; }
    e.waitUntil(self.registration.showNotification(d.titre || 'OptimiZe', {
        body: d.corps || '',
        icon: d.icone || '/pwa/icone/icone-192.png',
        badge: '/pwa/icone/badge-72.png',
        tag: d.tag || undefined,
        renotify: !!d.tag,
        data: { url: d.url || '/dashboard' },
        lang: 'fr',
    }));
});

self.addEventListener('notificationclick', function (e) {
    e.notification.close();
    const cible = new URL(e.notification.data && e.notification.data.url || '/dashboard', location.origin).href;
    e.waitUntil(self.clients.matchAll({ type: 'window', includeUncontrolled: true }).then(function (fenetres) {
        for (const f of fenetres) {
            if (f.url.startsWith(location.origin) && 'focus' in f) return f.focus().then(() => f.navigate ? f.navigate(cible) : null);
        }
        return self.clients.openWindow(cible);
    }));
});

// Abonnement renouvelé par le navigateur : la page le réenregistrera à la prochaine ouverture
self.addEventListener('pushsubscriptionchange', function () {});
