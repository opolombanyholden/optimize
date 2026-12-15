/**
 * Éditeur de texte enrichi (Jodit, licence MIT) : tout <textarea data-editeur="document|standard|compact|note">
 * devient un éditeur. Le textarea reste le champ du formulaire ; lire ou écrire sa propriété `value`
 * (modales remplies par script, réinitialisation) met l'éditeur à jour.
 *
 *   Editeur.init(racine)                 → active les champs d'une zone ajoutée après coup
 *   Editeur.de(textarea)                 → instance Jodit
 *   Editeur.lire(textarea)               → texte à l'instant présent (sans attendre la synchronisation)
 *   Editeur.versHtml(valeur)             → HTML sûr : texte simple et anciens contenus Quill convertis
 *   Editeur.imprimer(html, titre)        → impression A4 (ou PDF, depuis la fenêtre d'impression)
 */
(function () {
    'use strict';
    if (window.Editeur || !window.Jodit) return;

    var natif = Object.getOwnPropertyDescriptor(HTMLTextAreaElement.prototype, 'value');
    var instances = new WeakMap();
    var IMAGE_MAX = 1400, IMAGE_OCTETS = 300000;

    // ── Contenus : conversion et nettoyage (document inerte : rien ne s'exécute) ──
    function echapper(t) { return t.replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;'); }

    function versHtml(v) {
        v = String(v == null ? '' : v);
        if (!v.trim()) return '';
        if (!/<\/?[a-z][a-z0-9]*(\s[^<>]*)?\/?>/i.test(v)) {
            // Ancien texte simple : paragraphes et retours à la ligne conservés
            var t = new DOMParser().parseFromString('<textarea>' + v.replace(/</g, '&lt;') + '</textarea>', 'text/html').querySelector('textarea').value;
            return t.replace(/\r\n?/g, '\n').split(/\n{2,}/).map(function (p) { return '<p>' + echapper(p).replace(/\n/g, '<br>') + '</p>'; }).join('');
        }
        var doc = new DOMParser().parseFromString(v, 'text/html');
        doc.querySelectorAll('script,style,iframe,object,embed,form,input,button,select,svg,math,link,meta,base,.ql-ui').forEach(function (e) { e.remove(); });
        doc.querySelectorAll('*').forEach(function (e) {
            Array.from(e.attributes).forEach(function (a) {
                if (/^on/i.test(a.name) || (/^(href|src|xlink:href|action)$/i.test(a.name) && /^\s*(javascript|vbscript|data:(?!image\/))/i.test(a.value.replace(/[\u0000-\u0020]/g, '')))) e.removeAttribute(a.name);
            });
        });
        depuisQuill(doc);
        return doc.body.innerHTML;
    }

    /** Quill range les puces et les cases dans un <ol> : on rétablit de vraies listes. */
    function depuisQuill(doc) {
        doc.querySelectorAll('ol').forEach(function (ol) {
            if (!ol.querySelector(':scope > li[data-list]')) return;
            var courante = null, sorte = null;
            Array.from(ol.children).forEach(function (li) {
                var s = li.getAttribute('data-list') || 'ordered', balise = s === 'ordered' ? 'ol' : 'ul', cle = /checked/.test(s) ? 'cases' : s;
                if (cle !== sorte) { courante = doc.createElement(balise); ol.parentNode.insertBefore(courante, ol); sorte = cle; }
                if (cle !== 'cases') li.removeAttribute('data-list');
                var r = li.className.match(/ql-indent-(\d)/); if (r) li.style.marginLeft = (r[1] * 2) + 'em';
                courante.appendChild(li);
            });
            ol.remove();
        });
        doc.querySelectorAll('.ql-code-block-container').forEach(function (c) {
            var pre = doc.createElement('pre'); pre.textContent = Array.from(c.children).map(function (l) { return l.textContent; }).join('\n'); c.replaceWith(pre);
        });
        doc.querySelectorAll('[class*="ql-"]').forEach(function (e) {
            var a = e.className.match(/ql-align-(center|right|justify)/); if (a) e.style.textAlign = a[1];
            var i = e.className.match(/ql-indent-(\d)/); if (i && e.tagName !== 'LI') e.style.marginLeft = (i[1] * 2) + 'em';
            Array.from(e.classList).forEach(function (c) { if (c.indexOf('ql-') === 0) e.classList.remove(c); });
            if (!e.className) e.removeAttribute('class');
        });
    }

    function estVide(html) {
        return !/<(img|table|hr)\b/i.test(html) && !html.replace(/<[^>]*>/g, '').replace(/&nbsp;|[\s\u00A0\u200B\uFEFF]/g, '');
    }

    // ── Impression ──
    function imprimer(html, titre) {
        var f = document.createElement('iframe');
        f.setAttribute('sandbox', 'allow-same-origin allow-modals');
        f.style.cssText = 'position:fixed;right:0;bottom:0;width:0;height:0;border:0;';
        f.srcdoc = '<!doctype html><html lang="fr"><head><meta charset="utf-8"><title>' + echapper(titre || 'Document') + '</title><style>'
            + '@page{size:A4;margin:20mm}body{font:11pt/1.5 Inter,Arial,sans-serif;color:#000;margin:0;overflow-wrap:anywhere}img{max-width:100%;height:auto}table{border-collapse:collapse;max-width:100%}td,th{padding:4px 8px;vertical-align:top}tr,img{page-break-inside:avoid}'
            + 'h1,h2,h3{page-break-after:avoid}blockquote{border-left:3px solid #CBD5E1;margin-left:0;padding-left:1em}hr[style*="page-break"]{border:0;margin:0;visibility:hidden}'
            + 'li[data-list="checked"],li[data-list="unchecked"]{list-style:none;position:relative}li[data-list="unchecked"]::before,li[data-list="checked"]::before{content:"☐";position:absolute;left:-1.35em}li[data-list="checked"]::before{content:"☑"}'
            + '</style></head><body>' + versHtml(html) + '</body></html>';
        f.onload = function () {
            var fermer = function () { setTimeout(function () { f.remove(); }, 500); };
            f.contentWindow.addEventListener('afterprint', fermer);
            // Nom proposé pour le PDF : titre de la page pendant l'impression
            var avant = document.title; if (titre) document.title = titre;
            f.contentWindow.focus(); f.contentWindow.print();
            document.title = avant;
        };
        document.body.appendChild(f);
    }

    // ── Boutons propres à l'application ──
    var ICONES = {
        cases: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="4" width="6" height="6" rx="1"/><path d="M4.5 7l1.3 1.3L8.5 5.5M13 7h8M13 17h8"/><rect x="3" y="14" width="6" height="6" rx="1"/></svg>',
        page: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M6 9V3h12v6M6 15v6h12v-6"/><path d="M2 12h20" stroke-dasharray="3 2"/></svg>',
        plus: '<svg viewBox="0 0 24 24" fill="currentColor"><circle cx="5" cy="12" r="2"/><circle cx="12" cy="12" r="2"/><circle cx="19" cy="12" r="2"/></svg>'
    };
    Jodit.modules.Icon.set('ed-cases', ICONES.cases);
    Jodit.modules.Icon.set('ed-page', ICONES.page);
    Jodit.modules.Icon.set('ed-plus', ICONES.plus);

    function lignesChoisies(ed) {
        var s = ed.s.sel; if (!s || !s.rangeCount) return [];
        var r = s.getRangeAt(0);
        return Array.from(ed.editor.querySelectorAll('li')).filter(function (li) { return r.intersectsNode(li) && !li.querySelector('li'); });
    }
    function cases(ed) {
        var lis = lignesChoisies(ed);
        if (lis.length && lis.every(function (li) { return li.hasAttribute('data-list'); })) {
            lis.forEach(function (li) { li.removeAttribute('data-list'); });
        } else {
            if (!lis.length || lis.some(function (li) { return li.parentNode.tagName !== 'UL'; })) { ed.execCommand('insertUnorderedList'); lis = lignesChoisies(ed); }
            lis.forEach(function (li) { if (!li.hasAttribute('data-list')) li.setAttribute('data-list', 'unchecked'); });
        }
        ed.synchronizeValues();
    }

    var bCases = { name: 'cases', icon: 'ed-cases', tooltip: 'Cases à cocher', exec: cases };
    var bPage = { name: 'sautPage', icon: 'ed-page', tooltip: 'Saut de page', exec: function (ed) { ed.s.insertHTML('<hr style="page-break-after: always;"><p><br></p>'); } };
    var bImprimer = { name: 'imprimer', icon: 'print', tooltip: 'Imprimer ou enregistrer en PDF', exec: function (ed) { imprimer(ed.value, titreDe(ed)); } };
    var bPlus = { name: 'plusOutils', icon: 'ed-plus', tooltip: 'Plus d\'outils', exec: function (ed) { ed.container.classList.toggle('ed-deplie'); } };

    function titreDe(ed) {
        var ta = ed.element, form = ta.form;
        var champ = form && form.querySelector('[name="objet"],[name="titre"],[name="title"],[name="nom"]');
        return ta.dataset.titre || (champ && champ.value) || 'Document';
    }

    var COMPLETE = ['undo', 'redo', '|', 'paragraph', 'font', 'fontsize', '|', 'bold', 'italic', 'underline', 'strikethrough', 'superscript', 'subscript', 'brush', '|',
        'left', 'center', 'right', 'justify', '|', 'ul', 'ol', bCases, 'outdent', 'indent', 'lineHeight', '|', 'table', 'image', 'link', 'symbols', 'hr', bPage, '|',
        'find', 'copyformat', 'eraser', '|', bImprimer, 'fullsize'];
    var PREMIERS = ['bold', 'italic', 'underline', 'brush', 'ul', 'ol', 'link', 'table', 'plusOutils'];
    var PREMIERS_NOTE = ['paragraph', 'bold', 'italic', 'underline', 'brush', 'ul', 'cases', 'table', 'link', 'fullsize', 'plusOutils'];
    function premiers(type) { return type === 'note' ? PREMIERS_NOTE : PREMIERS; }

    function reglages(ta) {
        var type = ta.dataset.editeur, doc = type === 'document', compact = type === 'compact', note = type === 'note';
        var boutons = COMPLETE;
        if (compact || note) {
            // Les outils courants d'abord, puis « … » qui déplie tous les autres
            var nom = function (b) { return typeof b === 'string' ? b : b.name; };
            var P = premiers(type);
            boutons = P.map(function (n) { return n === 'plusOutils' ? bPlus : (n === 'cases' ? bCases : n); })
                .concat(COMPLETE.filter(function (b) { return nom(b) !== '|' && P.indexOf(nom(b)) < 0 && (note || ['sautPage', 'imprimer'].indexOf(nom(b)) < 0); }));
        }
        return {
            language: 'fr', hidePoweredByJodit: true, spellcheck: true, theme: 'default',
            placeholder: ta.getAttribute('placeholder') || '',
            buttons: boutons, toolbarAdaptive: false, toolbarSticky: false, toolbarButtonSize: 'middle',
            height: doc ? Math.max(420, Math.round(window.innerHeight * 0.72)) : 'auto',
            minHeight: doc ? 420 : (compact ? 130 : (note ? 300 : 260)),
            maxHeight: doc || note ? 'auto' : (compact ? 420 : 640),
            allowResizeY: !note,
            showCharsCounter: false, showWordsCounter: !compact, showXPathInStatusbar: false, statusbar: !compact && !note,
            // Dans une modale Bootstrap, les menus doivent en faire partie (sinon elle reprend le focus)
            popupRoot: ta.closest('.modal') || null,
            askBeforePasteHTML: false, askBeforePasteFromWord: false, processPasteFromWord: true, defaultActionOnPasteFromWord: 'insert_as_html',
            uploader: { insertImageAsBase64URI: true, imagesExtensions: ['jpg', 'jpeg', 'png', 'gif', 'webp'] },
            imageProcessor: { replaceDataURIToBlobIdInView: false },
            disablePlugins: ['ai-assistant', 'speech-recognize', 'video', 'media', 'iframe', 'source', 'about', 'powered-by-jodit', 'file', 'add-new-line'],
            controls: {
                font: { list: Jodit.atom({ '': 'Par défaut', 'Arial, Helvetica, sans-serif': 'Arial', 'Calibri, Carlito, sans-serif': 'Calibri', 'Cambria, Georgia, serif': 'Cambria', 'Georgia, serif': 'Georgia',
                    "'Times New Roman', Times, serif": 'Times New Roman', 'Verdana, Geneva, sans-serif': 'Verdana', "'Courier New', Courier, monospace": 'Courier New' }) },
                fontsize: { list: Jodit.atom([8, 9, 10, 11, 12, 14, 16, 18, 20, 24, 28, 36, 48]) },
                paragraph: { list: Jodit.atom({ p: 'Texte normal', h1: 'Titre 1', h2: 'Titre 2', h3: 'Titre 3', h4: 'Titre 4', blockquote: 'Citation', pre: 'Code' }) }
            },
            defaultFontSizePoints: 'pt',
            // Bordures portées par le tableau lui-même : visibles aussi à l'impression et dans les fiches
            createAttributes: { table: { style: 'border-collapse: collapse; width: 100%;' }, td: { style: 'border: 1px solid #94A3B8; padding: 4px 8px;' } }
        };
    }

    // ── Images : réduites dans le navigateur (elles sont enregistrées avec le texte) ──
    function reduireImages(ed) {
        ed.editor.querySelectorAll('img[src^="data:image/"]:not([data-ed-vue])').forEach(function (img) {
            img.setAttribute('data-ed-vue', '1');
            var traiter = function () {
                var max = Math.max(img.naturalWidth, img.naturalHeight);
                if (!max || /^data:image\/gif/.test(img.src) || (max <= IMAGE_MAX && img.src.length < IMAGE_OCTETS)) return;
                var k = Math.min(1, IMAGE_MAX / max), c = document.createElement('canvas');
                c.width = Math.round(img.naturalWidth * k); c.height = Math.round(img.naturalHeight * k);
                var x = c.getContext('2d'); x.fillStyle = '#fff'; x.fillRect(0, 0, c.width, c.height); x.drawImage(img, 0, 0, c.width, c.height);
                var reduit = c.toDataURL('image/jpeg', 0.85);
                if (reduit.length < img.src.length) { img.src = reduit; ed.synchronizeValues(); }
            };
            img.complete && img.naturalWidth ? traiter() : img.addEventListener('load', traiter, { once: true });
        });
    }
    /** Après un collage depuis Word : images locales (illisibles) retirées, bordures des tableaux rétablies. */
    function finirCollage(ed) {
        var modifie = false;
        ed.editor.querySelectorAll('img[src^="file:"], img[src^="cid:"], img[src^="webkit-fake-url:"]').forEach(function (i) { i.remove(); modifie = true; });
        ed.editor.querySelectorAll('table[border]').forEach(function (t) {
            if (parseInt(t.getAttribute('border'), 10) > 0) t.querySelectorAll('td,th').forEach(function (c) { if (!c.style.borderTopStyle) c.style.border = '1px solid #94A3B8'; });
            t.removeAttribute('border'); t.style.borderCollapse = 'collapse'; modifie = true;
        });
        if (modifie) ed.synchronizeValues();
    }
    function propre(html) { return estVide(html) ? '' : html.replace(/ data-ed-vue="1"/g, ''); }

    // ── Activation ──
    function activer(ta) {
        if (instances.has(ta)) return instances.get(ta);
        var depart = versHtml(natif.get.call(ta)), requis = ta.required;
        ta.required = false;   // champ masqué : le navigateur ne pourrait pas afficher son message
        natif.set.call(ta, depart);
        var ed = Jodit.make(ta, reglages(ta));
        instances.set(ta, ed);
        ed.container.classList.add('ed-cadre', 'ed-' + ta.dataset.editeur);
        if (ta.classList.contains('is-invalid')) ed.container.classList.add('ed-erreur');
        var etiquette = ta.id && document.querySelector('label[for="' + ta.id + '"]') || (ta.parentNode.querySelector && ta.parentNode.querySelector('label'));
        ed.editor.setAttribute('role', 'textbox'); ed.editor.setAttribute('aria-multiline', 'true');
        ed.editor.setAttribute('aria-label', etiquette ? etiquette.textContent.replace('*', '').trim() : 'Texte');
        if (ta.dataset.editeur === 'compact' || ta.dataset.editeur === 'note') {
            var P = premiers(ta.dataset.editeur);
            ed.container.querySelectorAll('.jodit-toolbar-button').forEach(function (b) {
                var n = (b.className.match(/jodit-toolbar-button_([a-zA-Z]+)/g) || []).map(function (c) { return c.split('_')[1]; });
                if (!n.some(function (x) { return P.indexOf(x) >= 0; })) b.classList.add('jodit-toolbar-button_secondaire');
            });
        }

        function ecrire() { natif.set.call(ta, propre(ed.value)); }
        ed.events.on('afterPaste', function () { setTimeout(function () { finirCollage(ed); }, 0); });
        ed.events.on('change', function () { ecrire(); reduireImages(ed); if (natif.get.call(ta)) ed.container.classList.remove('ed-erreur'); });

        // ta.value = '…' (scripts des modales) → éditeur
        Object.defineProperty(ta, 'value', {
            configurable: true,
            get: function () { return natif.get.call(ta); },   // Jodit compare cette valeur à la sienne pour signaler un changement
            set: function (v) {
                v = String(v == null ? '' : v);
                if (v === ed.value) { natif.set.call(ta, propre(v)); return; }   // synchronisation interne de Jodit
                ed.value = versHtml(v); ecrire();
            }
        });

        // Case à cocher : clic sur la case
        ed.editor.addEventListener('click', function (e) {
            var li = e.target.closest && e.target.closest('li[data-list]');
            if (!li || ed.o.readonly || e.clientX >= li.getBoundingClientRect().left) return;
            li.setAttribute('data-list', li.getAttribute('data-list') === 'checked' ? 'unchecked' : 'checked');
            ed.synchronizeValues();
        });
        // Entrée dans une liste à cocher : la ligne suivante est une case vide
        ed.editor.addEventListener('keydown', function (e) {
            if (e.key !== 'Enter' || e.shiftKey) return;
            var s = ed.s.sel, n = s && s.anchorNode, li = n && (n.nodeType === 1 ? n : n.parentNode).closest('li[data-list]');
            if (!li) return;
            setTimeout(function () { var x = li.nextElementSibling; if (x && x.tagName === 'LI' && (!x.hasAttribute('data-list') || !x.textContent.trim())) { x.setAttribute('data-list', 'unchecked'); ed.synchronizeValues(); } }, 0);
        });

        if (ta.form) {
            ta.form.addEventListener('submit', function (e) {
                ecrire();
                if (requis && !natif.get.call(ta) && !ta.closest('.d-none')) {
                    e.preventDefault(); e.stopImmediatePropagation();
                    ed.container.classList.add('ed-erreur'); ed.container.scrollIntoView({ block: 'center' }); ed.s.focus();
                    ed.message.error('Ce champ est obligatoire.', 3000);
                }
            }, true);
            ta.form.addEventListener('reset', function () { setTimeout(function () { ed.value = versHtml(ta.defaultValue); ecrire(); }, 0); });
        }
        ecrire();
        return ed;
    }

    function init(racine) { (racine || document).querySelectorAll('textarea[data-editeur]').forEach(activer); }

    window.Editeur = { init: init, activer: activer, de: function (ta) { return instances.get(ta); },
        // Texte à l'instant présent (le champ, lui, suit la frappe avec un léger délai)
        lire: function (ta) { var ed = instances.get(ta); return ed ? propre(ed.value) : ta.value; }, versHtml: versHtml, estVide: estVide, imprimer: imprimer };
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', function () { init(); }); else init();
})();
