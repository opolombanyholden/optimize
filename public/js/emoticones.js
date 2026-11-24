/**
 * Émoticônes : un bouton `data-emoticones` ouvre le choix et insère dans le champ au curseur.
 *
 *   <button type="button" class="em-btn" data-emoticones aria-label="Insérer une émoticône">…</button>
 *
 * Champ visé : le sélecteur donné en valeur, sinon le champ texte `contenu` du même formulaire.
 * Éditeur enrichi : poser l'instance Quill sur l'élément visé (`element.emQuill = quill`).
 */
(function () {
    'use strict';
    if (window.Emoticones) return;

    // « émoticône mots-clés » : les mots servent à la recherche (sans accents)
    var FAMILLES = [
        ['😀', 'Visages', '😀 sourire content|😁 sourire dents|😂 rire larmes mdr|🤣 rire mort mdr|😊 sourire heureux timide|🙂 sourire|😉 clin oeil|😍 amour yeux coeur|🥰 amour tendre coeur|😘 bisou|😎 cool lunettes|🤩 etoile admiration|🥳 fete anniversaire|😇 ange sage|😋 delicieux miam|😜 blague langue|🤔 reflexion pense question|🤨 doute sourcil|😐 neutre|😶 muet silence|🙄 yeux ciel|😏 malin|😮 surprise etonne|😲 choc etonne|😳 gene rouge|🥺 supplie svp|😢 triste larme|😭 pleure triste|😤 agace souffle|😠 fache colere|😡 colere rouge|🤯 explose choc|😱 peur cri|😨 peur inquiet|😰 stress sueur|😅 ouf sueur rire|😓 fatigue sueur|😴 dort sommeil|🥱 baille fatigue|😷 malade masque|🤒 malade fievre|🤕 blesse|🤗 calin accueil|🤫 chut silence|🤭 oups rire|🤐 bouche cousue secret|😬 gene grimace|🙈 singe cache|🙉 singe entend|🙊 singe oups'],
        ['👍', 'Gestes', '👍 pouce bien accord oui ok|👎 pouce bas non|👌 ok parfait|👏 bravo applaudir|🙌 bravo hourra|🙏 merci priere svp|🤝 accord poignee main|👋 bonjour salut au revoir|✌️ victoire paix|🤞 chance croise|🤟 amour rock|💪 force courage muscle|👊 poing|✊ poing solidarite|☝️ doigt attention|👆 haut doigt|👇 bas doigt|👉 droite doigt|👈 gauche doigt|✋ stop main|🤚 main|🖐️ main cinq|✍️ ecrire signer|👀 yeux regarde vu|🧠 cerveau idee|🗣️ parler|🙋 question main levee|🤷 sais pas|🤦 facepalm desole|👨‍💻 informatique travail|👩‍💻 informatique travail|👥 equipe groupe'],
        ['❤️', 'Cœurs et fête', '❤️ coeur amour rouge|🧡 coeur orange|💛 coeur jaune|💚 coeur vert|💙 coeur bleu|💜 coeur violet|🖤 coeur noir|🤍 coeur blanc|💔 coeur brise|💕 coeurs amour|💖 coeur brillant|🎉 fete felicitations bravo|🎊 fete confetti|🎂 anniversaire gateau|🎁 cadeau|🎈 ballon fete|🥂 toast sante|🍾 champagne fete|🏆 trophee gagner|🥇 medaille or premier|🥈 medaille argent|🥉 medaille bronze|🏅 medaille|⭐ etoile|🌟 etoile brillante|✨ brillant magie|🔥 feu top|💯 cent parfait|🚀 fusee lancement|💥 boum|👑 couronne roi|💐 fleurs bouquet|🌹 rose fleur'],
        ['💼', 'Travail', '💼 travail mallette|📅 calendrier date|📆 calendrier|⏰ alarme heure rappel|⏳ attente sablier|⌛ temps ecoule|📌 epingle important|📎 trombone fichier|📄 document page|📁 dossier|📂 dossier ouvert|📝 note ecrire|✏️ crayon|📊 graphique statistiques|📈 hausse progression|📉 baisse|📋 liste presse papiers|🗂️ classement|🗓️ agenda|📣 annonce megaphone|📢 annonce haut parleur|🔔 notification cloche|✉️ mail lettre|📧 mail email|📨 mail recu|📞 telephone appel|📱 mobile telephone|💻 ordinateur|🖥️ ecran ordinateur|🖨️ imprimante|🔒 verrou securite|🔑 cle acces|🔍 recherche loupe|💡 idee ampoule|🎯 objectif cible|🧩 solution puzzle|🛠️ outils reparation|⚙️ reglage engrenage|💰 argent sac|💳 carte paiement|🏢 bureau immeuble|🏦 banque|🏗️ chantier construction|🎓 formation diplome|📚 livres documentation'],
        ['✅', 'Signes', '✅ fait valide ok|☑️ coche|✔️ coche valide|❌ non croix erreur|❎ croix|⚠️ attention danger|🚨 urgent alerte|⛔ interdit|🚫 interdit|🛑 stop|❗ important exclamation|❓ question|‼️ important|💬 message commentaire|💭 pensee|🔴 rouge|🟠 orange|🟡 jaune|🟢 vert|🔵 bleu|🟣 violet|⚪ blanc|⚫ noir|➡️ droite fleche|⬅️ gauche fleche|⬆️ haut fleche|⬇️ bas fleche|🔄 actualiser cycle|🔁 repeter|➕ plus ajouter|➖ moins|🆕 nouveau|🆗 ok|🔝 top|🔗 lien|♻️ recycler'],
        ['🌍', 'Divers', '🌍 afrique monde terre|🇬🇦 gabon drapeau|🌞 soleil|☀️ soleil|⛅ nuage|🌧️ pluie|⚡ eclair rapide|🌈 arc en ciel|🌱 plante croissance|🌴 palmier vacances|🌳 arbre|🍀 chance trefle|☕ cafe pause|🍵 the|🥤 boisson|🍽️ repas dejeuner|🍕 pizza|🥐 croissant|🍎 pomme|🥭 mangue|🍌 banane|🎵 musique|🎬 film video|📷 photo|⚽ football|🏀 basket|🏃 course sport|🚗 voiture|🚌 bus|✈️ avion voyage mission|🏠 maison|🏖️ plage vacances|🐘 elephant|🦁 lion|🐢 tortue lent'],
    ].map(function (f) {
        return { icone: f[0], nom: f[1], liste: f[2].split('|').map(function (x) { var i = x.indexOf(' '); return [x.slice(0, i), x.slice(i + 1)]; }) };
    });
    var TOUTES = FAMILLES.reduce(function (t, f) { return t.concat(f.liste); }, []);
    var CLE = 'emoticones-recentes';

    function recentes() {
        try {
            var r = JSON.parse(localStorage.getItem(CLE) || '[]');
            return (Array.isArray(r) ? r : []).map(function (e) { return TOUTES.find(function (x) { return x[0] === e; }); }).filter(Boolean);
        } catch (_) { return []; }
    }
    function retenir(e) {
        try { localStorage.setItem(CLE, JSON.stringify([e].concat(recentes().map(function (x) { return x[0]; }).filter(function (x) { return x !== e; })).slice(0, 16))); } catch (_) {}
    }
    function simple(t) { return t.toLowerCase().normalize('NFD').replace(/[̀-ͯ]/g, '').replace(/œ/g, 'oe').trim(); }

    var style = document.createElement('style');
    style.textContent =
        'button.em-btn[data-emoticones]{flex-shrink:0;display:inline-flex;align-items:center;justify-content:center;width:34px;height:34px;padding:0;border:0;border-radius:50%;background:transparent;color:#64748B;font-size:1.05rem;line-height:1;cursor:pointer}' +
        'button.em-btn[data-emoticones]:hover,button.em-btn[data-emoticones][aria-expanded="true"]{background:#EEF2FF;color:#4F46E5}' +
        'button.em-btn[data-emoticones]:focus-visible{outline:2px solid #4F46E5;outline-offset:1px}' +
        '.em-champ{position:relative;flex:1;min-width:0}' +
        '.em-popup{position:fixed;z-index:10090;width:min(320px,calc(100vw - 16px));background:#fff;border:1px solid #E2E8F0;border-radius:14px;box-shadow:0 16px 40px -18px rgba(15,23,42,.5);padding:.5rem}' +
        '.em-popup[hidden]{display:none}' +
        '.em-popup input{width:100%;border:1px solid #E2E8F0;border-radius:9px;padding:.35rem .6rem;font-size:.85rem;color:#0F172A;background:#fff}' +
        '.em-popup input:focus{outline:2px solid #4F46E5;outline-offset:-1px}' +
        '.em-onglets{display:flex;gap:2px;margin:.4rem 0}' +
        '.em-popup button{border:0;background:none;padding:0;border-radius:8px;cursor:pointer;line-height:1;color:#0F172A}' +
        '.em-popup button:hover{background:#EEF2FF}.em-popup button:focus-visible{outline:2px solid #4F46E5}' +
        '.em-onglets button{flex:1;height:32px;font-size:1.05rem;opacity:.65}.em-onglets button[aria-pressed="true"]{opacity:1;background:#EEF2FF}' +
        '.em-grille{display:grid;grid-template-columns:repeat(8,1fr);gap:2px;height:190px;align-content:start;overflow-y:auto;overscroll-behavior:contain}' +
        '.em-grille button{height:36px;font-size:1.3rem}' +
        '.em-vide{grid-column:1/-1;color:#64748B;font-size:.8rem;text-align:center;padding:1.2rem 0}';
    document.head.appendChild(style);

    var popup, champRecherche, onglets, grille, bouton = null, famille = null;

    function element(balise, classe, texte) { var e = document.createElement(balise); if (classe) e.className = classe; if (texte) e.textContent = texte; if (balise === 'button') e.type = 'button'; return e; }

    function construire() {
        popup = element('div', 'em-popup'); popup.hidden = true;
        popup.setAttribute('role', 'dialog'); popup.setAttribute('aria-label', 'Choisir une émoticône');
        champRecherche = element('input'); champRecherche.type = 'search'; champRecherche.placeholder = 'Rechercher : merci, bravo, urgent…';
        champRecherche.setAttribute('aria-label', 'Rechercher une émoticône'); champRecherche.autocomplete = 'off';
        champRecherche.addEventListener('input', dessiner);
        onglets = element('div', 'em-onglets');
        [{ icone: '🕘', nom: 'Récentes' }].concat(FAMILLES).forEach(function (f) {
            var b = element('button', '', f.icone); b.title = f.nom; b.setAttribute('aria-label', f.nom); b.dataset.famille = f.nom;
            b.addEventListener('click', function () { famille = f.nom; champRecherche.value = ''; dessiner(); });
            onglets.appendChild(b);
        });
        grille = element('div', 'em-grille');
        grille.addEventListener('click', function (e) { var b = e.target.closest('button'); if (b) inserer(b.textContent); });
        // Les clics dans la fenêtre ne font pas perdre le curseur du champ
        popup.addEventListener('mousedown', function (e) { if (e.target !== champRecherche) e.preventDefault(); });
        popup.append(champRecherche, onglets, grille);
    }

    function dessiner() {
        var mots = simple(champRecherche.value).split(/\s+/).filter(Boolean);
        var liste = mots.length
            ? TOUTES.filter(function (x) { return mots.every(function (m) { return (' ' + x[1]).indexOf(' ' + m) !== -1; }); })
            : (famille === 'Récentes' ? recentes() : FAMILLES.find(function (f) { return f.nom === famille; }).liste);
        onglets.querySelectorAll('button').forEach(function (b) { b.setAttribute('aria-pressed', String(!mots.length && b.dataset.famille === famille)); });
        grille.textContent = ''; grille.scrollTop = 0;
        liste.forEach(function (x) { var b = element('button', '', x[0]); b.title = x[1]; b.setAttribute('aria-label', x[1]); grille.appendChild(b); });
        if (!liste.length) grille.appendChild(element('div', 'em-vide', mots.length ? 'Aucune émoticône trouvée.' : 'Vos dernières émoticônes apparaîtront ici.'));
    }

    function cible(b) {
        if (b.dataset.emoticones) return document.querySelector(b.dataset.emoticones);
        var f = b.closest('form');
        return f && f.querySelector('textarea[name="contenu"], input[type="text"][name="contenu"], textarea');
    }

    function inserer(e) {
        var c = bouton && bouton.isConnected && cible(bouton);
        if (!c) return fermer();
        if (c.emQuill) {
            var q = c.emQuill, p = (q.getSelection() || c.emDernier || { index: q.getLength() - 1, length: 0 });
            if (p.length) q.deleteText(p.index, p.length, 'user');
            q.insertText(p.index, e, 'user'); q.setSelection(p.index + e.length, 0);
            c.emDernier = { index: p.index + e.length, length: 0 };
        } else {
            // Champ jamais touché : on ajoute à la fin
            var d = c.emTouche ? c.selectionStart : c.value.length, f = c.emTouche ? c.selectionEnd : c.value.length;
            if (c.maxLength > 0 && c.value.length - (f - d) + e.length > c.maxLength) return;
            c.setRangeText(e, d, f, 'end'); c.emTouche = true;
            c.dispatchEvent(new Event('input', { bubbles: true }));
        }
        retenir(e);
    }

    function placer() {
        var r = bouton.getBoundingClientRect(), h = popup.offsetHeight, l = popup.offsetWidth;
        popup.style.left = Math.max(8, Math.min(r.right - l, window.innerWidth - l - 8)) + 'px';
        popup.style.top = (r.bottom + h + 8 <= window.innerHeight ? r.bottom + 6 : Math.max(8, r.top - h - 6)) + 'px';
    }

    function ouvrir(b) {
        if (!popup) construire();
        fermer();
        bouton = b; b.setAttribute('aria-expanded', 'true');
        // Dans une fenêtre Bootstrap, le choix doit y être placé (elle garde le focus pour elle)
        (b.closest('.modal, .offcanvas') || document.body).appendChild(popup);
        champRecherche.value = ''; famille = recentes().length ? 'Récentes' : 'Visages';
        popup.hidden = false; dessiner(); placer();
        if (window.matchMedia('(pointer: fine)').matches) champRecherche.focus({ preventScroll: true });
    }

    function fermer(rendreFocus) {
        if (!popup || popup.hidden) return;
        popup.hidden = true;
        var b = bouton; bouton = null;
        if (!b) return;
        b.setAttribute('aria-expanded', 'false');
        if (rendreFocus && b.isConnected) { var c = cible(b); if (c) c.emQuill ? c.emQuill.focus() : c.focus(); }
    }

    document.addEventListener('focusin', function (e) { if (e.target.matches && e.target.matches('textarea, input')) e.target.emTouche = true; });
    // Capture : le clic ne doit pas être arrêté par une fenêtre de la page
    document.addEventListener('click', function (e) {
        var b = e.target.closest && e.target.closest('[data-emoticones]');
        if (b) { e.preventDefault(); if (bouton === b) fermer(true); else ouvrir(b); return; }
        if (popup && !popup.hidden && !popup.contains(e.target)) fermer();
    }, true);
    document.addEventListener('keydown', function (e) {
        if (!popup || popup.hidden) return;
        if (e.key === 'Escape') { e.preventDefault(); e.stopPropagation(); fermer(true); }
        else if (e.key === 'Enter' && e.target === champRecherche) {
            e.preventDefault(); e.stopPropagation();
            var b = champRecherche.value.trim() && grille.querySelector('button'); if (b) { inserer(b.textContent); fermer(true); }
        } else if (popup.contains(e.target)) e.stopPropagation();
    }, true);
    window.addEventListener('resize', function () { if (popup && !popup.hidden) placer(); });
    document.addEventListener('scroll', function (e) { if (popup && !popup.hidden && !popup.contains(e.target)) { if (bouton && bouton.isConnected) placer(); else fermer(); } }, true);
    document.addEventListener('submit', function () { fermer(); }, true);

    window.Emoticones = { fermer: fermer };
})();
