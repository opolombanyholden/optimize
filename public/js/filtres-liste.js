/* Filtres avancés des listes (resources/views/_partials/filtres.blade.php). */
(function () {
    'use strict';
    const el = (balise, attrs, ...enfants) => {
        const e = document.createElement(balise);
        for (const [k, v] of Object.entries(attrs || {})) k in e && k !== 'list' ? e[k] = v : e.setAttribute(k, v);
        e.append(...enfants);
        return e;
    };

    function monter(zone) {
        const cfg = JSON.parse(zone.querySelector('[data-fl-config]').textContent);
        const panneau = zone.querySelector('.fl-panneau'), ouvrir = zone.querySelector('[data-fl-ouvrir]');
        const form = zone.querySelector('[data-fl-saisie]'), lignes = form.querySelector('.fl-lignes'), ajout = form.querySelector('.fl-ajout');

        const basculer = oui => { panneau.hidden = !oui; ouvrir.setAttribute('aria-expanded', oui); };
        ouvrir.addEventListener('click', () => {
            basculer(panneau.hidden);
            if (!panneau.hidden && !lignes.children.length) for (const cle of Object.keys(cfg.champs).slice(0, 1).concat(['entite', 'equipe'])) if (cfg.champs[cle]) ligne(cle);
        });

        function valeurs(cle, champ, op, v) {
            if (cfg.sansValeur.includes(op)) return [];
            const nom = `f[${cle}][v][]`;
            if (champ.type === 'date') {
                const d = i => el('input', { type: 'date', name: nom, value: v[i] || '', className: 'form-control form-control-sm', 'aria-label': champ.libelle });
                return [el('div', { className: 'fl-dates' }, ...(op === 'entre' ? [d(0), 'et', d(1)] : [d(0)]))];
            }
            const s = el('select', { name: nom, multiple: true, 'data-natif': '', 'aria-label': champ.libelle });
            for (const [val, lib] of cfg.sources[champ.source] || []) s.append(new Option(lib, val, false, v.includes(val)));
            return [s];
        }

        function ligne(cle, f) {
            const champ = cfg.champs[cle];
            if (!champ || lignes.querySelector(`[data-champ="${cle}"]`)) return;
            const op = el('select', { name: `f[${cle}][o]`, className: 'form-select form-select-sm fl-op', 'data-natif': '', 'aria-label': champ.libelle + ' : condition' });
            for (const [k, lib] of Object.entries(champ.ops)) op.append(new Option(lib, k, false, f && f.o === k));
            const val = el('div', { className: 'fl-val' });
            const rendre = v => {
                val.querySelectorAll('select').forEach(s => s.tomselect && s.tomselect.destroy());
                val.replaceChildren(...valeurs(cle, champ, op.value, v));
                val.querySelectorAll('select').forEach(s => window.TomSelect && new window.TomSelect(s, {
                    maxOptions: null, plugins: ['remove_button'], placeholder: 'Choisir…', hidePlaceholder: true,
                    render: { no_results: () => '<div class="no-results">Aucun résultat</div>' },
                }));
            };
            op.addEventListener('change', () => {
                const choisis = [...val.querySelectorAll('select, input[type=date]')].flatMap(x => x.multiple ? [...x.selectedOptions].map(o => o.value) : [x.value]);
                rendre(choisis);
            });
            const oter = el('button', { type: 'button', className: 'btn btn-sm btn-link text-danger fl-oter', 'aria-label': 'Retirer le filtre ' + champ.libelle });
            oter.innerHTML = '<i class="fas fa-xmark"></i>';
            const l = el('div', { className: 'fl-ligne', 'data-champ': cle }, el('div', { className: 'fl-ligne-lib' }, champ.libelle), op, val, oter);
            oter.addEventListener('click', () => { val.querySelectorAll('select').forEach(s => s.tomselect && s.tomselect.destroy()); l.remove(); proposer(); });
            lignes.append(l);
            rendre((f && f.v) || []);
            proposer();
        }

        function proposer() {
            ajout.replaceChildren(new Option('+ Ajouter un filtre…', ''));
            for (const [cle, c] of Object.entries(cfg.champs)) if (!lignes.querySelector(`[data-champ="${cle}"]`)) ajout.append(new Option(c.libelle, cle));
        }
        ajout.addEventListener('change', () => { if (ajout.value) ligne(ajout.value); ajout.value = ''; });
        // Lignes sans valeur : retirées de l'adresse
        form.addEventListener('submit', () => lignes.querySelectorAll('.fl-ligne').forEach(l => {
            const op = l.querySelector('.fl-op');
            const rempli = cfg.sansValeur.includes(op.value) || [...l.querySelectorAll('.fl-val select, .fl-val input[type=date]')].some(x => x.multiple ? x.selectedOptions.length : x.value);
            if (!rempli) l.querySelectorAll('select, input').forEach(x => x.disabled = true);
        }));

        for (const [cle, f] of Object.entries(cfg.demandes)) ligne(cle, f);
        proposer();

        // Les formulaires de recherche de la page gardent les filtres avancés et le tri en cours
        const courant = [...new URLSearchParams(location.search)].filter(([k]) => /^(f\[|ftri$|fsens$)/.test(k));
        document.querySelectorAll('form').forEach(f => {
            if (f.method !== 'get' || f.hasAttribute('data-fl-form') || f.closest('header, nav, aside, .modal')) return;
            if (new URL(f.action || location.href, location.href).pathname !== location.pathname) return;
            courant.forEach(([k, v]) => f.append(el('input', { type: 'hidden', name: k, value: v })));
        });
    }
    document.querySelectorAll('[data-filtres]').forEach(monter);
})();
