/**
 * Aura animée d'OKULA, l'assistant IA d'OptimiZe (mode IA) : sphère de lumières colorées qui tournent et se mélangent.
 *   const orbe = OptimizeOrbe(canvas);
 *   orbe.etat('repos' | 'ecoute' | 'reflexion' | 'parole');
 *   orbe.niveau(0..1)   // volume du micro pendant l'écoute
 *   orbe.impulsion()    // à-coup pendant la parole (mot prononcé)
 */
(function () {
    // Charte OptimiZe : indigo, violet, lavande, cyan
    const COULEURS = [
        [79, 70, 229],    // indigo
        [124, 58, 237],   // violet
        [192, 132, 252],  // lavande
        [34, 211, 238],   // cyan
        [99, 102, 241],   // indigo clair
    ];
    const CIBLES = { repos: 0.2, ecoute: 0.35, reflexion: 0.8, parole: 0.45 };

    window.OptimizeOrbe = function (canvas) {
        const ctx = canvas.getContext('2d');
        const reduit = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
        const blobs = COULEURS.map((c, i) => ({
            c, p1: i * 1.7, p2: i * 2.3 + 1, s1: 0.6 + i * 0.17, s2: 0.5 + ((i * 7) % 5) * 0.13, s3: 0.9 + i * 0.21,
        }));
        let etat = 'repos', energie = 0.2, niveau = 0, flutter = 0, t = Math.random() * 100, avant = performance.now();

        function taille() {
            const r = canvas.getBoundingClientRect(), d = Math.min(window.devicePixelRatio || 1, 1.25);   // halo flou : pleine résolution inutile
            const w = Math.max(1, Math.round(r.width * d)), h = Math.max(1, Math.round(r.height * d));
            if (canvas.width !== w || canvas.height !== h) { canvas.width = w; canvas.height = h; }
        }

        // Sobriété : 15 images/s au repos, 30 en activité, arrêt complet une fois le repos stabilisé
        let enCours = false, calmeDepuis = 0, derniere = 0;
        function relancer() { if (!enCours) { enCours = true; avant = performance.now(); calmeDepuis = 0; requestAnimationFrame(dessiner); } }
        function dessiner(now) {
            const pas = etat === 'repos' ? 1000 / 15 : 1000 / 30;
            if (now - derniere < pas - 2) { requestAnimationFrame(dessiner); return; }
            derniere = now;
            const dt = Math.min(0.1, (now - avant) / 1000); avant = now;
            taille();
            let cible = CIBLES[etat];
            if (etat === 'ecoute') cible += niveau * 1.4;
            if (etat === 'reflexion') cible += Math.sin(now / 260) * 0.12;
            if (etat === 'parole') cible += flutter;
            flutter *= 0.9; niveau *= 0.92;
            energie += (Math.min(1.3, cible) - energie) * 0.08;
            t += dt * (reduit ? 0.15 : 0.35 + energie * 2.4);

            const W = canvas.width, H = canvas.height, cx = W / 2, cy = H / 2;
            const R = Math.min(W, H) * 0.36 * (0.94 + Math.sin(t * 0.9) * 0.025 + energie * 0.07);
            ctx.clearRect(0, 0, W, H);

            // Halo
            const halo = ctx.createRadialGradient(cx, cy, R * 0.7, cx, cy, Math.min(W, H) / 2);
            halo.addColorStop(0, `rgba(124, 58, 237, ${0.30 + energie * 0.32})`);
            halo.addColorStop(0.5, `rgba(34, 211, 238, ${0.07 + energie * 0.12})`);
            halo.addColorStop(1, 'rgba(79, 70, 229, 0)');
            ctx.fillStyle = halo; ctx.fillRect(0, 0, W, H);

            // Sphère
            ctx.save();
            ctx.beginPath(); ctx.arc(cx, cy, R, 0, Math.PI * 2); ctx.clip();
            const fond = ctx.createRadialGradient(cx, cy - R * 0.2, R * 0.1, cx, cy, R);
            fond.addColorStop(0, '#1b1640'); fond.addColorStop(1, '#070a18');
            ctx.fillStyle = fond; ctx.fillRect(cx - R, cy - R, R * 2, R * 2);
            ctx.globalCompositeOperation = 'lighter';
            const ampl = 0.32 + energie * 0.3;
            blobs.forEach(function (b) {
                const x = cx + R * ampl * Math.sin(t * b.s1 + b.p1) + R * 0.12 * Math.sin(t * b.s3 * 1.7);
                const y = cy + R * ampl * Math.cos(t * b.s2 + b.p2);
                const r = R * (0.5 + 0.18 * Math.sin(t * b.s3 + b.p1)) * (1 + energie * 0.25);
                const g = ctx.createRadialGradient(x, y, 0, x, y, r);
                const a = 0.62 + energie * 0.3;
                g.addColorStop(0, `rgba(${b.c[0]}, ${b.c[1]}, ${b.c[2]}, ${a})`);
                g.addColorStop(0.55, `rgba(${b.c[0]}, ${b.c[1]}, ${b.c[2]}, ${a * 0.35})`);
                g.addColorStop(1, `rgba(${b.c[0]}, ${b.c[1]}, ${b.c[2]}, 0)`);
                ctx.fillStyle = g; ctx.beginPath(); ctx.arc(x, y, r, 0, Math.PI * 2); ctx.fill();
            });
            // Cœur lumineux pendant la réflexion
            const coeur = ctx.createRadialGradient(cx, cy, 0, cx, cy, R * 0.55);
            coeur.addColorStop(0, `rgba(255, 255, 255, ${0.05 + Math.max(0, energie - 0.3) * 0.35})`);
            coeur.addColorStop(1, 'rgba(255, 255, 255, 0)');
            ctx.fillStyle = coeur; ctx.fillRect(cx - R, cy - R, R * 2, R * 2);
            ctx.restore();

            // Reflet vitré et liseré
            ctx.save();
            const reflet = ctx.createRadialGradient(cx - R * 0.35, cy - R * 0.45, 0, cx - R * 0.35, cy - R * 0.45, R * 0.8);
            reflet.addColorStop(0, 'rgba(255, 255, 255, 0.22)'); reflet.addColorStop(1, 'rgba(255, 255, 255, 0)');
            ctx.beginPath(); ctx.arc(cx, cy, R, 0, Math.PI * 2); ctx.fillStyle = reflet; ctx.fill();
            ctx.lineWidth = Math.max(1, R * 0.015); ctx.strokeStyle = 'rgba(255, 255, 255, 0.22)'; ctx.stroke();
            ctx.restore();

            // Au repos, une fois l'énergie stabilisée depuis 2,5 s : on fige l'image (plus aucun calcul)
            if (etat === 'repos' && Math.abs(energie - CIBLES.repos) < 0.01 && niveau < 0.01 && flutter < 0.01) {
                calmeDepuis = calmeDepuis || now;
                if (now - calmeDepuis > 2500) { enCours = false; return; }
            } else calmeDepuis = 0;
            requestAnimationFrame(dessiner);
        }
        relancer();
        window.addEventListener('resize', relancer);

        return {
            etat(e) { if (CIBLES[e] !== undefined) { etat = e; canvas.dataset.etat = e; relancer(); } },
            niveau(v) { niveau = Math.max(niveau, Math.min(1, v)); if (v > 0.01) relancer(); },
            impulsion() { flutter = 0.25 + Math.random() * 0.25; relancer(); },
        };
    };
})();
