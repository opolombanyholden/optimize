{{-- Scanner une carte de visite : remplit le formulaire, garde la photo de la carte en pièce jointe.
     Lecture par l'IA de l'utilisateur (OKULA) si elle est connectée, sinon OCR dans le navigateur (Tesseract). --}}
@push('styles')
<style>
.cv-carte { background:linear-gradient(135deg,#EEF2FF,#F5F3FF); border:1px solid #E0E7FF; border-radius:16px; padding:1.1rem 1.25rem; margin-bottom:1.25rem; }
.cv-carte h2 { font-size:1rem; font-weight:700; margin:0; color:#312E81; }
.cv-faces { display:flex; gap:.75rem; flex-wrap:wrap; margin-top:.85rem; }
.cv-face { position:relative; width:210px; height:126px; border:2px dashed #A5B4FC; border-radius:12px; background:#fff; display:flex; flex-direction:column; align-items:center; justify-content:center; gap:.25rem; color:#4F46E5; font-size:.82rem; font-weight:600; cursor:pointer; overflow:hidden; text-align:center; }
.cv-face:hover, .cv-face:focus-within { border-color:#4F46E5; }
.cv-face img { position:absolute; inset:0; width:100%; height:100%; object-fit:cover; }
.cv-face input { position:absolute; inset:0; opacity:0; cursor:pointer; }
.cv-face .cv-retirer { position:absolute; top:.3rem; right:.3rem; z-index:2; border:0; background:rgba(15,23,42,.65); color:#fff; border-radius:50%; width:24px; height:24px; font-size:.7rem; }
.cv-face small { font-weight:400; color:#64748B; }
.cv-etat { font-size:.82rem; margin-top:.6rem; }
.cv-rempli { background:#FEF9C3 !important; transition:background .6s; }
.cv-rempli + .ts-wrapper .ts-control, .ts-wrapper.cv-rempli .ts-control { background:#FEF9C3 !important; }
</style>
@endpush

<div class="cv-carte" id="cvScanner">
    <div class="d-flex flex-wrap align-items-center gap-2">
        <span class="page-title-icon" style="width:38px;height:38px;font-size:.95rem;"><i class="fas fa-id-card"></i></span>
        <div class="flex-grow-1">
            <h2>Scanner une carte de visite</h2>
            <div class="text-muted" style="font-size:.8rem;">
                Photographiez la carte (ou choisissez une image) : le formulaire se remplit tout seul, vous vérifiez puis enregistrez. La photo de la carte est gardée avec le contact.
            </div>
        </div>
        <span class="badge rounded-pill {{ $iaCarte ? 'text-bg-primary' : 'text-bg-light border' }}" title="{{ $iaCarte ? 'La carte est lue par votre IA connectée à OKULA.' : 'Aucune IA connectée : la carte est lue dans votre navigateur. Connectez Claude ou ChatGPT dans les paramètres d’OKULA pour une lecture plus fiable.' }}">
            <i class="fas {{ $iaCarte ? 'fa-wand-magic-sparkles' : 'fa-eye' }} me-1"></i>{{ $iaCarte ? 'Lecture par '.$iaCarte : 'Lecture dans le navigateur' }}
        </span>
    </div>
    <div class="cv-faces">
        @foreach(['recto' => 'Recto', 'verso' => 'Verso (facultatif)'] as $face => $lib)
            <label class="cv-face" data-face="{{ $face }}">
                <i class="fas fa-camera fa-lg"></i><span>{{ $lib }}</span><small>Photo ou image</small>
                <input type="file" name="carte_visite[]" accept="{{ \App\Support\Fichiers::accept('image') }}" aria-label="Carte de visite : {{ strtolower($lib) }}">
            </label>
        @endforeach
        <div class="d-flex flex-column justify-content-center gap-2">
            <button type="button" class="btn btn-intranet" id="cvLire" disabled><i class="fas fa-wand-magic-sparkles me-1"></i> Lire la carte</button>
        </div>
    </div>
    <div class="cv-etat" id="cvEtat" role="status" aria-live="polite"></div>
    <details class="mt-2 d-none" id="cvTexteBloc"><summary style="font-size:.78rem;color:#64748B;">Texte lu sur la carte</summary><pre id="cvTexte" class="mt-1 mb-0 p-2 bg-white rounded" style="font-size:.75rem;white-space:pre-wrap;"></pre></details>
</div>

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/tesseract.js@5.1.1/dist/tesseract.min.js" integrity="sha384-GJqSu7vueQ9qN0E9yLPb3Wtpd7OrgK8KmYzC8T1IysG1bcvxvIO4qtYR/D3A991F" crossorigin="anonymous" defer></script>
<script src="{{ asset('js/carte-visite.js') }}?v={{ filemtime(public_path('js/carte-visite.js')) }}"></script>
<script>
(function () {
    const bloc = document.getElementById('cvScanner'), etat = document.getElementById('cvEtat'), lire = document.getElementById('cvLire');
    const form = bloc.closest('form');
    const peutCreerOrganisation = @json(auth()->user()->can('create:organisation_crm'));
    const fichiers = {};
    const sansAccent = s => (s || '').normalize('NFD').replace(/[̀-ͯ]/g, '').toLowerCase().replace(/[^a-z0-9]+/g, ' ').trim();
    const dire = (html, classe) => { etat.className = 'cv-etat ' + (classe || ''); etat.innerHTML = html; };

    // ── Choix des faces (aperçu, retrait) ──
    bloc.querySelectorAll('.cv-face').forEach(function (zone) {
        const input = zone.querySelector('input'), face = zone.dataset.face, contenu = zone.innerHTML;
        input.addEventListener('change', function () {
            const f = this.files[0];
            if (!f) return;
            if (!/^image\/(jpeg|png|webp)$/.test(f.type)) { this.value = ''; return dire('Choisissez une image JPG, PNG ou WebP.', 'text-danger'); }
            if (f.size > 10 * 1024 * 1024) { this.value = ''; return dire('Image trop lourde (10 Mo au maximum).', 'text-danger'); }
            fichiers[face] = f;
            zone.querySelectorAll('img, .cv-retirer').forEach(e => e.remove());
            const img = document.createElement('img'); img.src = URL.createObjectURL(f); img.alt = 'Aperçu ' + face; zone.prepend(img);
            const x = document.createElement('button'); x.type = 'button'; x.className = 'cv-retirer'; x.setAttribute('aria-label', 'Retirer'); x.innerHTML = '<i class="fas fa-xmark"></i>';
            x.addEventListener('click', e => { e.preventDefault(); delete fichiers[face]; input.value = ''; img.remove(); x.remove(); lire.disabled = !fichiers.recto; });
            zone.append(x);
            lire.disabled = !fichiers.recto;
            if (face === 'recto') lire.click();   // lecture immédiate
        });
    });

    // Photo reçue par le partage du téléphone (?partage=1) : chargée comme recto et lue aussitôt
    if (new URLSearchParams(location.search).has('partage') && 'caches' in window) {
        caches.open('optimize-partage').then(c => c.match('/partager/fichier/0')).then(r => r && r.blob()).then(function (blob) {
            if (!blob || !/^image\/(jpeg|png|webp)$/.test(blob.type)) return;
            const dt = new DataTransfer(); dt.items.add(new File([blob], 'carte.' + blob.type.split('/')[1], { type: blob.type }));
            const input = bloc.querySelector('.cv-face[data-face="recto"] input');
            input.files = dt.files; input.dispatchEvent(new Event('change'));
            caches.open('optimize-partage').then(c => c.keys().then(ks => ks.forEach(k => c.delete(k))));
        }).catch(() => {});
    }

    // Image réduite (1600 px) pour l'envoi à l'IA et l'OCR : plus rapide, aussi lisible
    function reduire(f) {
        return new Promise(function (ok) {
            const img = new Image();
            img.onload = function () {
                const k = Math.min(1, 1600 / Math.max(img.width, img.height)), c = document.createElement('canvas');
                c.width = Math.round(img.width * k); c.height = Math.round(img.height * k);
                c.getContext('2d').drawImage(img, 0, 0, c.width, c.height);
                c.toBlob(b => ok(b || f), 'image/jpeg', 0.9);
            };
            img.onerror = () => ok(f);
            img.src = URL.createObjectURL(f);
        });
    }

    lire.addEventListener('click', async function () {
        if (!fichiers.recto) return;
        lire.disabled = true;
        dire('<span class="spinner-border spinner-border-sm me-1"></span>Lecture de la carte…');
        try {
            const recto = await reduire(fichiers.recto), verso = fichiers.verso ? await reduire(fichiers.verso) : null;
            const fd = new FormData(); fd.append('recto', recto, 'recto.jpg'); if (verso) fd.append('verso', verso, 'verso.jpg');
            const r = await fetch(@json(route('intranet.contacts.scanner')), { method: 'POST', body: fd, headers: { 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content, Accept: 'application/json' } });
            const j = await r.json().catch(() => ({}));
            if (!r.ok) throw new Error(j.message || 'La carte n’a pas pu être envoyée.');
            if (j.source === 'ia') return remplir(j.champs || {}, j.texte || '', 'IA');
            await lireDansLeNavigateur([recto, verso].filter(Boolean), j.avertissement);
        } catch (e) {
            dire(e.message || 'La lecture a échoué. Réessayez avec une photo plus nette.', 'text-danger');
        } finally { lire.disabled = !fichiers.recto; }
    });

    async function lireDansLeNavigateur(images, avertissement) {
        if (!window.Tesseract) throw new Error('Le module de lecture n’a pas pu être chargé (connexion internet ?).');
        const note = avertissement ? '<div class="text-warning-emphasis">IA indisponible (' + avertissement.replace(/[<>&]/g, '') + ') : lecture dans le navigateur.</div>' : '';
        const worker = await Tesseract.createWorker(['fra', 'eng'], 1, {
            logger: m => { if (m.status === 'recognizing text') dire(note + '<span class="spinner-border spinner-border-sm me-1"></span>Lecture du texte… ' + Math.round(m.progress * 100) + ' %'); else if (/load|initializ/.test(m.status)) dire(note + '<span class="spinner-border spinner-border-sm me-1"></span>Préparation de la lecture (la première fois, quelques secondes)…'); },
        });
        let texte = '';
        try { for (const im of images) texte += (await worker.recognize(im)).data.text + '\n'; }
        finally { await worker.terminate(); }
        remplir(CarteVisite.analyser(texte), texte, 'navigateur', note);
    }

    // ── Remplissage du formulaire (sans écraser ce qui a déjà été saisi) ──
    function champ(nom) { return form.querySelector('[name="' + nom + '"]'); }
    function poser(nom, valeur) {
        const el = champ(nom);
        if (!el || !valeur || (el.value && el.value.trim())) return false;
        if (el.tomselect) { el.tomselect.setValue(valeur, true); el.tomselect.wrapper.classList.add('cv-rempli'); }
        else { el.value = valeur; el.classList.add('cv-rempli'); el.addEventListener('input', () => el.classList.remove('cv-rempli'), { once: true }); }
        return true;
    }
    function optionProche(select, texte) {
        const cible = sansAccent(texte); if (!cible) return null;
        return [...select.options].find(o => o.value && sansAccent(o.textContent) === cible)
            || [...select.options].find(o => o.value && (sansAccent(o.textContent).includes(cible) || cible.includes(sansAccent(o.textContent))) && sansAccent(o.textContent).length > 3);
    }

    function remplir(c, texte, source, note) {
        let n = 0; const remarques = [];
        ['civilite', 'prenoms', 'nom', 'poste', 'email', 'telephone', 'mobile', 'site_web', 'linkedin', 'twitter', 'adresse', 'ville'].forEach(k => { if (poser(k, c[k])) n++; });
        // Pays : nom, sinon indicatif téléphonique
        const selPays = champ('pays_id');
        if (selPays && !selPays.value) {
            let o = c.pays ? optionProche(selPays, c.pays) : null;
            if (!o && c.indicatif) o = [...selPays.options].filter(x => x.dataset.indicatif && c.indicatif.replace(/\s/g, '').startsWith(x.dataset.indicatif.replace(/\s/g, ''))).sort((a, b) => b.dataset.indicatif.length - a.dataset.indicatif.length)[0];
            if (o && poser('pays_id', o.value)) n++;
        }
        // Organisation : existante dans le CRM, sinon nouvelle (créée à l'enregistrement)
        const selOrg = champ('organisation_id');
        if (c.organisation && selOrg && !selOrg.value) {
            const o = optionProche(selOrg, c.organisation);
            if (o) { if (poser('organisation_id', o.value)) n++; }
            else if (peutCreerOrganisation && selOrg.tomselect) {
                selOrg.tomselect.addOption({ value: 'nouvelle:' + c.organisation, text: c.organisation + ' (nouvelle)' });
                poser('organisation_id', 'nouvelle:' + c.organisation); n++;
                remarques.push('l’organisation « ' + c.organisation.replace(/[<>&]/g, '') + ' » sera ajoutée au CRM');
            } else remarques.push('organisation lue : « ' + c.organisation.replace(/[<>&]/g, '') + ' » (absente du CRM)');
        }
        if (poser('source', 'Carte de visite')) n++;
        document.getElementById('cvTexte').textContent = texte.trim();
        document.getElementById('cvTexteBloc').classList.toggle('d-none', !texte.trim());
        dire((note || '') + (n
            ? '<i class="fas fa-circle-check text-success me-1"></i><strong>' + n + ' champ' + (n > 1 ? 's' : '') + ' rempli' + (n > 1 ? 's' : '') + '</strong> (surlignés en jaune) : vérifiez-les avant d’enregistrer.'
            : '<i class="fas fa-circle-info me-1"></i>Aucune information n’a pu être reconnue, ou les champs étaient déjà remplis. Essayez une photo plus nette, bien droite et éclairée.')
            + (remarques.length ? '<div class="text-muted">' + remarques.join(' ; ') + '.</div>' : ''), n ? '' : 'text-warning-emphasis');
        if (n) form.querySelector('.cv-rempli, .ts-wrapper.cv-rempli')?.scrollIntoView({ behavior: 'smooth', block: 'center' });
    }
})();
</script>
@endpush
