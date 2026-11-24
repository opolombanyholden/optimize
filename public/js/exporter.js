/**
 * Tableaux de bord : impression, PDF (image fidèle de la page, A4 paysage, coupée entre les blocs) et Excel
 * (une feuille par tableau ou liste, les chiffres dans « Indicateurs »). Tout se fait dans le navigateur :
 * le document ne contient que ce que la page montre à la personne. Voir _partials/exporter.blade.php.
 */
(function () {
    'use strict';
    var barre = document.getElementById('exBarre'), racine = document.querySelector('main.main-content');
    if (!barre || !racine) return;
    var etat = barre.querySelector('.ex-etat');
    var LARGEUR = 1200;                       // largeur de rendu du PDF, en pixels

    function nomFichier(ext) {
        var n = barre.dataset.titre.normalize('NFD').replace(/[̀-ͯ]/g, '').replace(/[^a-zA-Z0-9]+/g, '-').replace(/^-|-$/g, '').slice(0, 70);
        var d = new Date(), z = function (x) { return String(x).padStart(2, '0'); };
        return n + '-' + d.getFullYear() + z(d.getMonth() + 1) + z(d.getDate()) + '.' + ext;
    }
    function telecharger(blob, nom) {
        var a = document.createElement('a'); a.href = URL.createObjectURL(blob); a.download = nom;
        document.body.appendChild(a); a.click(); a.remove();
        setTimeout(function () { URL.revokeObjectURL(a.href); }, 60000);
    }

    // ── PDF ────────────────────────────────────────────────────────────────
    function script(fichier) {
        return new Promise(function (ok, ko) {
            var s = document.createElement('script'); s.src = barre.dataset.vendor + '/' + fichier; s.onload = ok;
            s.onerror = function () { s.remove(); ko(new Error('Chargement impossible : ' + fichier)); };
            document.head.appendChild(s);
        });
    }
    function charger() {
        return Promise.all([window.html2canvas ? null : script('html2canvas-pro.min.js'), window.jspdf ? null : script('jspdf.umd.min.js')]);
    }

    /** Prépare la copie de la page, et y relève la hauteur et les blocs à ne pas couper. */
    async function preparer(doc, mesures) {
        // Les feuilles de style et les polices de la copie doivent être chargées avant toute mesure
        await Promise.all(Array.prototype.map.call(doc.querySelectorAll('link[rel="stylesheet"]'), function (l) {
            return l.sheet ? null : new Promise(function (ok) { l.addEventListener('load', ok); l.addEventListener('error', ok); setTimeout(ok, 8000); });
        }));
        if (doc.fonts) await Promise.race([doc.fonts.ready, new Promise(function (ok) { setTimeout(ok, 4000); })]);
        doc.body.classList.add('ex-rendu');
        var r = doc.querySelector('main.main-content'), haut = r.getBoundingClientRect().top;
        mesures.hauteur = Math.ceil(r.getBoundingClientRect().height);
        mesures.blocs = Array.prototype.map.call(r.querySelectorAll('tr, a, li, p, h1, h2, h3, h4, h5, h6, svg, img, canvas, .badge, [class*="kpi"], [class*="card"], [class*="carte"], [class*="-row"], [class*="item"], [class*="header"], [class*="-hd"], [class*="bars"], [class*="podium"], [class*="donut"], [class*="empty"]'), function (e) {
            var b = e.getBoundingClientRect(); return [b.top - haut, b.bottom - haut];
        }).filter(function (b) { return b[1] - b[0] > 4; });
        // Pas de page vide : le document s'arrête après le dernier bloc
        if (mesures.blocs.length) mesures.hauteur = Math.min(mesures.hauteur, Math.ceil(mesures.blocs.reduce(function (m, b) { return Math.max(m, b[1]); }, 0)) + 14);
    }
    function pages(m, H) {
        var out = [], y = 0;
        while (m.hauteur - y > 8) {
            var fin = y + H;
            if (fin < m.hauteur) {
                // Coupe au plus bas, hors de tout bloc ; à défaut, seuls les blocs courts (lignes) restent entiers
                [1, .5, .12].some(function (part) {
                    var b = m.blocs.filter(function (x) { return x[1] - x[0] <= H * part && x[1] > y && x[0] < y + H; });
                    var c = b.map(function (x) { return x[0] - 1; }).concat(b.map(function (x) { return x[1] + 1; }))
                        .filter(function (p) { return p > y + H * (part === 1 ? .55 : .4) && p <= y + H && !b.some(function (x) { return x[0] < p - 1.5 && x[1] > p + 1.5; }); });
                    if (c.length) { fin = Math.floor(Math.max.apply(null, c)); return true; }
                });
                fin = Math.min(fin, y + H);
            } else fin = m.hauteur;
            out.push([y, fin - y]); y = fin;
        }
        return out;
    }
    async function pdf() {
        await charger();
        var marge = 8, pied = 7, lMm = 297 - 2 * marge, H = Math.floor((210 - 2 * marge - pied) * LARGEUR / lMm);
        var m = {}, base = { windowWidth: LARGEUR, windowHeight: 900, scrollX: 0, scrollY: 0, useCORS: true, logging: false, backgroundColor: '#ffffff', imageTimeout: 8000 };
        // Premier passage : mesures seulement (image minuscule)
        await html2canvas(racine, Object.assign({}, base, { scale: .05, onclone: function (d) { return preparer(d, m); } }));
        var liste = pages(m, H), doc = new window.jspdf.jsPDF({ orientation: 'landscape', unit: 'mm', format: 'a4', compress: true });
        doc.setProperties({ title: barre.dataset.titre, creator: barre.dataset.marque });
        // Une image pour plusieurs pages, dans la limite de surface des navigateurs mobiles
        var parImage = Math.max(1, Math.floor(16000000 / (LARGEUR * 2 * H * 2)));
        for (var i = 0; i < liste.length; i += parImage) {
            var lot = liste.slice(i, i + parImage), y0 = lot[0][0], der = lot[lot.length - 1], h = der[0] + der[1] - y0;
            etat.textContent = 'Préparation du PDF… page ' + (i + 1) + ' sur ' + liste.length;
            var image = await html2canvas(racine, Object.assign({}, base, { scale: 2, x: 0, y: y0, width: LARGEUR, height: h, onclone: function (d) { return preparer(d, {}); } }));
            lot.forEach(function (p, j) {
                var c = document.createElement('canvas'); c.width = image.width; c.height = Math.round(p[1] * 2);
                var g = c.getContext('2d'); g.fillStyle = '#fff'; g.fillRect(0, 0, c.width, c.height);
                g.drawImage(image, 0, -Math.round((p[0] - y0) * 2));
                if (i + j) doc.addPage();
                doc.addImage(c.toDataURL('image/jpeg', .9), 'JPEG', marge, marge, lMm, p[1] * lMm / LARGEUR, undefined, 'FAST');
                doc.setFontSize(8); doc.setTextColor(100);
                doc.text(barre.dataset.marque + ' - ' + barre.dataset.titre, marge, 210 - marge + 1, { maxWidth: lMm - 40 });
                doc.text('Page ' + (i + j + 1) + ' / ' + liste.length, 297 - marge, 210 - marge + 1, { align: 'right' });
                c.width = c.height = 0;
            });
            image.width = image.height = 0;
        }
        telecharger(doc.output('blob'), nomFichier('pdf'));
    }

    // ── Excel : lecture de la page ─────────────────────────────────────────
    var IGNORES = 'button, form, script, style, .modal, .dropdown-menu, .ex-barre, .ex-entete, .visually-hidden, .carousel-indicators, .carousel-control-prev, .carousel-control-next, .nav, .pagination, i, svg, [aria-hidden="true"]';

    // Limite entre deux éléments : deux nombres voisins ne doivent pas en former un seul (« 5 » « 100 % »)
    var SEP = String.fromCharCode(1);
    function joindre(t) {
        return t.split(SEP).reduce(function (a, b) {
            return /[\d%]\s*$/.test(a) && /^\s*[-+−\d]/.test(b) ? a + ' · ' + b : a + ' ' + b;
        }).replace(/\s+/g, ' ').trim();
    }

    /** Morceaux de texte visibles, séparés à chaque bloc ; `pris` = éléments déjà exportés. */
    function morceaux(el, pris) {
        var out = [], cours = '';
        function couper() { var t = joindre(cours); if (t && !/^[·|→\-–—]$/.test(t)) out.push(t); cours = ''; }
        (function lire(n) {
            for (var c = n.firstChild; c; c = c.nextSibling) {
                if (c.nodeType === 3) { cours += c.nodeValue; continue; }
                if (c.nodeType !== 1 || c.matches(IGNORES) || (pris && pris.has(c))) continue;
                if (c.matches('input, textarea, select')) continue;
                var s = getComputedStyle(c);
                if (s.display === 'none' || s.visibility === 'hidden') continue;
                var bloc = !/^(inline|contents)$/.test(s.display) || c.tagName === 'BR';
                var colle = !bloc && /^(SMALL|SPAN|STRONG|B)$/.test(c.tagName);
                if (bloc) couper(); if (colle) cours += SEP;
                lire(c);
                if (bloc) couper(); if (colle) cours += SEP;
            }
        })(el);
        couper();
        return out;
    }
    function texte(el) { return el ? joindre(morceaux(el).join(SEP)) : ''; }
    function visible(el) { return el.getClientRects().length > 0 && !el.closest('.modal, form, .offcanvas, .ex-barre'); }

    var CARTES = '.contact-detail-card, .data-card, .ic-card, .cl-carte, [class$="-card"], [class*="-card "]';
    function titreDe(el) {
        for (var p = el; p && p !== racine; p = p.parentElement) {
            // Titre placé juste avant, sinon titre de la carte
            for (var s = p.previousElementSibling; s; s = s.previousElementSibling) {
                var t = s.matches('h1,h2,h3,h4,h5,h6,.lg-subgroup-title') ? s : s.querySelector(':scope > h1, :scope > h2, :scope > h3, :scope > h4, :scope > h5, :scope > h6, :scope > .lg-subgroup-title');
                if (t && /-hd\b|header|title|H\d/.test(s.className + ' ' + s.tagName)) {
                    var m = morceaux(t); if (m.length) return m[0].replace(/\s*Voir tout.*$/i, '');
                }
            }
        }
        return '';
    }

    // Chiffres clés : [bloc, libellé, valeur, détail]
    var CHIFFRES = [
        ['.fi-kpi, .rh-kpi, .ap-kpi, .ob-kpi, .eb-kpi', '[class*="-kpi-lbl"]', '[class*="-kpi-val"]'],
        ['.pmp-kpi-card', '.pmp-kpi-label', '.pmp-kpi-value'],
        ['.portal-qs-item', '.portal-qs-lbl', '.portal-qs-val'],
        ['.lg-kpi', '.lg-kpi-lbl', '.lg-kpi-val'],
        ['.dash-mini-stat', '.dash-mini-label', '.dash-mini-value'],
        ['.dash-donut', '.dash-donut-label', '.dash-donut-value'],
        ['.stock-carte-lien', 'small', 'h3'],
        ['.data-card:has(.ch-jauge):has(.fs-3)', '.small', '.fs-3'],
    ];
    // Listes : [ligne, { colonne : sélecteur }] ; le reste du texte de la ligne va dans « Détail »
    var LISTES = [
        ['[class*="-bar-col"]', { 'Période': '[class*="-bar-label"]', 'Montant (K XAF)': '[class*="-bar-val"]' }],
        ['[class*="-podium-row"]', { 'Rang': '[class*="-podium-rank"]', 'Nom': '[class*="-podium-name"]', 'Valeur': '[class*="-podium-vals"]' }],
        ['[class*="-legend-item"]', { 'Libellé': '[class*="-legend-key"]', 'Valeur': '[class*="-legend-val"]', 'Part': '[class*="-legend-pct"]' }],
        ['.fi-ligne-row', { 'Ligne': '.fi-ligne-name', 'Taux': '.fi-ligne-taux' }],
        ['.rh-cdd-row', { 'Nom': '.rh-cdd-name', 'Échéance': '.rh-cdd-jrs' }],
        ['.rh-birthday', { 'Jour': '.rh-birthday-day', 'Nom': '.rh-birthday-name', 'Poste': '.rh-birthday-poste' }],
        ['.ap-contrat-row', { 'Objet': '.ap-contrat-obj', 'Échéance': '.ap-contrat-jrs' }],
        ['.ob-kpi-row', { 'Indicateur': '.ob-kpi-title', 'Atteinte': '.ob-badge' }],
        ['.ob-obj-row', { 'Objectif': '.ob-obj-name, .ob-lien-etire', 'Avancement': '.ob-obj-pct, .ob-badge' }],
        ['.fi-alert, .rh-alert, .ap-alert, .ob-alert, .dash-alert-card', { 'Alerte': '[class*="-alert-title"], strong' }],
        ['[class*="-list-row"]:not([class*="-list-row-"])', { 'Élément': '[class*="-list-row-main"] > a, [class*="-list-row-main"] > strong, [class*="-list-row-main"] > div:first-child', 'Statut': '[class*="-badge"]' }],
        ['.annonce-item', { 'Titre': '.annonce-title' }],
        ['.event-item', { 'Jour': '.event-date-day', 'Mois': '.event-date-month', 'Titre': '.event-title' }],
        ['.projet-item', { 'Nom': '.projet-name', 'Statut': '.statut-pill' }],
        ['.tache-item', { 'Tâche': '.tache-title', 'Avancement': '.tache-progress-pct', 'Échéance': '.tache-deadline' }],
        ['.projet-card', { 'Projet': '.projet-card-title', 'Avancement': '.tache-progress-pct' }],
        ['.dash-rep-item', { 'Libellé': '.dash-rep-label', 'Nombre': '.dash-rep-value' }],
        ['.pmp-jalon-mini', { 'Jour': '.pmp-jalon-day', 'Mois': '.pmp-jalon-month', 'Jalon': '.pmp-jalon-title', 'Projet': '.pmp-jalon-phase' }],
        ['.dash-risk-item', { 'Score': '.dash-risk-score', 'Libellé': '.dash-risk-title', 'Précision': '.dash-risk-project' }],
        ['.rh-act-tile, .ap-int-case', { 'Libellé': 'small, div:last-child, span:last-child', 'Nombre': 'strong, div:first-child' }],
        ['.contact-info-list > li', { 'Libellé': 'span, strong', }],
        ['.kanban-card', { 'Opportunité': '.kanban-card-title', 'Organisation': '.kanban-card-org', 'Contact': '.kanban-card-contact', 'Montant': '.kanban-card-amount', 'Probabilité': '.kanban-card-prob', 'Responsable': '.kanban-card-resp' }],
        ['.cl-marche, .cl-ligne', { 'Rang': '.cl-medaille, .cl-rang', 'Nom': '.cl-nom, .cl-qui-nom', 'Points': '.cl-pts' }],
        ['.cl-decompte > li, .cl-regles > li', { 'Libellé': 'span', 'Points': 'strong' }],
        ['.dash-media-tile', { 'Titre': '.dash-media-title' }],
    ];

    function lireTable(t, pris) {
        var lignes = [], entete = 0;
        Array.prototype.forEach.call(t.rows, function (tr) {
            if (!visible(tr)) return;
            if (tr.cells.length === 1 && tr.cells[0].colSpan > 1 && tr.parentElement.tagName === 'TBODY' && /^(Aucun|Pas )/.test(texte(tr.cells[0]))) return;
            var l = [];
            Array.prototype.forEach.call(tr.cells, function (c) {
                l.push(texte(c));
                for (var k = 1; k < c.colSpan; k++) l.push('');
            });
            if (!l.some(Boolean)) return;
            if (tr.parentElement.tagName === 'THEAD') entete++;
            lignes.push(l);
        });
        pris.add(t);
        return { lignes: lignes, entete: entete };
    }

    function lirePage() {
        var pris = new Set(), chiffres = [], feuilles = [];
        CHIFFRES.forEach(function (d) {
            racine.querySelectorAll(d[0]).forEach(function (e) {
                if (!visible(e) || pris.has(e)) return;
                var l = e.querySelector(d[1]), v = e.querySelector(d[2]); if (!l || !v) return;
                var detail = morceaux(e, new Set([l, v])).join(' · ');
                var val = texte(v), m = /^([+−-]?\d[\d\s]*(?:[.,]\d+)?)\s*([^\d\s/(].{0,14})?$/.exec(val), unite = '';
                if (m && m[2] && m[2] !== '%') { val = m[1].trim(); unite = m[2].trim(); }
                chiffres.push([titreDe(e), texte(l), val, unite, detail]); pris.add(e);
            });
        });
        racine.querySelectorAll('table').forEach(function (t) {
            if (!visible(t)) return;
            var r = lireTable(t, pris);
            if (r.lignes.length > r.entete) feuilles.push({ titre: titreDe(t) || 'Tableau', lignes: r.lignes, entete: r.entete, ordre: t });
        });
        LISTES.forEach(function (d) {
            var groupes = new Map();
            racine.querySelectorAll(d[0]).forEach(function (e) {
                if (!visible(e)) return;
                for (var p = e; p && p !== racine; p = p.parentElement) if (pris.has(p)) return;
                var parent = e.classList.contains('kanban-card') ? e.closest('.kanban-board') : e.classList.contains('cl-marche') || e.classList.contains('cl-ligne') ? racine : (e.closest(CARTES + ', [class*="-alerts"], .dash-alerts') || e.parentElement);
                if (parent === e) parent = e.parentElement.closest(CARTES) || e.parentElement;
                if (!groupes.has(parent)) groupes.set(parent, []);
                groupes.get(parent).push(e);
            });
            groupes.forEach(function (els, parent) {
                var cols = Object.keys(d[1]), lignes = els.map(function (e) {
                    var vus = new Set(), l = cols.map(function (c) {
                        var x = Array.prototype.find.call(e.querySelectorAll(d[1][c]), function (n) { return !vus.has(n) && n.getClientRects().length && texte(n) && !Array.from(vus).some(function (v) { return v.contains(n) || n.contains(v); }); });
                        if (x) vus.add(x);
                        if (x && x.matches('.kanban-card-resp')) return x.title || texte(x);
                        return texte(x) || (c.indexOf('Montant (') === 0 ? '0' : '');
                    });
                    if (e.classList.contains('kanban-card')) { var col = e.closest('.kanban-column'); l.unshift(col ? texte(col.querySelector('.kanban-col-title')) : ''); }
                    l.push(morceaux(e, vus).join(' · '));
                    return l;
                });
                var noms = (els[0].classList.contains('kanban-card') ? ['Étape'] : []).concat(cols, ['Détail']);
                // Colonnes entièrement vides retirées
                var garde = noms.map(function (_, i) { return lignes.some(function (l) { return l[i]; }); });
                var f = function (l) { return l.filter(function (_, i) { return garde[i]; }); };
                if (!garde.some(Boolean)) return;
                feuilles.push({ titre: (els[0].matches('.kanban-card, .cl-marche, .cl-ligne') ? barre.dataset.titre : titreDe(els[0])) || (cols[0] === 'Alerte' ? 'Alertes' : 'Liste'), lignes: [f(noms)].concat(lignes.map(f)), entete: 1, ordre: els[0] });
                els.forEach(function (e) { pris.add(e); });
            });
        });
        // Ce qui reste dans les cartes (totaux, textes) n'est pas perdu
        var reste = [];
        racine.querySelectorAll(CARTES).forEach(function (c) {
            if (!visible(c) || pris.has(c) || (c.parentElement.closest(CARTES) && racine.contains(c.parentElement.closest(CARTES)))) return;
            var t = c.querySelector('h1,h2,h3,h4,h5,h6'), nom = t ? (morceaux(t)[0] || '') : '';
            (function lire(n) {
                var mx = morceaux(n, pris), t = mx.join(' : ');
                if (!mx.length || n.matches(IGNORES + ', [class*="donut-center"]') || pris.has(n)) return;
                // Un petit groupe (libellé et valeur) tient sur une ligne ; sinon on descend
                if (n !== c && (mx.length === 1 || (mx.length <= 4 && t.length < 160)) || !n.children.length) {
                    t = t.replace(/\s*:\s*:\s*/g, ' : ').replace(/( : )?(Tout voir|Voir tout|Détail|Tous|Toutes|Exporter le mois)( →)?$/, '');
                    if (t && t !== nom && !/→$/.test(t) && !/^(Aucun|Pas encore|Tout voir|Voir tout|\+ )/.test(t) && !/^[\d\s/.,h%:-]+$/.test(t)) reste.push([nom, t]);
                } else Array.prototype.forEach.call(n.children, function (x) { if (visible(x)) lire(x); });
            })(c);
        });
        feuilles.sort(function (a, b) { return a.ordre.compareDocumentPosition(b.ordre) & 4 ? -1 : 1; });
        if (chiffres.length) {
            var tous = [['Rubrique', 'Indicateur', 'Valeur', 'Unité', 'Détail']].concat(chiffres);
            var utiles = tous[0].map(function (_, i) { return chiffres.some(function (l) { return l[i]; }); });
            feuilles.unshift({ titre: 'Indicateurs', lignes: tous.map(function (l) { return l.filter(function (_, i) { return utiles[i]; }); }), entete: 1 });
        }
        if (reste.length) feuilles.push({ titre: 'Autres informations', lignes: [['Rubrique', 'Information']].concat(reste), entete: 1 });
        return feuilles;
    }

    // ── Excel : fichier .xlsx (archive zip non compressée) ─────────────────
    function xml(t) { return String(t).replace(/[\u0000-\u0008\u000b\u000c\u000e-\u001f￾￿]/g, '').replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;'); }
    function lettre(i) { var s = ''; for (i++; i; i = Math.floor((i - 1) / 26)) s = String.fromCharCode(65 + (i - 1) % 26) + s; return s; }
    /** Nombre à la française (« 1 234,5 », « 35 % ») ; les codes (« 0012 ») et les textes restent du texte. */
    function nombre(t) {
        // Montant : nombre calculable, avec sa devise dans le format
        var dv = /^(.*\d) ?(XAF|FCFA|F CFA|F)$/.exec(t);
        if (dv) { var x = nombre(dv[1]); return x && x.s < 4 ? { v: x.v, s: dv[2] === 'XAF' ? 9 : 10 } : null; }
        var m = /^([+−-]?)(\d{1,3}(?: \d{3})+|\d{1,15})(?:[.,](\d+))?( ?%)?$/.exec(t);
        if (!m || (/^0\d/.test(m[2])) || (/[.]\d{3}$/.test(t.replace('%', '').trim()) && t.indexOf(',') < 0)) return null;
        var n = parseFloat(m[1].replace('−', '-') + m[2].replace(/ /g, '') + (m[3] ? '.' + m[3] : ''));
        return m[4] ? { v: n / 100, s: m[3] ? 5 : 4 } : { v: n, s: m[3] ? 3 : 2 };
    }
    function feuilleXml(f) {
        var larg = [], nb = Math.max.apply(null, f.lignes.map(function (l) { return l.length; })), d = 4, rangs = '';
        function cellule(c, r, t, style) { return t === '' || t == null ? (style === 1 ? '<c r="' + lettre(c) + r + '" s="1"/>' : '') : '<c r="' + lettre(c) + r + '" s="' + style + '" t="inlineStr"><is><t xml:space="preserve">' + xml(t) + '</t></is></c>'; }
        rangs += '<row r="1">' + cellule(0, 1, barre.dataset.titre + ' - ' + f.titre, 6) + '</row><row r="2">' + cellule(0, 2, barre.dataset.marque + ' · ' + barre.dataset.infos, 7) + '</row>';
        f.lignes.forEach(function (l, i) {
            var r = d + i, tete = i < f.entete;
            rangs += '<row r="' + r + '">' + l.map(function (t, c) {
                larg[c] = Math.max(larg[c] || 8, Math.min(60, String(t).length + 3));
                var n = tete ? null : nombre(t);
                return n ? '<c r="' + lettre(c) + r + '" s="' + n.s + '"><v>' + n.v + '</v></c>' : cellule(c, r, t, tete ? 1 : 8);
            }).join('') + '</row>';
        });
        var fin = d + f.lignes.length - 1, teteFin = d + f.entete - 1;
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><sheetPr><pageSetUpPr fitToPage="1"/></sheetPr>' +
            '<sheetViews><sheetView workbookViewId="0" showGridLines="0">' + (f.entete ? '<pane ySplit="' + teteFin + '" topLeftCell="A' + (teteFin + 1) + '" activePane="bottomLeft" state="frozen"/>' : '') + '</sheetView></sheetViews>' +
            '<cols>' + larg.map(function (w, i) { return '<col min="' + (i + 1) + '" max="' + (i + 1) + '" width="' + w + '" customWidth="1"/>'; }).join('') + '</cols>' +
            '<sheetData>' + rangs + '</sheetData>' +
            (f.entete ? '<autoFilter ref="A' + teteFin + ':' + lettre(nb - 1) + fin + '"/>' : '') +
            '<pageMargins left="0.4" right="0.4" top="0.5" bottom="0.5" header="0.3" footer="0.3"/><pageSetup paperSize="9" orientation="landscape" fitToWidth="1" fitToHeight="0"/></worksheet>';
    }
    var STYLES = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><numFmts count="3"><numFmt numFmtId="164" formatCode="#,##0.0##"/><numFmt numFmtId="165" formatCode="#,##0 &quot;XAF&quot;"/><numFmt numFmtId="166" formatCode="#,##0 &quot;FCFA&quot;"/></numFmts>' +
        '<fonts count="4"><font><sz val="11"/><name val="Calibri"/></font><font><b/><sz val="11"/><color rgb="FFFFFFFF"/><name val="Calibri"/></font><font><b/><sz val="14"/><name val="Calibri"/></font><font><i/><sz val="9"/><color rgb="FF64748B"/><name val="Calibri"/></font></fonts>' +
        '<fills count="3"><fill><patternFill patternType="none"/></fill><fill><patternFill patternType="gray125"/></fill><fill><patternFill patternType="solid"><fgColor rgb="FF4F46E5"/></patternFill></fill></fills>' +
        '<borders count="2"><border/><border><left/><right/><top/><bottom style="thin"><color rgb="FFE2E8F0"/></bottom></border></borders><cellStyleXfs count="1"><xf/></cellStyleXfs>' +
        '<cellXfs count="11"><xf/><xf fontId="1" fillId="2" borderId="1" applyFont="1" applyFill="1" applyAlignment="1"><alignment vertical="center" wrapText="1"/></xf>' +
        '<xf numFmtId="3" borderId="1" applyNumberFormat="1"/><xf numFmtId="164" borderId="1" applyNumberFormat="1"/><xf numFmtId="9" borderId="1" applyNumberFormat="1"/><xf numFmtId="10" borderId="1" applyNumberFormat="1"/>' +
        '<xf fontId="2" applyFont="1"/><xf fontId="3" applyFont="1"/><xf numFmtId="49" borderId="1" applyNumberFormat="1" applyAlignment="1"><alignment vertical="top" wrapText="1"/></xf><xf numFmtId="165" borderId="1" applyNumberFormat="1"/><xf numFmtId="166" borderId="1" applyNumberFormat="1"/></cellXfs></styleSheet>';

    var TABLE_CRC = null;
    function crc32(o) {
        if (!TABLE_CRC) { TABLE_CRC = []; for (var n = 0; n < 256; n++) { var c = n; for (var k = 0; k < 8; k++) c = c & 1 ? 0xEDB88320 ^ (c >>> 1) : c >>> 1; TABLE_CRC[n] = c >>> 0; } }
        var r = 0xFFFFFFFF; for (var i = 0; i < o.length; i++) r = TABLE_CRC[(r ^ o[i]) & 255] ^ (r >>> 8);
        return (r ^ 0xFFFFFFFF) >>> 0;
    }
    function zip(fichiers) {
        var enc = new TextEncoder(), parts = [], central = [], pos = 0, d = new Date();
        var date = ((d.getFullYear() - 1980) << 9) | ((d.getMonth() + 1) << 5) | d.getDate(), heure = (d.getHours() << 11) | (d.getMinutes() << 5) | (d.getSeconds() >> 1);
        fichiers.forEach(function (f) {
            var nom = enc.encode(f[0]), data = enc.encode(f[1]), crc = crc32(data);
            function bloc(centralDir) {
                var b = new DataView(new ArrayBuffer(centralDir ? 46 : 30)), o = centralDir ? 2 : 0;
                b.setUint32(0, centralDir ? 0x02014b50 : 0x04034b50, true);
                if (centralDir) b.setUint16(4, 20, true);
                b.setUint16(4 + o, 20, true); b.setUint16(6 + o, 0x0800, true); b.setUint16(8 + o, 0, true); b.setUint16(10 + o, heure, true); b.setUint16(12 + o, date, true);
                b.setUint32(14 + o, crc, true); b.setUint32(18 + o, data.length, true); b.setUint32(22 + o, data.length, true); b.setUint16(26 + o, nom.length, true);
                if (centralDir) b.setUint32(42, pos, true);
                return new Uint8Array(b.buffer);
            }
            central.push(bloc(true), nom);
            parts.push(bloc(false), nom, data); pos += 30 + nom.length + data.length;
        });
        var t = central.reduce(function (s, x) { return s + x.length; }, 0), fin = new DataView(new ArrayBuffer(22));
        fin.setUint32(0, 0x06054b50, true); fin.setUint16(8, fichiers.length, true); fin.setUint16(10, fichiers.length, true); fin.setUint32(12, t, true); fin.setUint32(16, pos, true);
        return new Blob(parts.concat(central, [new Uint8Array(fin.buffer)]), { type: 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet' });
    }
    function classeur(feuilles) {
        var pris = {};
        feuilles.forEach(function (f) {
            var base = f.titre.replace(/[\[\]:*?\/\\]/g, ' ').replace(/\s+/g, ' ').replace(/^'+|'+$/g, '').trim().slice(0, 28) || 'Feuille', nom = base, i = 2;
            while (pris[nom.toLowerCase()]) nom = base.slice(0, 27) + ' ' + i++;
            pris[nom.toLowerCase()] = true; f.nom = nom;
        });
        var tete = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>', rel = 'http://schemas.openxmlformats.org/officeDocument/2006/relationships', ct = 'application/vnd.openxmlformats-officedocument.spreadsheetml.';
        return zip([
            ['[Content_Types].xml', tete + '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"><Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/><Default Extension="xml" ContentType="application/xml"/><Override PartName="/xl/workbook.xml" ContentType="' + ct + 'sheet.main+xml"/><Override PartName="/xl/styles.xml" ContentType="' + ct + 'styles+xml"/>' + feuilles.map(function (_, i) { return '<Override PartName="/xl/worksheets/sheet' + (i + 1) + '.xml" ContentType="' + ct + 'worksheet+xml"/>'; }).join('') + '</Types>'],
            ['_rels/.rels', tete + '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="' + rel + '/officeDocument" Target="xl/workbook.xml"/></Relationships>'],
            ['xl/workbook.xml', tete + '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="' + rel + '"><sheets>' + feuilles.map(function (f, i) { return '<sheet name="' + xml(f.nom) + '" sheetId="' + (i + 1) + '" r:id="rId' + (i + 1) + '"/>'; }).join('') + '</sheets></workbook>'],
            ['xl/_rels/workbook.xml.rels', tete + '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">' + feuilles.map(function (_, i) { return '<Relationship Id="rId' + (i + 1) + '" Type="' + rel + '/worksheet" Target="worksheets/sheet' + (i + 1) + '.xml"/>'; }).join('') + '<Relationship Id="rIdS" Type="' + rel + '/styles" Target="styles.xml"/></Relationships>'],
            ['xl/styles.xml', STYLES],
        ].concat(feuilles.map(function (f, i) { return ['xl/worksheets/sheet' + (i + 1) + '.xml', feuilleXml(f)]; })));
    }
    function excel() {
        var f = lirePage();
        if (!f.length) { etat.textContent = 'Aucune donnée à exporter.'; return false; }
        telecharger(classeur(f), nomFichier('xlsx'));
    }

    // ── Boutons ────────────────────────────────────────────────────────────
    barre.addEventListener('click', async function (e) {
        var b = e.target.closest('[data-ex]'); if (!b) return;
        if (b.dataset.ex === 'imprimer') return window.print();
        var boutons = barre.querySelectorAll('button');
        boutons.forEach(function (x) { x.disabled = true; });
        etat.textContent = b.dataset.ex === 'pdf' ? 'Préparation du PDF…' : 'Préparation du fichier Excel…';
        try {
            await new Promise(function (ok) { setTimeout(ok, 30); });
            if ((await (b.dataset.ex === 'pdf' ? pdf() : excel())) !== false) etat.textContent = 'Fichier téléchargé.';
        } catch (err) {
            console.error('[Export]', err);
            etat.textContent = b.dataset.ex === 'pdf' ? 'Le PDF n’a pas pu être créé. Utilisez « Imprimer », puis « Enregistrer au format PDF ».' : 'Le fichier Excel n’a pas pu être créé.';
        }
        boutons.forEach(function (x) { x.disabled = false; });
    });
})();
