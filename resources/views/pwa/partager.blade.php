@extends('layouts.app')
@section('title', 'Partager')

@section('breadcrumb')
<ol class="breadcrumb mb-0">
    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Intranet</a></li>
    <li class="breadcrumb-item active">Partager</li>
</ol>
@endsection

@push('styles')
<style>
.pt { max-width:720px; margin:0 auto; }
.pt-recu { background:#fff; border:1px solid #E2E8F0; border-radius:16px; padding:1rem 1.1rem; }
.pt-recu .lien { word-break:break-all; font-size:.85rem; }
.pt-fichier { display:flex; align-items:center; gap:.6rem; padding:.45rem .55rem; border:1px solid #F1F5F9; border-radius:10px; margin-top:.4rem; font-size:.85rem; }
.pt-fichier img { width:44px; height:44px; object-fit:cover; border-radius:8px; }
.pt-actions { display:grid; grid-template-columns:repeat(auto-fill, minmax(200px, 1fr)); gap:.65rem; margin-top:1rem; }
.pt-action { display:flex; align-items:center; gap:.7rem; text-align:left; border:1px solid #E2E8F0; background:#fff; border-radius:14px; padding:.8rem .9rem; min-height:64px; color:#0F172A; text-decoration:none; font-weight:600; font-size:.9rem; }
.pt-action:hover, .pt-action:focus-visible { border-color:#A5B4FC; background:#F8FAFF; }
.pt-action i { width:38px; height:38px; border-radius:10px; display:grid; place-items:center; background:#EEF2FF; color:#4F46E5; flex-shrink:0; }
.pt-action small { display:block; font-weight:400; color:#64748B; font-size:.75rem; }
</style>
@endpush

@section('content')
<div class="page-intranet pt">
    <div class="page-header-intranet mb-3">
        <h1 class="page-title"><span class="page-title-icon"><i class="fas fa-share-nodes"></i></span>Partager vers {{ config('branding.name') }}</h1>
        <p class="page-subtitle">Choisissez quoi faire de ce que vous venez de partager.</p>
    </div>

    @if($echec)
        <div class="alert alert-warning">Le partage n'a pas pu être reçu (l'application venait d'être installée). Recommencez le partage depuis l'autre application : cela fonctionnera désormais.</div>
    @endif

    <div id="ptVide" class="mp-vide text-center text-muted p-4 border rounded-4 bg-white d-none">
        <i class="fas fa-inbox fa-2x mb-2 d-block opacity-50"></i>Rien à partager pour l'instant. Depuis une autre application (galerie, navigateur, fichiers…), touchez <strong>Partager</strong> puis choisissez {{ config('branding.name') }}.
    </div>

    <div id="ptContenu" class="d-none">
        <div class="pt-recu">
            <div class="fw-semibold" id="ptTitre"></div>
            <div id="ptTexte" style="white-space:pre-line;font-size:.9rem;color:#334155;"></div>
            <a id="ptLien" class="lien d-none" target="_blank" rel="noopener"></a>
            <div id="ptFichiers"></div>
        </div>

        <div class="pt-actions">
            @if($peutTache)<button type="button" class="pt-action" data-action="tache"><i class="fas fa-list-check"></i><span>Créer une tâche<small>Titre et description préremplis</small></span></button>@endif
            @if($aMail)<button type="button" class="pt-action" data-action="mail"><i class="fas fa-envelope"></i><span>Écrire un mail<small>Sujet et texte préremplis</small></span></button>@endif
            <button type="button" class="pt-action" data-action="note" data-texte><i class="fas fa-note-sticky"></i><span>Note du bloc-notes<small>Gardée dans vos notes</small></span></button>
            @if($peutContact)<button type="button" class="pt-action d-none" data-action="carte"><i class="fas fa-id-card"></i><span>Carte de visite<small>Lire la photo et créer le contact</small></span></button>@endif
            @if($peutRessource)<button type="button" class="pt-action d-none" data-action="ressources"><i class="fas fa-folder-open"></i><span>Ranger dans Ressources<small>Les fichiers dans un dossier</small></span></button>@endif
        </div>

        @if($peutRessource)
        <div class="pt-recu mt-3 d-none" id="ptRessources">
            <label class="form-label" for="ptDossier">Dossier de destination</label>
            <select class="form-select" id="ptDossier">
                <option value="">Racine des Ressources</option>
                @foreach($dossiers as $d)<option value="{{ $d->id }}">{{ $d->titre }}</option>@endforeach
            </select>
            <button type="button" class="btn btn-primary mt-2" id="ptEnvoyer"><i class="fas fa-upload me-1"></i>Ajouter les fichiers</button>
        </div>
        @endif
        <div id="ptEtat" class="mt-2" role="status" aria-live="polite" style="font-size:.85rem;"></div>
    </div>
</div>
@endsection

@push('scripts')
<script>
(async function () {
    const $ = id => document.getElementById(id);
    const CSRF = document.querySelector('meta[name="csrf-token"]').content;
    let d = null, cache = null;
    try { cache = await caches.open('optimize-partage'); const r = await cache.match('/partager/donnees'); d = r ? await r.json() : null; } catch (e) {}
    if (!d || (!d.titre && !d.texte && !d.lien && !(d.fichiers || []).length)) { $('ptVide').classList.remove('d-none'); return; }
    $('ptContenu').classList.remove('d-none');

    // Certaines applications mettent le lien dans le texte : on le sépare
    if (!d.lien) { const m = (d.texte || '').match(/https?:\/\/\S+/); if (m) { d.lien = m[0]; d.texte = d.texte.replace(m[0], '').trim(); } }
    $('ptTitre').textContent = d.titre || '';
    $('ptTexte').textContent = d.texte || '';
    if (d.lien) { $('ptLien').href = d.lien; $('ptLien').textContent = d.lien; $('ptLien').classList.remove('d-none'); }
    const fichiers = [];
    for (const f of d.fichiers || []) {
        const r = await cache.match(f.cle); if (!r) continue;
        const blob = await r.blob(), fichier = new File([blob], f.nom || 'fichier', { type: f.type || blob.type });
        fichiers.push(fichier);
        const ligne = document.createElement('div'); ligne.className = 'pt-fichier';
        if (fichier.type.startsWith('image/')) { const im = document.createElement('img'); im.src = URL.createObjectURL(fichier); im.alt = ''; ligne.append(im); }
        else { const ic = document.createElement('i'); ic.className = 'fas fa-file fa-lg text-muted'; ligne.append(ic); }
        const nom = document.createElement('span'); nom.textContent = fichier.name + ' (' + Math.max(1, Math.round(fichier.size / 1024)) + ' Ko)'; ligne.append(nom);
        $('ptFichiers').append(ligne);
    }
    const aTexte = !!(d.titre || d.texte || d.lien);
    document.querySelectorAll('[data-texte]').forEach(b => b.classList.toggle('d-none', !aTexte));
    document.querySelector('[data-action="tache"]')?.classList.toggle('d-none', !aTexte);
    document.querySelector('[data-action="mail"]')?.classList.toggle('d-none', !aTexte && !fichiers.length);
    if (fichiers.length) document.querySelector('[data-action="ressources"]')?.classList.remove('d-none');
    if (fichiers.some(f => /^image\/(jpeg|png|webp)$/.test(f.type))) document.querySelector('[data-action="carte"]')?.classList.remove('d-none');

    const titre = (d.titre || (d.texte || '').split('\n')[0] || d.lien || 'Partage').slice(0, 200);
    const corps = [d.texte, d.lien].filter(Boolean).join('\n\n');
    const vider = () => cache.keys().then(ks => Promise.all(ks.map(k => cache.delete(k))));
    const dire = (t, c) => { $('ptEtat').className = 'mt-2 ' + (c || ''); $('ptEtat').textContent = t; };

    document.querySelectorAll('[data-action]').forEach(b => b.addEventListener('click', async function () {
        const a = b.dataset.action;
        if (a === 'tache') { await vider(); location.href = @json(route('intranet.taches.create')) + '?' + new URLSearchParams({ titre, description: corps }); }
        if (a === 'mail') { location.href = @json(route('intranet.mails.create')) + '?' + new URLSearchParams({ sujet: titre, corps }); }
        if (a === 'carte') { location.href = @json(route('intranet.contacts.create')) + '?partage=1#cvScanner'; }   // le scanner lit l'image partagée
        if (a === 'ressources') { $('ptRessources').classList.remove('d-none'); $('ptRessources').scrollIntoView({ behavior: 'smooth' }); }
        if (a === 'note') {
            const esc = s => s.replace(/[&<>"]/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]));
            const contenu = (d.texte ? '<p>' + esc(d.texte).replace(/\n/g, '<br>') + '</p>' : '') + (d.lien ? '<p><a href="' + esc(d.lien) + '">' + esc(d.lien) + '</a></p>' : '');
            const r = await fetch(@json(route('intranet.bloc-notes.notes.store')), { method: 'POST', headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': CSRF }, body: JSON.stringify({ titre, contenu }) });
            if (r.ok) { await vider(); location.href = @json(route('intranet.bloc-notes.index')); } else dire("La note n'a pas pu être créée.", 'text-danger');
        }
    }));
    $('ptEnvoyer')?.addEventListener('click', async function () {
        const fd = new FormData(); fichiers.forEach(f => fd.append('fichiers[]', f)); if ($('ptDossier').value) fd.append('parent_id', $('ptDossier').value);
        this.disabled = true; dire('Envoi des fichiers…');
        const r = await fetch(@json(route('partage.ressources')), { method: 'POST', body: fd, headers: { Accept: 'application/json', 'X-CSRF-TOKEN': CSRF } });
        const j = await r.json().catch(() => ({}));
        if (r.ok) { await vider(); location.href = j.url; }
        else { this.disabled = false; dire(j.message || (j.errors ? Object.values(j.errors).flat()[0] : "L'envoi a échoué."), 'text-danger'); }
    });
})();
</script>
@endpush
