/**
 * Mentions de contenus de l'ERP : saisie `@_module&@_section&@_titre` avec suggestions.
 *
 *   MentionsErp.textarea(el, { url })  → insère `@[Titre](type:id)` (rendu en lien par le serveur)
 *   MentionsErp.quill(quill, { url })  → insère le titre en lien cliquable dans l'éditeur
 *   MentionsErp.editeur(zone, { url, change }) → idem dans une zone éditable (éditeur Jodit)
 *
 * `url` : point d'accès des suggestions (social.mention.autocomplete), étapes modules → sections → contenus.
 */
(function () {
    'use strict';
    if (window.MentionsErp) return;

    var style = document.createElement('style');
    style.textContent =
        '.me-popup{position:fixed;z-index:10080;min-width:260px;max-width:min(420px,calc(100vw - 16px));max-height:280px;overflow:auto;background:#fff;border:1px solid #E2E8F0;border-radius:12px;box-shadow:0 16px 40px -18px rgba(15,23,42,.45);font-size:.84rem}' +
        '.me-popup[hidden]{display:none}' +
        '.me-titre{padding:.4rem .75rem;background:#F8FAFC;font-size:.68rem;text-transform:uppercase;letter-spacing:.05em;font-weight:700;color:#64748B;border-bottom:1px solid #EEF2F6}' +
        '.me-item{display:block;width:100%;text-align:left;border:0;background:none;padding:.5rem .75rem;border-bottom:1px solid #F1F5F9;color:#0F172A;cursor:pointer}' +
        '.me-item:last-child{border-bottom:0}.me-item.actif,.me-item:hover{background:#EEF2FF;color:#3730A3}' +
        '.me-cle{color:#4F46E5;font-weight:700;margin-right:.35rem}.me-extrait{display:block;font-size:.72rem;color:#64748B;margin-top:.1rem}' +
        '.me-vide{padding:.9rem;color:#94A3B8;text-align:center}' +
        '.me-aide{padding:.35rem .75rem;font-size:.7rem;color:#94A3B8;border-top:1px solid #F1F5F9}' +
        '.mention-erp{display:inline-flex;align-items:center;gap:.25rem;padding:0 .35rem;border-radius:6px;background:rgba(79,70,229,.1);color:#4338CA;font-weight:600;text-decoration:none;white-space:nowrap}' +
        '.mention-erp:hover{background:rgba(79,70,229,.18);color:#3730A3;text-decoration:underline}.mention-erp i{font-size:.75em}' +
        '.mention-erp-absente{background:#F1F5F9;color:#64748B;font-weight:500}' +
        /* Dans mes propres bulles (fond violet) : lien clair */
        '.sc-msg.moi .sc-texte .mention-erp,.im-msg.mine .mention-erp,.chat-bubble.mine .mention-erp{background:rgba(255,255,255,.22);color:#fff;text-decoration:underline;text-underline-offset:2px}' +
        '.sc-msg.moi .sc-texte .mention-erp:hover,.im-msg.mine .mention-erp:hover,.chat-bubble.mine .mention-erp:hover{background:rgba(255,255,255,.32);color:#fff}' +
        '.mention-erp{white-space:normal}';
    document.head.appendChild(style);

    function creerPopup() {
        var p = document.createElement('div');
        p.className = 'me-popup'; p.hidden = true; p.setAttribute('role', 'listbox');
        document.body.appendChild(p);
        return p;
    }

    /**
     * Moteur commun : `lireAvant()` rend le texte avant le curseur ; `remplacer(debut, fin, item, etape)`
     * effectue l'insertion ; `position()` rend {left, top, bottom} pour placer la liste.
     */
    function moteur(opts, lireAvant, remplacer, position, cible) {
        var popup = creerPopup();
        var items = [], actif = 0, contexte = null, requete = 0, minuterie = null;

        function cacher() { popup.hidden = true; popup.textContent = ''; contexte = null; }
        function placer() {
            var p = position();
            popup.style.left = Math.max(8, Math.min(p.left, window.innerWidth - popup.offsetWidth - 8)) + 'px';
            // Au-dessus si la place manque en dessous (zones de saisie en bas d'écran)
            var hauteur = popup.offsetHeight || 220;
            popup.style.top = (p.bottom + hauteur + 8 > window.innerHeight ? Math.max(8, p.top - hauteur - 6) : p.bottom + 6) + 'px';
        }
        function afficher(liste, titre) {
            items = liste; actif = 0; popup.textContent = '';
            var t = document.createElement('div'); t.className = 'me-titre'; t.textContent = titre; popup.appendChild(t);
            if (!liste.length) {
                var v = document.createElement('div'); v.className = 'me-vide'; v.textContent = 'Aucun élément.'; popup.appendChild(v);
            }
            liste.forEach(function (it, i) {
                var b = document.createElement('button'); b.type = 'button'; b.className = 'me-item' + (i === 0 ? ' actif' : ''); b.setAttribute('role', 'option');
                if (it.key) {
                    var k = document.createElement('span'); k.className = 'me-cle'; k.textContent = it.key; b.appendChild(k);
                    b.appendChild(document.createTextNode(it.label || ''));
                } else {
                    b.appendChild(document.createTextNode(it.title || ''));
                    if (it.label || it.excerpt) { var e = document.createElement('span'); e.className = 'me-extrait'; e.textContent = [it.label, it.excerpt].filter(Boolean).join(' · '); b.appendChild(e); }
                }
                b.addEventListener('mousedown', function (ev) { ev.preventDefault(); choisir(i); });
                popup.appendChild(b);
            });
            var aide = document.createElement('div'); aide.className = 'me-aide'; aide.textContent = '↑ ↓ pour choisir · Entrée pour insérer · Échap pour fermer'; popup.appendChild(aide);
            popup.hidden = false; placer();
        }
        function surligner(i) {
            var bs = popup.querySelectorAll('.me-item'); if (!bs.length) return;
            actif = (i + bs.length) % bs.length;
            bs.forEach(function (b, j) { b.classList.toggle('actif', j === actif); });
            bs[actif].scrollIntoView({ block: 'nearest' });
        }
        function charger(params, titre) {
            var n = ++requete;
            fetch(opts.url + '?' + new URLSearchParams(params), { credentials: 'same-origin', headers: { Accept: 'application/json' } })
                .then(function (r) { return r.ok ? r.json() : { items: [] }; })
                .then(function (d) { if (n === requete && contexte) afficher(d.items || [], titre); })
                .catch(cacher);
        }
        function choisir(i) {
            var it = items[i]; if (!it || !contexte) return;
            var c = contexte; cacher();
            remplacer(c.debut, c.fin, it, c.etape);
            setTimeout(analyser, 0); // enchaîne sur l'étape suivante
        }
        function analyser() {
            var avant = lireAvant(); if (avant === null) { cacher(); return; }
            var m;
            if ((m = avant.match(/@_([a-z0-9_-]+)&@_([a-z0-9_-]+)&@_([^\n@]{0,60})$/i))) {
                contexte = { etape: 'contenus', debut: avant.length - m[0].length, fin: avant.length };
                clearTimeout(minuterie);
                minuterie = setTimeout(function () { charger({ step: 'contents', module: m[1], section: m[2], q: m[3].trim() }, 'Contenus · ' + m[1] + ' → ' + m[2]); }, 200);
                return;
            }
            if ((m = avant.match(/@_([a-z0-9_-]+)&@_([a-z0-9_-]*)$/i))) {
                contexte = { etape: 'sections', debut: avant.length - m[2].length, fin: avant.length };
                charger({ step: 'sections', module: m[1] }, 'Rubriques · ' + m[1]); return;
            }
            if ((m = avant.match(/(^|\s)@_([a-z0-9_-]*)$/i))) {
                contexte = { etape: 'modules', debut: avant.length - m[2].length, fin: avant.length };
                charger({ step: 'modules' }, 'Partager un contenu de l\'ERP'); return;
            }
            cacher();
        }
        // Clavier : capturé avant les raccourcis de la zone (Entrée pour envoyer…)
        cible.addEventListener('keydown', function (e) {
            if (popup.hidden) return;
            if (e.key === 'ArrowDown') { e.preventDefault(); e.stopImmediatePropagation(); surligner(actif + 1); }
            else if (e.key === 'ArrowUp') { e.preventDefault(); e.stopImmediatePropagation(); surligner(actif - 1); }
            else if ((e.key === 'Enter' || e.key === 'Tab') && items.length) { e.preventDefault(); e.stopImmediatePropagation(); choisir(actif); }
            else if (e.key === 'Escape') { e.preventDefault(); e.stopImmediatePropagation(); cacher(); }
        }, true);
        document.addEventListener('mousedown', function (e) { if (!popup.contains(e.target) && e.target !== cible) cacher(); });
        window.addEventListener('resize', function () { if (!popup.hidden) placer(); });
        return { analyser: analyser, cacher: cacher };
    }

    function textarea(el, opts) {
        if (!el || !opts || !opts.url) return null;
        var m = moteur(opts,
            function () { return el.value.substring(0, el.selectionStart); },
            function (debut, fin, it, etape) {
                var insere = etape === 'contenus'
                    ? '@[' + String(it.title || '').replace(/\[/g, '(').replace(/\]/g, ')').replace(/\n/g, ' ').trim() + '](' + it.type + ':' + it.id + ') '
                    : it.key + '&@_';
                el.value = el.value.substring(0, debut) + insere + el.value.substring(fin);
                var c = debut + insere.length; el.focus(); el.setSelectionRange(c, c);
                el.dispatchEvent(new Event('input', { bubbles: true }));
            },
            function () { var r = el.getBoundingClientRect(); return { left: r.left, top: r.top, bottom: r.bottom }; },
            el);
        el.addEventListener('input', m.analyser);
        el.addEventListener('click', m.analyser);
        el.addEventListener('blur', function () { setTimeout(m.cacher, 150); });
        return m;
    }

    function quill(q, opts) {
        if (!q || !opts || !opts.url) return null;
        var m = moteur(opts,
            function () { var s = q.getSelection(); return s ? q.getText(0, s.index) : null; },
            function (debut, fin, it, etape) {
                if (etape === 'contenus') {
                    var titre = String(it.title || '').trim() || 'Lien';
                    q.deleteText(debut, fin - debut, 'user');
                    q.insertText(debut, titre, it.url ? { link: it.url } : {}, 'user');
                    q.insertText(debut + titre.length, ' ', { link: false }, 'user');
                    q.setSelection(debut + titre.length + 1, 0, 'user');
                } else {
                    q.deleteText(debut, fin - debut, 'user');
                    q.insertText(debut, it.key + '&@_', 'user');
                    q.setSelection(debut + it.key.length + 3, 0, 'user');
                }
            },
            function () {
                var s = q.getSelection() || { index: 0 };
                var b = q.getBounds(s.index), r = q.container.getBoundingClientRect();
                return { left: r.left + b.left, top: r.top + b.top, bottom: r.top + b.bottom };
            },
            q.root);
        q.on('text-change', function (d, o, source) { if (source === 'user') m.analyser(); });
        return m;
    }

    /** Zone contenteditable : la saisie `@_…` est lue dans le nœud de texte où se trouve le curseur. */
    function editeur(zone, opts) {
        if (!zone || !opts || !opts.url) return null;
        function curseur() {
            var s = window.getSelection(); if (!s.rangeCount) return null;
            var r = s.getRangeAt(0);
            return r.collapsed && r.startContainer.nodeType === 3 && zone.contains(r.startContainer) ? r : null;
        }
        function placer(noeud, position) {
            var r = document.createRange(); r.setStart(noeud, position); r.collapse(true);
            var s = window.getSelection(); s.removeAllRanges(); s.addRange(r);
        }
        var m = moteur(opts,
            function () { var r = curseur(); return r ? r.startContainer.data.slice(0, r.startOffset).replace(/\u00A0/g, ' ') : null; },
            function (debut, fin, it, etape) {
                var r = curseur(); if (!r) return;
                var n = r.startContainer;
                n.deleteData(debut, fin - debut);
                if (etape === 'contenus') {
                    var suite = n.splitText(debut), titre = String(it.title || '').trim() || 'Lien', noeud;
                    if (it.url) { noeud = document.createElement('a'); noeud.href = it.url; noeud.textContent = titre; } else noeud = document.createTextNode(titre);
                    suite.parentNode.insertBefore(noeud, suite);
                    suite.insertData(0, '\u00A0'); placer(suite, 1);
                } else {
                    n.insertData(debut, it.key + '&@_'); placer(n, debut + it.key.length + 3);
                }
                if (opts.change) opts.change();
            },
            function () { var r = curseur(), b = r && r.getClientRects()[0] || zone.getBoundingClientRect(); return { left: b.left, top: b.top, bottom: b.bottom }; },
            zone);
        zone.addEventListener('input', m.analyser);
        zone.addEventListener('blur', function () { setTimeout(m.cacher, 150); });
        return m;
    }

    window.MentionsErp = { textarea: textarea, quill: quill, editeur: editeur };
})();
