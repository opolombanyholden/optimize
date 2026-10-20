/*
 * Listes déroulantes modernes partout : tout <select> de plus de 3 valeurs devient une liste
 * avec recherche (Tom Select), sans modifier les formulaires.
 *  - exclusion : attribut data-natif sur le <select>, ou liste déjà transformée par la page
 *  - fenêtres modales : transformées à l'ouverture (après l'initialisation propre à la page)
 *  - lignes ajoutées dynamiquement : transformées à leur apparition
 *  - contenu recalculé par un script (listes en cascade), activation / désactivation, valeur changée
 *    par un script avec un évènement « change » : la liste moderne suit
 *  - si une page crée ensuite son propre Tom Select sur la même liste, la version automatique s'efface
 */
(function () {
    'use strict';
    const MIN_VALEURS = 4;   // « plus de 3 valeurs »
    if (!window.TomSelect) return;

    // ── Garde : une page qui initialise elle-même la liste remplace la version automatique ──
    function garder() {
        const Base = window.TomSelect;
        if (!Base || Base.__garde) return;
        class TomSelectGarde extends Base {
            constructor(el, reglages) {
                const e = typeof el === 'string' ? document.querySelector(el) : el;
                if (e && e.tomselect && e.tomselect.__auto) e.tomselect.destroy();
                super(e || el, reglages);
            }
        }
        TomSelectGarde.__garde = true;
        TomSelectGarde.__base = Base;
        window.TomSelect = TomSelectGarde;
    }
    garder();
    // Les pages qui rechargent la bibliothèque remplacent window.TomSelect : on remet la garde
    document.addEventListener('DOMContentLoaded', garder);

    const valeurs = s => [...s.options].filter(o => o.value !== '').length;
    const eligible = s => s.tagName === 'SELECT' && !s.tomselect && !s.hasAttribute('data-natif') && !s.classList.contains('tomselected')
        && !(s.size > 1 && !s.multiple) && !s.closest('template, .ts-wrapper, [data-natif], .ql-toolbar') && !/(^|\s)ql-/.test(s.className)   // listes internes de l'éditeur Quill (couleurs…)
        && valeurs(s) >= MIN_VALEURS;

    function ameliorer(s) {
        if (!eligible(s)) return;
        garder();
        const vide = [...s.options].find(o => o.value === '');
        const modale = s.closest('.modal');
        const reglages = {
            maxOptions: null,
            // L'option vide (« — Choisir — ») sert de texte d'invite ; une croix permet de vider un champ facultatif
            allowEmptyOption: false,
            placeholder: vide ? vide.textContent.trim() : (s.getAttribute('placeholder') || 'Rechercher…'),
            hidePlaceholder: s.multiple,
            plugins: s.multiple ? ['remove_button'] : (vide && !s.required ? ['clear_button'] : []),
            // Dans une modale à contenu défilant, la liste s'affiche par-dessus (sinon elle serait coupée)
            dropdownParent: modale && modale.querySelector('.modal-dialog-scrollable') ? 'body' : null,
            render: { no_results: () => '<div class="no-results">Aucun résultat</div>' },
            onInitialize() { this.__auto = true; },
        };
        let ts;
        try { ts = new window.TomSelect(s, reglages); } catch (e) { return; }
        ts.__auto = true;
        suivre(s, ts);
    }

    // La liste moderne suit les changements faits par les scripts de la page sur le <select> d'origine
    // Empreinte des options (valeur + libellé) : Tom Select retouche lui-même le <select> quand on choisit,
    // seul un vrai changement de contenu (liste en cascade) déclenche une resynchronisation
    const empreinte = s => [...s.options].map(o => o.value + '\u0001' + o.textContent).sort().join('\u0002');

    function suivre(s, ts) {
        let attente = null, connue = empreinte(s);
        new MutationObserver(function (mutations) {
            if (!s.tomselect || s.tomselect !== ts) return;
            // (Tom Select réécrit lui-même l'attribut : on n'agit que si l'état diffère, sinon boucle sans fin)
            if (mutations.some(m => m.type === 'attributes' && m.attributeName === 'disabled')) {
                if (s.disabled && !ts.isDisabled) ts.disable();
                else if (!s.disabled && ts.isDisabled) ts.enable();
            }
            if (mutations.some(m => m.type === 'childList')) {
                clearTimeout(attente);
                attente = setTimeout(function () {
                    if (s.tomselect !== ts || empreinte(s) === connue) return;
                    connue = empreinte(s);
                    ts.clearOptions(); ts.sync();
                }, 0);
            }
        }).observe(s, { childList: true, subtree: true, attributes: true, attributeFilter: ['disabled'] });
        s.addEventListener('change', function () {
            if (s.tomselect !== ts) return;
            const attendu = s.multiple ? [...s.selectedOptions].map(o => o.value) : s.value;
            const actuel = ts.getValue();
            if (JSON.stringify(attendu) !== JSON.stringify(actuel)) ts.setValue(attendu, true);
        });
    }

    function parcourir(racine) {
        (racine.querySelectorAll ? racine : document).querySelectorAll('select').forEach(function (s) {
            if (s.closest('.modal') && !s.closest('.modal.show')) return;   // à l'ouverture de la modale
            ameliorer(s);
        });
    }

    window.addEventListener('load', function () {
        setTimeout(function () {
            parcourir(document);
            // Lignes et blocs ajoutés ensuite
            let file = new Set(), minuteur = null;
            new MutationObserver(function (mutations) {
                mutations.forEach(function (m) {
                    // Liste remplie après coup par un script (ex. lignes budgétaires après le choix de l'exercice)
                    if (m.target.tagName === 'SELECT' && !m.target.tomselect) file.add(m.target);
                    m.addedNodes.forEach(n => {
                        if (n.nodeType !== 1 || n.closest('.ts-wrapper, .ts-dropdown')) return;
                        if (n.tagName === 'SELECT' || n.querySelector('select')) file.add(n);
                    });
                });
                if (!file.size) return;
                clearTimeout(minuteur);
                minuteur = setTimeout(function () {
                    const f = file; file = new Set();
                    f.forEach(n => { if (!n.isConnected || (n.closest('.modal') && !n.closest('.modal.show'))) return; n.tagName === 'SELECT' ? ameliorer(n) : parcourir(n); });
                }, 60);
            }).observe(document.body, { childList: true, subtree: true });
        }, 0);
    });

    // Modales : après l'initialisation propre à la page (évènement traité avant celui-ci)
    document.addEventListener('shown.bs.modal', e => setTimeout(() => parcourir(e.target), 30));

    window.ListesAuto = { ameliorer, parcourir };
})();
