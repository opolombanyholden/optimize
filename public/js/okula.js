/**
 * OKULA — avatar vivant de l'assistant IA d'OptimiZe (SVG animé, charte OptimiZe : indigo → violet, lumières lavande et cyan).
 * Masque afro-futuriste original inspiré des arts gabonais (visage allongé et yeux clos souriants punu,
 * couronne kota, scarifications géométriques, disques d'oreilles à pendeloques), traversé de circuits lumineux.
 *
 *   <span data-okula></span>                → avatar animé (respire, cligne des yeux, circuits)
 *   <span data-okula="visage"></span>       → cadrage serré sur le visage (petites tailles)
 *   const o = Okula.creer(element, { cadrage: 'visage' });
 *   o.etat('repos' | 'ecoute' | 'reflexion' | 'parole');  o.niveau(0..1);  o.impulsion();  o.joie();
 */
(function () {
    let n = 0;

    // Sobriété : au repos, seuls des calques HTML bougent (respiration, couronne) — la carte graphique
    // les déplace sans redessiner le SVG. Les effets coûteux (circuits, disques, pendeloques, regard)
    // ne tournent que pendant l'écoute, la réflexion ou la parole. Petits avatars : figés.
    const STYLE = `
.okula { position:relative; display:block; width:100%; height:100%; }
.okula .ok-couche { position:absolute; inset:0; }
.okula .ok-c-halo { animation:ok-tour 60s linear infinite; will-change:transform; }
.okula .ok-c-tete { transform-origin:50% 66%; animation:ok-souffle 6s ease-in-out infinite; will-change:transform; }
.okula-svg { display:block; width:100%; height:100%; overflow:visible; }
.okula .ok-oeil { transform-box:fill-box; transform-origin:center; animation:ok-cligne 7s infinite; transition:stroke .3s; }
.okula .ok-disque { transform-box:fill-box; transform-origin:center; transform:scale(calc(1 + var(--niveau, 0) * .9)); }
.okula .ok-bouche-int { transform-box:fill-box; transform-origin:50% 0; transform:scaleY(var(--bouche, .18)); transition:transform .09s ease-out; }
.okula .ok-pendant-g { transform-origin:41px 129px; }
.okula .ok-pendant-d { transform-origin:159px 129px; }
.okula .ok-yeux { transition:transform .4s ease; }
@keyframes ok-tour { to { transform:rotate(360deg); } }
@keyframes ok-souffle { 50% { transform:translateY(-.8%) scale(1.012); } }
@keyframes ok-balance { from { transform:rotate(-7deg); } to { transform:rotate(7deg); } }
@keyframes ok-cligne { 0%, 94%, 100% { transform:scaleY(1); } 96% { transform:scaleY(.12); } }
@keyframes ok-flux { to { stroke-dashoffset:-52; } }
@keyframes ok-pulse { 50% { opacity:.5; } }
@keyframes ok-regard { 0%, 100% { transform:translateX(0); } 30% { transform:translateX(-3.2px) translateY(-1px); } 70% { transform:translateX(3.2px) translateY(-1px); } }
@keyframes ok-saut { 35% { transform:translateY(-3%) scale(1.035); } 70% { transform:translateY(.5%) scale(.995); } }
@keyframes ok-eclat { 50% { opacity:1; } }
/* En activité seulement */
.okula:is([data-etat="ecoute"], [data-etat="reflexion"], [data-etat="parole"]) .ok-flux { stroke-dasharray:3 10; animation:ok-flux 3.2s linear infinite; }
.okula:is([data-etat="ecoute"], [data-etat="reflexion"], [data-etat="parole"]) .ok-pendant-g { animation:ok-balance 1.7s ease-in-out infinite alternate; }
.okula:is([data-etat="ecoute"], [data-etat="reflexion"], [data-etat="parole"]) .ok-pendant-d { animation:ok-balance 1.7s ease-in-out infinite alternate-reverse; }
.okula[data-etat="ecoute"] .ok-oeil { stroke:#67E8F9; animation:none; transform:scaleY(1.25); }
.okula[data-etat="reflexion"] .ok-yeux { animation:ok-regard 2.2s ease-in-out infinite; }
.okula[data-etat="reflexion"] .ok-flux { animation-duration:.7s; stroke:#A5F3FC; }
.okula[data-etat="reflexion"] .ok-c-halo { animation-duration:7s; }
.okula[data-etat="reflexion"] .ok-diamant, .okula[data-etat="reflexion"] .ok-disque { animation:ok-pulse .8s ease-in-out infinite; }
.okula[data-etat="parole"] .ok-flux { animation-duration:1.3s; }
.okula.ok-joie .ok-c-tete { animation:ok-saut .65s ease-out 2; }
.okula.ok-joie .ok-joues { animation:ok-eclat .65s ease-in-out 2; }
/* Veille (inactivité) et petits avatars : immobiles */
.okula.ok-veille .ok-couche, .okula.ok-veille .ok-oeil { animation-play-state:paused; }
.okula.ok-fixe *, .okula.ok-fixe .ok-couche { animation:none !important; will-change:auto; }
@media (prefers-reduced-motion: reduce) { .okula *, .okula .ok-couche { animation:none !important; } }`;

    function injecterStyle() {
        if (document.getElementById('okulaStyle')) return;
        const s = document.createElement('style'); s.id = 'okulaStyle'; s.textContent = STYLE; document.head.appendChild(s);
    }

    function svg(p, cadrage) {
        const VISAGE = 'M100 34 C138 34 152 66 151 102 C150 136 130 164 100 171 C70 164 50 136 49 102 C48 66 62 34 100 34 Z';
        const vb = cadrage === 'visage' ? '30 26 140 140' : '0 0 200 200';
        const halo = `
<svg class="okula-svg" viewBox="${vb}" aria-hidden="true">
  <defs><linearGradient id="${p}h" x1="0" x2="1"><stop offset="0" stop-color="#818CF8"/><stop offset="1" stop-color="#C084FC"/></linearGradient></defs>
  <circle cx="100" cy="100" r="93" fill="none" stroke="url(#${p}h)" stroke-opacity=".45" stroke-width="1.2"/>
  <circle cx="100" cy="100" r="86" fill="none" stroke="url(#${p}h)" stroke-width="6" stroke-dasharray="9 4.5" opacity=".6"/>
  <circle cx="100" cy="100" r="78" fill="none" stroke="#67E8F9" stroke-opacity=".35" stroke-width="1" stroke-dasharray="2 14"/>
  <path d="M100 4 L106 15 L94 15 Z" fill="#C4B5FD" opacity=".9"/>
  <path d="M100 196 L94 185 L106 185 Z" fill="#818CF8" opacity=".6"/>
</svg>`;
        return `<div class="ok-couche ok-c-halo">${halo}</div><div class="ok-couche ok-c-tete">
<svg class="okula-svg" viewBox="${vb}" role="img" aria-label="OKULA, l'assistant IA d'OptimiZe">
  <defs>
    <linearGradient id="${p}v" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#6366F1"/><stop offset=".5" stop-color="#7C3AED"/><stop offset="1" stop-color="#4C1D95"/></linearGradient>
    <linearGradient id="${p}s" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#1E1B4B"/><stop offset="1" stop-color="#0F172A"/></linearGradient>
    <linearGradient id="${p}l" x1="0" x2="1"><stop offset="0" stop-color="#C4B5FD"/><stop offset=".55" stop-color="#F5F3FF"/><stop offset="1" stop-color="#67E8F9"/></linearGradient>
    <linearGradient id="${p}c" x1="0" x2="1"><stop offset="0" stop-color="#818CF8"/><stop offset="1" stop-color="#C084FC"/></linearGradient>
    <radialGradient id="${p}r" cx=".38" cy=".22" r=".75"><stop offset="0" stop-color="#fff" stop-opacity=".38"/><stop offset=".6" stop-color="#fff" stop-opacity="0"/></radialGradient>
    <radialGradient id="${p}j" cx=".5" cy=".5" r=".5"><stop offset="0" stop-color="#F0ABFC" stop-opacity=".55"/><stop offset="1" stop-color="#F0ABFC" stop-opacity="0"/></radialGradient>
    <filter id="${p}g" x="-60%" y="-60%" width="220%" height="220%"><feGaussianBlur stdDeviation="2" result="b"/><feMerge><feMergeNode in="b"/><feMergeNode in="SourceGraphic"/></feMerge></filter>
    <clipPath id="${p}k"><path d="${VISAGE}"/></clipPath>
  </defs>

  <g class="ok-tete">
    <!-- Col à chevrons -->
    <path d="M70 158 L130 158 L152 199 L48 199 Z" fill="url(#${p}s)" stroke="#4F46E5" stroke-width="1"/>
    <polyline points="58,182 72,172 86,182 100,172 114,182 128,172 142,182" fill="none" stroke="#7C3AED" stroke-width="2"/>
    <line class="ok-flux" x1="100" y1="164" x2="100" y2="199" stroke="#67E8F9" stroke-width="1.6"/>

    <!-- Ailettes latérales -->
    <path d="M58 70 L18 86 L22 94 L56 92 Z" fill="url(#${p}s)" stroke="#818CF8" stroke-width="1"/>
    <path d="M142 70 L182 86 L178 94 L144 92 Z" fill="url(#${p}s)" stroke="#818CF8" stroke-width="1"/>
    <path d="M26 88 L34 84 L42 88 L50 84" fill="none" stroke="#A78BFA" stroke-width="1.2"/>
    <path d="M174 88 L166 84 L158 88 L150 84" fill="none" stroke="#A78BFA" stroke-width="1.2"/>

    <!-- Disques d'oreilles et pendeloques -->
    <g>
      <g class="ok-pendant-g"><line x1="41" y1="129" x2="41" y2="152" stroke="#A78BFA" stroke-width="2"/><circle cx="41" cy="156" r="3.6" fill="#C4B5FD"/></g>
      <circle cx="41" cy="112" r="17" fill="url(#${p}s)" stroke="#818CF8" stroke-width="1.5"/>
      <circle cx="41" cy="112" r="11" fill="none" stroke="#A78BFA" stroke-width="2"/>
      <circle class="ok-disque" cx="41" cy="112" r="4.2" fill="#67E8F9" filter="url(#${p}g)"/>
    </g>
    <g>
      <g class="ok-pendant-d"><line x1="159" y1="129" x2="159" y2="152" stroke="#A78BFA" stroke-width="2"/><circle cx="159" cy="156" r="3.6" fill="#C4B5FD"/></g>
      <circle cx="159" cy="112" r="17" fill="url(#${p}s)" stroke="#818CF8" stroke-width="1.5"/>
      <circle cx="159" cy="112" r="11" fill="none" stroke="#A78BFA" stroke-width="2"/>
      <circle class="ok-disque" cx="159" cy="112" r="4.2" fill="#67E8F9" filter="url(#${p}g)"/>
    </g>

    <!-- Visage (inspiration punu) -->
    <path d="${VISAGE}" fill="url(#${p}v)"/>
    <g clip-path="url(#${p}k)">
      <path d="M49 104 C49 70 62 38 93 36 L86 104 L76 172 C60 152 49 132 49 104 Z" fill="url(#${p}s)" opacity=".5"/>
      <path d="M151 104 C151 70 138 38 107 36 L114 104 L124 172 C140 152 151 132 151 104 Z" fill="url(#${p}s)" opacity=".5"/>
      <ellipse cx="100" cy="88" rx="58" ry="60" fill="url(#${p}r)"/>
      <!-- Circuits -->
      <g fill="none" stroke="#67E8F9" stroke-width="1.15" opacity=".85">
        <path class="ok-flux" d="M56 116 L64 124 L64 148 L72 156"/>
        <path class="ok-flux" d="M144 116 L136 124 L136 148 L128 156"/>
        <path class="ok-flux" d="M78 44 L86 52 L86 62"/>
        <path class="ok-flux" d="M122 44 L114 52 L114 62"/>
      </g>
      <g fill="#A5F3FC"><circle cx="64" cy="148" r="1.6"/><circle cx="136" cy="148" r="1.6"/><circle cx="86" cy="62" r="1.5"/><circle cx="114" cy="62" r="1.5"/></g>
    </g>
    <path d="${VISAGE}" fill="none" stroke="#A78BFA" stroke-width="1.2" opacity=".7"/>

    <!-- Coiffe en croissant (bandeau gravé) -->
    <path d="M54 66 C62 24 138 24 146 66 L137 69 C128 38 72 38 63 69 Z" fill="url(#${p}s)" stroke="#818CF8" stroke-width="1.2"/>
    <path d="M60 64 C68 32 132 32 140 64" fill="none" stroke="#A78BFA" stroke-width="2.4" stroke-dasharray="5 4" opacity=".9"/>
    <path class="ok-flux" d="M66 58 C74 36 126 36 134 58" fill="none" stroke="#67E8F9" stroke-width="1"/>

    <!-- Crête frontale et motifs -->
    <path d="M95 36 L105 36 L103 94 L97 94 Z" fill="#312E81" opacity=".85"/>
    <path d="M100 50 L108 64 L92 64 Z" fill="none" stroke="#E9D5FF" stroke-width="1.6" filter="url(#${p}g)"/>
    <path class="ok-diamant" d="M100 70 L105 76 L100 82 L95 76 Z" fill="#67E8F9"/>

    <!-- Sourcils détendus -->
    <path d="M62 86 Q77 77 91 84" fill="none" stroke="#C4B5FD" stroke-width="2" stroke-linecap="round" opacity=".9"/>
    <path d="M138 86 Q123 77 109 84" fill="none" stroke="#C4B5FD" stroke-width="2" stroke-linecap="round" opacity=".9"/>

    <!-- Yeux clos souriants, lumineux -->
    <g class="ok-yeux" filter="url(#${p}g)">
      <path class="ok-oeil" d="M65 99 Q78 88 91 99" fill="none" stroke="url(#${p}l)" stroke-width="3.4" stroke-linecap="round"/>
      <path class="ok-oeil" d="M109 99 Q122 88 135 99" fill="none" stroke="url(#${p}l)" stroke-width="3.4" stroke-linecap="round"/>
    </g>
    <path d="M68 102 Q78 106 88 102" fill="none" stroke="#C4B5FD" stroke-width="1" opacity=".4"/>
    <path d="M112 102 Q122 106 132 102" fill="none" stroke="#C4B5FD" stroke-width="1" opacity=".4"/>

    <!-- Pommettes (joie) -->
    <g class="ok-joues" opacity=".55"><ellipse cx="70" cy="118" rx="11" ry="7" fill="url(#${p}j)"/><ellipse cx="130" cy="118" rx="11" ry="7" fill="url(#${p}j)"/></g>

    <!-- Scarifications -->
    <g stroke="#C4B5FD" stroke-width="1.6" stroke-linecap="round" opacity=".85">
      <line x1="69" y1="110" x2="69" y2="121"/><line x1="74" y1="110" x2="74" y2="123"/><line x1="79" y1="110" x2="79" y2="121"/>
      <line x1="121" y1="110" x2="121" y2="121"/><line x1="126" y1="110" x2="126" y2="123"/><line x1="131" y1="110" x2="131" y2="121"/>
    </g>

    <!-- Nez -->
    <path d="M100 94 L100 117 M92 120 Q100 126 108 120" fill="none" stroke="#DDD6FE" stroke-width="1.6" stroke-linecap="round" opacity=".85"/>

    <!-- Bouche souriante (s'ouvre quand OKULA parle) -->
    <ellipse class="ok-bouche-int" cx="100" cy="137" rx="12.5" ry="7" fill="#0F172A"/>
    <path d="M83 135 Q100 131 117 135" fill="none" stroke="#DDD6FE" stroke-width="1.4" stroke-linecap="round"/>
    <path d="M83 135 Q100 151 117 135" fill="none" stroke="url(#${p}l)" stroke-width="2.6" stroke-linecap="round" filter="url(#${p}g)"/>

    <!-- Menton -->
    <path d="M93 154 L107 154 L100 163 Z" fill="none" stroke="#A78BFA" stroke-width="1.4"/>
  </g>
</svg></div>`;
    }

    // Veille : après une minute sans activité, les avatars s'immobilisent ; ils repartent au moindre geste
    const vivants = new Set(); let minuteur = null;
    function reveiller() {
        vivants.forEach(r => r.classList.remove('ok-veille'));
        clearTimeout(minuteur);
        minuteur = setTimeout(() => vivants.forEach(r => { if (r.dataset.etat === 'repos') r.classList.add('ok-veille'); }), 60000);
    }
    ['pointermove', 'keydown', 'touchstart', 'wheel'].forEach(t => window.addEventListener(t, () => { if (!minuteur || [...vivants].some(r => r.classList.contains('ok-veille'))) reveiller(); }, { passive: true }));
    let dernierGeste = 0;
    window.addEventListener('pointermove', () => { const t = Date.now(); if (t - dernierGeste > 5000) { dernierGeste = t; reveiller(); } }, { passive: true });

    function creer(el, opts) {
        injecterStyle();
        opts = opts || {};
        const p = 'ok' + (++n) + '-';
        const cadrage = opts.cadrage || el.dataset.okula;
        const racine = document.createElement('div');
        racine.className = 'okula' + (cadrage === 'visage' || opts.fixe ? ' ok-fixe' : '');
        racine.dataset.etat = 'repos';
        racine.innerHTML = svg(p, cadrage);
        el.replaceChildren(racine);
        if (!racine.classList.contains('ok-fixe')) vivants.add(racine);
        let bouche = .18, cible = .18, boucle = null, parole = null;

        function animerBouche() {
            bouche += (cible - bouche) * .35; cible += (.18 - cible) * .12;
            racine.style.setProperty('--bouche', bouche.toFixed(3));
            boucle = Math.abs(bouche - .18) > .01 || parole ? requestAnimationFrame(animerBouche) : null;
        }
        function impulsion() { cible = .55 + Math.random() * .45; if (!boucle) boucle = requestAnimationFrame(animerBouche); }

        reveiller();
        return {
            element: racine,
            etat(e) {
                racine.dataset.etat = e;
                if (e !== 'repos') reveiller();
                clearInterval(parole); parole = null;
                // Parole : la bouche bouge aussi sans événements de mots (navigateurs qui n'en envoient pas)
                if (e === 'parole') parole = setInterval(() => { if (Math.random() < .7) impulsion(); }, 140);
                else { cible = .18; if (!boucle) boucle = requestAnimationFrame(animerBouche); }
                if (e !== 'ecoute') racine.style.setProperty('--niveau', 0);
            },
            niveau(v) { racine.style.setProperty('--niveau', Math.max(0, Math.min(1, v)).toFixed(2)); },
            impulsion,
            joie() { reveiller(); racine.classList.remove('ok-joie'); requestAnimationFrame(() => racine.classList.add('ok-joie')); setTimeout(() => racine.classList.remove('ok-joie'), 1400); },
        };
    }

    function init(racine) {
        (racine || document).querySelectorAll('[data-okula]:not([data-okula-pret])').forEach(el => { el.dataset.okulaPret = '1'; el._okula = creer(el); });
    }

    window.Okula = { creer, init };
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', () => init()); else init();
})();
