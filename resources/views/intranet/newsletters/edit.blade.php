@extends('layouts.app')

@php
    $titrePage = $newsletter->exists ? 'Modifier la newsletter' : 'Nouvelle newsletter';
    $envoyee = $newsletter->statut === 'envoyee';
@endphp
@section('title', $titrePage)

@section('breadcrumb')
<ol class="breadcrumb mb-0">
    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Intranet</a></li>
    <li class="breadcrumb-item"><a href="{{ route('intranet.newsletters.index') }}">Newsletters</a></li>
    <li class="breadcrumb-item active">{{ $titrePage }}</li>
</ol>
@endsection

@push('styles')
<link href="https://cdn.jsdelivr.net/npm/quill@2.0.2/dist/quill.snow.css" rel="stylesheet" integrity="sha384-VvSC4PGxeMkOaAmyuDGZECjY2dkqdO/IdBYBUK+BCYNc3WIvRxHLUzQ5OSgUaMA7" crossorigin="anonymous">
<link href="https://cdn.jsdelivr.net/npm/tom-select@2.3.1/dist/css/tom-select.bootstrap5.min.css" rel="stylesheet" integrity="sha384-piG3EtH1fBnPi68q4spy+Qgpb0dHK1D1dwk0GaHwFkvmUxYi526bBlk3xJcjEBsD" crossorigin="anonymous">
<style>
.nl-carte { background:#fff; border:1px solid #E2E8F0; border-radius:12px; padding:1rem; margin-bottom:1rem; }
.nl-carte > h2 { font-size:.78rem; text-transform:uppercase; letter-spacing:.06em; color:#64748B; font-weight:700; margin:0 0 .75rem; }
.nl-ajout { display:flex; flex-wrap:wrap; gap:.4rem; }
.nl-ajout .btn { font-size:.8rem; }
.nl-bloc { border:1px solid #E2E8F0; border-radius:10px; margin-bottom:.6rem; background:#fff; }
.nl-bloc.sortable-ghost { opacity:.4; }
.nl-bloc-tete { display:flex; align-items:center; gap:.5rem; padding:.45rem .6rem; background:#F8FAFC; border-bottom:1px solid #E2E8F0; border-radius:10px 10px 0 0; font-size:.78rem; font-weight:700; color:#334155; }
.nl-bloc-tete .poignee { cursor:grab; color:#94A3B8; padding:0 .2rem; }
.nl-bloc-tete .btn { padding:.1rem .4rem; font-size:.75rem; }
.nl-bloc-corps { padding:.6rem; }
.nl-bloc-corps .ql-container { min-height:110px; font-size:.95rem; }
.nl-bloc.pleine .ql-container { min-height:420px; }
.nl-bloc .ql-editor img { cursor:pointer; max-width:100%; }
.nl-bloc .ql-editor img.choisie { outline:3px solid #6366F1; outline-offset:2px; }
.nl-img-outils { position:absolute; z-index:5; display:none; gap:.25rem; background:#0F172A; padding:.3rem; border-radius:8px; box-shadow:0 8px 20px -10px rgba(0,0,0,.5); }
.nl-img-outils button { border:0; background:transparent; color:#fff; font-size:.75rem; font-weight:600; padding:.2rem .5rem; border-radius:5px; }
.nl-img-outils button:hover, .nl-img-outils button:focus-visible { background:rgba(255,255,255,.18); }
.nl-bloc-corps { position:relative; }
.nl-bloc.plein-ecran { position:fixed; inset:0; z-index:1060; margin:0; border-radius:0; display:flex; flex-direction:column; }
.nl-bloc.plein-ecran .nl-bloc-corps { flex:1; display:flex; flex-direction:column; overflow:hidden; }
.nl-bloc.plein-ecran .nl-bloc-corps > div:last-child { flex:1; display:flex; flex-direction:column; min-height:0; }
.nl-bloc.plein-ecran .ql-container { flex:1; overflow:auto; }
.nl-bloc.plein-ecran .ql-editor { max-width:760px; margin:0 auto; }
body.nl-sans-defilement { overflow:hidden; }
/* Libellés de l'éditeur en français */
.ql-snow .ql-picker.ql-header .ql-picker-label::before, .ql-snow .ql-picker.ql-header .ql-picker-item::before { content:'Paragraphe'; }
.ql-snow .ql-picker.ql-header .ql-picker-label[data-value="1"]::before, .ql-snow .ql-picker.ql-header .ql-picker-item[data-value="1"]::before { content:'Titre 1'; }
.ql-snow .ql-picker.ql-header .ql-picker-label[data-value="2"]::before, .ql-snow .ql-picker.ql-header .ql-picker-item[data-value="2"]::before { content:'Titre 2'; }
.ql-snow .ql-picker.ql-header .ql-picker-label[data-value="3"]::before, .ql-snow .ql-picker.ql-header .ql-picker-item[data-value="3"]::before { content:'Titre 3'; }
.ql-snow .ql-picker.ql-font .ql-picker-label::before, .ql-snow .ql-picker.ql-font .ql-picker-item::before { content:'Standard'; }
.ql-snow .ql-picker.ql-font .ql-picker-label[data-value="serif"]::before, .ql-snow .ql-picker.ql-font .ql-picker-item[data-value="serif"]::before { content:'Serif'; }
.ql-snow .ql-picker.ql-font .ql-picker-label[data-value="monospace"]::before, .ql-snow .ql-picker.ql-font .ql-picker-item[data-value="monospace"]::before { content:'Machine'; }
.ql-snow .ql-picker.ql-size .ql-picker-label::before, .ql-snow .ql-picker.ql-size .ql-picker-item::before { content:'Normal'; }
.ql-snow .ql-picker.ql-size .ql-picker-label[data-value="small"]::before, .ql-snow .ql-picker.ql-size .ql-picker-item[data-value="small"]::before { content:'Petit'; }
.ql-snow .ql-picker.ql-size .ql-picker-label[data-value="large"]::before, .ql-snow .ql-picker.ql-size .ql-picker-item[data-value="large"]::before { content:'Grand'; }
.ql-snow .ql-picker.ql-size .ql-picker-label[data-value="huge"]::before, .ql-snow .ql-picker.ql-size .ql-picker-item[data-value="huge"]::before { content:'Très grand'; }
.ql-snow .ql-tooltip::before { content:'Lien :'; }
.ql-snow .ql-tooltip[data-mode=link]::before { content:'Adresse du lien :'; }
.ql-snow .ql-tooltip a.ql-action::after { content:'Modifier'; }
.ql-snow .ql-tooltip.ql-editing a.ql-action::after { content:'Enregistrer'; }
.ql-snow .ql-tooltip a.ql-remove::before { content:'Retirer'; }
.nl-vide { border:2px dashed #CBD5E1; border-radius:12px; padding:1.5rem; text-align:center; color:#64748B; font-size:.88rem; }
.nl-fiche { display:flex; gap:.6rem; align-items:center; font-size:.85rem; }
.nl-fiche img { width:56px; height:42px; object-fit:cover; border-radius:6px; }
.nl-apercu { position:sticky; top:76px; }
.nl-apercu iframe { width:100%; height:calc(100vh - 170px); min-height:480px; border:1px solid #E2E8F0; border-radius:12px; background:#EEF2F6; transition:width .2s; }
.nl-apercu.mobile iframe { width:390px; max-width:100%; display:block; margin:0 auto; }
#nlContenusListe { max-height:55vh; overflow:auto; }
#nlContenusListe .ligne { display:flex; gap:.6rem; align-items:center; padding:.5rem .25rem; border-bottom:1px solid #F1F5F9; }
#nlContenusListe .ligne .titre { font-weight:600; font-size:.86rem; }
#nlContenusListe .ligne .info { font-size:.74rem; color:#64748B; }
.ts-dropdown { z-index:10060; }
.nl-type { display:inline-block; font-size:.6rem; font-weight:700; text-transform:uppercase; padding:.05rem .35rem; border-radius:4px; margin-left:.35rem; background:#F1F5F9; color:#475569; }
.nl-type-tous, .nl-type-liste { background:#F5F3FF; color:#6D28D9; } .nl-type-crm, .nl-type-crmorg, .nl-type-contact { background:#EEF2FF; color:#4338CA; } .nl-type-entite { background:#FFF7ED; color:#C2410C; } .nl-type-equipe { background:#FDF2F8; color:#BE185D; }
@media (max-width: 991.98px) { .nl-apercu { position:static; } .nl-apercu iframe { height:70vh; } }
</style>
@endpush

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div>
        <h1 class="h4 mb-1"><i class="fas fa-envelope-open-text me-2 text-primary"></i>{{ $titrePage }}</h1>
        <div class="text-muted" style="font-size:.82rem;">
            <span class="badge text-bg-{{ ['brouillon' => 'secondary', 'publiee' => 'info', 'envoyee' => 'success'][$newsletter->statut] }}">{{ \App\Models\Intranet\Newsletter::STATUTS[$newsletter->statut] }}</span>
            <span id="nlEtat" class="ms-2"></span>
        </div>
    </div>
    <div class="d-flex flex-wrap gap-2">
        <a href="{{ route('intranet.newsletters.index') }}" class="btn btn-outline-secondary"><i class="fas fa-arrow-left me-1"></i>Newsletters</a>
        @if($newsletter->exists)
            <a href="{{ route('intranet.newsletters.show', $newsletter) }}" class="btn btn-outline-secondary" target="_blank"><i class="fas fa-up-right-from-square me-1"></i>Version en ligne</a>
        @endif
        @unless($envoyee)
            <button type="button" class="btn btn-primary" id="nlEnregistrer"><i class="fas fa-save me-1"></i>Enregistrer</button>
        @endunless
        @if($newsletter->exists && $peutPublier && !$envoyee)
            <div class="btn-group">
                <button type="button" class="btn btn-success" id="nlEnvoyer"><i class="fas fa-paper-plane me-1"></i>Envoyer</button>
                <button type="button" class="btn btn-success dropdown-toggle dropdown-toggle-split" data-bs-toggle="dropdown" aria-expanded="false" aria-label="Autres actions de publication"></button>
                <ul class="dropdown-menu dropdown-menu-end">
                    <li><button type="button" class="dropdown-item" data-action-form="nlFormTest"><i class="fas fa-vial me-2 text-muted"></i>M'envoyer un test</button></li>
                    @if($newsletter->statut === 'brouillon')
                    <li><button type="button" class="dropdown-item" data-action-form="nlFormPublier"><i class="fas fa-globe me-2 text-muted"></i>Publier dans l'intranet sans envoyer</button></li>
                    @endif
                </ul>
            </div>
        @endif
    </div>
</div>

@if($envoyee)
    <div class="alert alert-info py-2" style="font-size:.85rem;">Envoyée le {{ $newsletter->envoyee_le?->translatedFormat('j F Y à H\hi') }} à {{ $newsletter->nb_destinataires }} destinataire(s) : elle ne peut plus être modifiée.
        <form method="POST" action="{{ route('intranet.newsletters.dupliquer', $newsletter) }}" class="d-inline">@csrf <button class="btn btn-link btn-sm p-0 align-baseline">Dupliquer pour une nouvelle édition</button></form>
    </div>
@endif
<div class="alert alert-danger py-2 d-none" id="nlErreur" style="font-size:.85rem;"></div>

<div class="row g-3">
    <div class="col-lg-7">
        <fieldset @disabled($envoyee)>
        <section class="nl-carte">
            <h2>Informations</h2>
            <div class="row g-2">
                <div class="col-md-7">
                    <label class="form-label" for="nlTitre">Titre <span class="text-danger">*</span></label>
                    <input type="text" id="nlTitre" class="form-control" maxlength="200" value="{{ $newsletter->titre }}" placeholder="Ex. La lettre de l'ANPI — octobre 2026">
                </div>
                <div class="col-md-5">
                    <label class="form-label" for="nlSujet">Objet du mail</label>
                    <input type="text" id="nlSujet" class="form-control" maxlength="255" value="{{ $newsletter->sujet }}" placeholder="Le titre par défaut">
                </div>
                <div class="col-12">
                    <label class="form-label" for="nlChapo">Texte d'aperçu</label>
                    <input type="text" id="nlChapo" class="form-control" maxlength="300" value="{{ $newsletter->chapo }}" placeholder="Une phrase affichée après l'objet dans la boîte de réception">
                </div>
            </div>
        </section>

        <section class="nl-carte">
            <h2>Destinataires</h2>
            <select id="nlDestinataires" multiple autocomplete="off" placeholder="Collaborateurs, contacts CRM (tous, par catégorie, secteur, organisation), listes, entités, équipes ou adresses…"></select>
            <div class="row g-2 mt-1 align-items-end">
                <div class="col-md-7">
                    <label class="form-label" for="nlCompte">Envoyée depuis</label>
                    @if($comptes->isEmpty())
                        <div class="form-text text-danger mt-0">Aucun compte Mail pro connecté. <a href="{{ route('mon-profil.index') }}#comptes-mail">Connectez un compte</a> pour pouvoir envoyer (la rédaction reste possible).</div>
                    @else
                        <select id="nlCompte" class="form-select">
                            @foreach($comptes as $c)
                                <option value="{{ $c->id }}" @selected($newsletter->compte_id === $c->id)>{{ $c->expediteur }} &lt;{{ $c->email }}&gt;</option>
                            @endforeach
                        </select>
                    @endif
                </div>
                <div class="col-md-5 form-text">Envoi en copie cachée par lots de {{ \App\Http\Controllers\Intranet\NewsletterController::LOT }} : personne ne voit les adresses des autres.</div>
            </div>
        </section>

        <section class="nl-carte">
            <h2>Contenu</h2>
            <div class="nl-ajout mb-3">
                <button type="button" class="btn btn-primary" data-ajout="libre"><i class="fas fa-pen-nib me-1"></i>Rédaction libre</button>
                <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#nlContenusModal"><i class="fas fa-layer-group me-1"></i>Contenu de l'intranet</button>
                <button type="button" class="btn btn-outline-secondary" data-ajout="titre"><i class="fas fa-heading me-1"></i>Titre</button>
                <button type="button" class="btn btn-outline-secondary" data-ajout="texte"><i class="fas fa-paragraph me-1"></i>Texte</button>
                <button type="button" class="btn btn-outline-secondary" data-ajout="image"><i class="fas fa-image me-1"></i>Image</button>
                <button type="button" class="btn btn-outline-secondary" data-ajout="bouton"><i class="fas fa-hand-pointer me-1"></i>Bouton</button>
                <button type="button" class="btn btn-outline-secondary" data-ajout="separateur"><i class="fas fa-minus me-1"></i>Séparateur</button>
            </div>
            <div id="nlBlocs"></div>
            <div class="nl-vide" id="nlVide">Composez la newsletter : rédigez librement (texte, images, liens, couleurs, mise en page), ajoutez des contenus de l'intranet (actualités, annonces, événements…) ou d'autres blocs. Glissez les blocs pour les réordonner.</div>
        </section>
        </fieldset>
    </div>

    <div class="col-lg-5">
        <div class="nl-apercu" id="nlApercuZone">
            <div class="d-flex justify-content-between align-items-center mb-2">
                <strong style="font-size:.85rem;">Aperçu</strong>
                <div class="btn-group btn-group-sm" role="group" aria-label="Largeur de l'aperçu">
                    <button type="button" class="btn btn-outline-secondary active" data-largeur="bureau"><i class="fas fa-desktop"></i><span class="visually-hidden">Ordinateur</span></button>
                    <button type="button" class="btn btn-outline-secondary" data-largeur="mobile"><i class="fas fa-mobile-screen"></i><span class="visually-hidden">Téléphone</span></button>
                </div>
            </div>
            <iframe id="nlApercu" title="Aperçu de la newsletter" sandbox></iframe>
        </div>
    </div>
</div>

{{-- Contenus de l'intranet --}}
<div class="modal fade" id="nlContenusModal" tabindex="-1" aria-labelledby="nlContenusTitre">
    <div class="modal-dialog modal-lg modal-dialog-scrollable modal-fullscreen-sm-down">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="nlContenusTitre"><i class="fas fa-layer-group me-2"></i>Ajouter du contenu de l'intranet</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fermer"></button>
            </div>
            <div class="modal-body pt-2">
                <ul class="nav nav-pills mb-2" style="font-size:.84rem;">
                    @foreach($sources as $i => $s)
                        <li class="nav-item"><button type="button" class="nav-link {{ $i === 0 ? 'active' : '' }}" data-source="{{ $s['cle'] }}"><i class="fas {{ $s['icone'] }} me-1"></i>{{ $s['libelle'] }}s</button></li>
                    @endforeach
                </ul>
                <div class="d-flex gap-2 mb-2">
                    <input type="search" class="form-control" id="nlContenusRecherche" placeholder="Rechercher un titre…" autocomplete="off">
                    <button type="button" class="btn btn-outline-primary text-nowrap" id="nlRecents" title="Ajoute les 3 contenus les plus récents de cette rubrique"><i class="fas fa-bolt me-1"></i>Les 3 plus récents</button>
                </div>
                <div id="nlContenusListe" aria-live="polite"></div>
            </div>
            <div class="modal-footer"><button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Terminé</button></div>
        </div>
    </div>
</div>

@if($newsletter->exists)
<form method="POST" action="{{ route('intranet.newsletters.test', $newsletter) }}" id="nlFormTest" class="d-none">@csrf<input type="hidden" name="compte_id"></form>
<form method="POST" action="{{ route('intranet.newsletters.publier', $newsletter) }}" id="nlFormPublier" class="d-none">@csrf</form>
<form method="POST" action="{{ route('intranet.newsletters.envoyer', $newsletter) }}" id="nlFormEnvoyer" class="d-none">@csrf<input type="hidden" name="compte_id"></form>
@endif
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/quill@2.0.2/dist/quill.js" integrity="sha384-hcxmSutM10NL6iGBAA0LStIhy+kWJxfrhqWVMRuABZH5Vqztexq2nBz/Xnfllly9" crossorigin="anonymous"></script>
<script src="https://cdn.jsdelivr.net/npm/tom-select@2.3.1/dist/js/tom-select.complete.min.js" integrity="sha384-cnROoUgVILyibe3J0zhzWoJ9p2WmdnK7j/BOTSWqVDbC1pVw2d+i6Q/1ESKJKCYf" crossorigin="anonymous"></script>
<script src="https://cdn.jsdelivr.net/npm/sortablejs@1.15.2/Sortable.min.js" integrity="sha384-BSxuMLxX+FCbTdYec3TbXlnMGEEM2QXTFdtDaveen71o+jswm2J36+xFqp8k4VHM" crossorigin="anonymous"></script>
<script>
(function () {
    const CSRF = document.querySelector('meta[name="csrf-token"]').content;
    const LECTURE_SEULE = @json($envoyee);
    const URLS = {
        enregistrer: @json($newsletter->exists ? route('intranet.newsletters.update', $newsletter) : route('intranet.newsletters.store')),
        methode: @json($newsletter->exists ? 'PUT' : 'POST'),
        apercu: @json(route('intranet.newsletters.apercu')),
        contenus: @json(route('intranet.newsletters.contenus')),
        images: @json(route('intranet.newsletters.images')),
        destinataires: @json(route('intranet.mails.destinataires')),
        compter: @json($newsletter->exists ? route('intranet.newsletters.compter', $newsletter) : null),
        stockage: @json(rtrim(asset('storage'), '/')),
    };
    const NUMERO = @json($newsletter->numero);
    let blocs = @json($newsletter->blocs ?? []);
    const fiches = {}; // "source:id" → fiche affichée dans l'éditeur
    let modifie = false;
    const etat = document.getElementById('nlEtat');
    const marquer = () => { modifie = true; etat.textContent = 'Modifications non enregistrées'; planifierApercu(); };

    // ── Destinataires ──
    const LIB = { tous: 'Tous', liste: 'Liste', entite: 'Entité', equipe: 'Équipe', collaborateur: 'Collaborateur', contact: 'Contact CRM', organisation: 'Organisation', adresse: 'Adresse', crm: 'Groupe CRM', crmorg: 'Organisation CRM' };
    const destinataires = new TomSelect('#nlDestinataires', {
        valueField: 'valeur', labelField: 'nom', searchField: ['nom', 'info', 'email'], plugins: ['remove_button'], dropdownParent: 'body',
        options: @json($destinatairesOptions), items: @json($newsletter->destinataires ?? []),
        create: v => /^[^\s<>@,;]+@[^\s<>@,;]+\.[^\s<>@,;]+$/.test(v) ? { valeur: v.toLowerCase(), nom: v.toLowerCase(), type: 'adresse', info: '', email: v } : false,
        shouldLoad: q => q.length >= 2, loadThrottle: 250,
        load: (q, cb) => Promise.all(['collaborateurs', 'crm'].map(s => fetch(URLS.destinataires + '?source=' + s + '&q=' + encodeURIComponent(q), { headers: { Accept: 'application/json' } }).then(r => r.ok ? r.json() : []).catch(() => [])))
            .then(r => cb(r.flat().filter(e => e.email).map(e => ({ ...e, valeur: e.email })))),
        onItemAdd: function () { this.setTextboxValue(''); this.refreshOptions(false); marquer(); },
        onItemRemove: marquer,
        render: {
            option: (d, esc) => '<div><div>' + esc(d.nom) + '<span class="nl-type nl-type-' + esc(d.type) + '">' + esc(LIB[d.type] || '') + '</span></div><div style="font-size:.72rem;color:#94A3B8;">' + esc([d.email, d.info].filter(Boolean).join(' · ')) + '</div></div>',
            item: (d, esc) => '<div>' + esc(d.nom) + '</div>',
            option_create: (d, esc) => '<div class="create">Ajouter l\'adresse <strong>' + esc(d.input) + '</strong></div>',
        },
    });
    if (LECTURE_SEULE) destinataires.disable();

    // ── Blocs ──
    const conteneur = document.getElementById('nlBlocs');
    const vide = document.getElementById('nlVide');
    const ICONES = { titre: 'fa-heading', texte: 'fa-paragraph', image: 'fa-image', bouton: 'fa-hand-pointer', separateur: 'fa-minus', intranet: 'fa-layer-group' };
    const NOMS = { titre: 'Titre', texte: 'Texte', image: 'Image', bouton: 'Bouton', separateur: 'Séparateur', intranet: 'Contenu de l\'intranet' };
    const BARRE_TEXTE = [
        [{ header: [1, 2, 3, false] }], [{ font: [] }], [{ size: ['small', false, 'large', 'huge'] }],
        ['bold', 'italic', 'underline', 'strike'], [{ color: [] }, { background: [] }],
        [{ align: [] }], [{ list: 'ordered' }, { list: 'bullet' }, { indent: '-1' }, { indent: '+1' }],
        ['blockquote', 'link', 'image'], ['clean'],
    ];
    // Téléverse une image puis l'insère à l'emplacement du curseur
    function insererImage(q) {
        const f = document.createElement('input'); f.type = 'file'; f.accept = 'image/png,image/jpeg,image/gif,image/webp';
        f.addEventListener('change', function () {
            if (!f.files[0]) return;
            const fd = new FormData(); fd.append('image', f.files[0]);
            etat.textContent = 'Téléversement de l\'image…';
            fetch(URLS.images, { method: 'POST', headers: { 'X-CSRF-TOKEN': CSRF, Accept: 'application/json' }, body: fd })
                .then(r => r.ok ? r.json() : r.json().then(e => Promise.reject(e)))
                .then(function (d) {
                    const sel = q.getSelection(true);
                    q.insertEmbed(sel ? sel.index : q.getLength(), 'image', d.url, 'user');
                    q.setSelection((sel ? sel.index : q.getLength()) + 1, 0);
                })
                .catch(e => erreur((e && e.message) || 'Image refusée (JPG, PNG, GIF ou WebP, 5 Mo maximum).'));
        });
        f.click();
    }
    // Petite barre de taille sur l'image cliquée (25 / 50 / 75 / 100 %)
    function outilsImage(q, corps) {
        const barre = document.createElement('div'); barre.className = 'nl-img-outils'; barre.setAttribute('role', 'toolbar'); barre.setAttribute('aria-label', 'Taille de l\'image');
        let cible = null;
        ['25%', '50%', '75%', '100%'].forEach(function (v) {
            const b = document.createElement('button'); b.type = 'button'; b.textContent = v;
            b.addEventListener('mousedown', e => e.preventDefault());
            b.addEventListener('click', function () {
                if (!cible) return;
                const blot = Quill.find(cible); if (!blot) return;
                q.formatText(q.getIndex(blot), 1, 'width', v === '100%' ? false : v, 'user');
                fermer();
            });
            barre.appendChild(b);
        });
        corps.appendChild(barre);
        function fermer() { if (cible) cible.classList.remove('choisie'); cible = null; barre.style.display = 'none'; }
        q.root.addEventListener('click', function (e) {
            if (e.target.tagName !== 'IMG') { fermer(); return; }
            fermer(); cible = e.target; cible.classList.add('choisie');
            const r = cible.getBoundingClientRect(), c = corps.getBoundingClientRect();
            barre.style.display = 'flex'; barre.style.left = Math.max(8, r.left - c.left + 8) + 'px'; barre.style.top = Math.max(8, r.top - c.top + 8) + 'px';
        });
        q.on('text-change', () => { if (cible && !q.root.contains(cible)) fermer(); });
    }
    function pleinEcran(el, actif) {
        el.classList.toggle('plein-ecran', actif);
        document.body.classList.toggle('nl-sans-defilement', actif);
        const b = el.querySelector('[data-plein-ecran]');
        if (b) { b.innerHTML = actif ? '<i class="fas fa-compress"></i> Réduire' : '<i class="fas fa-expand"></i> Plein écran'; }
    }
    document.addEventListener('keydown', e => { if (e.key === 'Escape') document.querySelectorAll('.nl-bloc.plein-ecran').forEach(el => pleinEcran(el, false)); });

    function champ(bloc, cle, libelle, attrs) {
        const div = document.createElement('div'); div.className = 'mb-2';
        const id = 'c' + Math.random().toString(36).slice(2);
        const lab = document.createElement('label'); lab.className = 'form-label mb-1'; lab.style.fontSize = '.78rem'; lab.htmlFor = id; lab.textContent = libelle;
        const inp = document.createElement('input'); inp.type = 'text'; inp.className = 'form-control form-control-sm'; inp.id = id; inp.value = bloc[cle] || '';
        Object.assign(inp, attrs || {});
        inp.addEventListener('input', () => { bloc[cle] = inp.value; marquer(); });
        div.append(lab, inp); return div;
    }

    function rendreBloc(bloc) {
        const el = document.createElement('div'); el.className = 'nl-bloc'; el._bloc = bloc;
        const tete = document.createElement('div'); tete.className = 'nl-bloc-tete';
        tete.innerHTML = '<span class="poignee" title="Glisser pour déplacer"><i class="fas fa-grip-vertical"></i></span><i class="fas ' + ICONES[bloc.type] + ' text-muted"></i><span class="flex-grow-1"></span>';
        tete.querySelector('.flex-grow-1').textContent = NOMS[bloc.type];
        const suppr = document.createElement('button'); suppr.type = 'button'; suppr.className = 'btn btn-outline-danger'; suppr.innerHTML = '<i class="fas fa-trash"></i>';
        suppr.setAttribute('aria-label', 'Supprimer le bloc ' + NOMS[bloc.type]);
        suppr.addEventListener('click', () => { blocs = blocs.filter(b => b !== bloc); el.remove(); majVide(); marquer(); });
        if (bloc.type === 'texte') {
            el.classList.toggle('pleine', !!bloc.pleine);
            tete.querySelector('.flex-grow-1').textContent = bloc.pleine ? 'Rédaction libre' : 'Texte';
            const pe = document.createElement('button'); pe.type = 'button'; pe.className = 'btn btn-outline-secondary'; pe.dataset.pleinEcran = '1';
            pe.innerHTML = '<i class="fas fa-expand"></i> Plein écran';
            pe.addEventListener('click', () => pleinEcran(el, !el.classList.contains('plein-ecran')));
            tete.appendChild(pe);
        }
        if (!LECTURE_SEULE) tete.appendChild(suppr);
        const corps = document.createElement('div'); corps.className = 'nl-bloc-corps';

        if (bloc.type === 'titre') {
            corps.appendChild(champ(bloc, 'texte', 'Texte du titre', { maxLength: 300 }));
            const sel = document.createElement('select'); sel.className = 'form-select form-select-sm w-auto';
            sel.innerHTML = '<option value="2">Grand titre</option><option value="3">Sous-titre</option>';
            sel.value = String(bloc.niveau || 2); sel.addEventListener('change', () => { bloc.niveau = +sel.value; marquer(); });
            sel.setAttribute('aria-label', 'Taille du titre');
            corps.appendChild(sel);
        } else if (bloc.type === 'texte') {
            const zone = document.createElement('div'); corps.appendChild(zone);
            setTimeout(() => {
                const q = new Quill(zone, { theme: 'snow', readOnly: LECTURE_SEULE,
                    placeholder: bloc.pleine ? 'Rédigez votre newsletter : textes, titres, images, liens, couleurs… Tout est possible ici.' : 'Votre texte…',
                    modules: { toolbar: LECTURE_SEULE ? false : { container: BARRE_TEXTE, handlers: { image: function () { insererImage(q); } } } } });
                if (!LECTURE_SEULE) outilsImage(q, corps);
                if (!LECTURE_SEULE && window.MentionsErp) MentionsErp.quill(q, { url: document.getElementById('mentionsErpScript')?.dataset.mentionUrl });
                if (bloc.html) q.clipboard.dangerouslyPasteHTML(bloc.html);
                q.on('text-change', () => { bloc.html = q.root.innerHTML === '<p><br></p>' ? '' : q.root.innerHTML; marquer(); });
            });
        } else if (bloc.type === 'image') {
            const apercu = document.createElement('img'); apercu.style.cssText = 'max-width:100%;max-height:160px;border-radius:8px;display:' + (bloc.chemin ? 'block' : 'none') + ';margin-bottom:.5rem;';
            if (bloc.chemin) apercu.src = URLS.stockage + '/' + bloc.chemin;
            const fichier = document.createElement('input'); fichier.type = 'file'; fichier.accept = '.jpg,.jpeg,.png,.gif,.webp'; fichier.className = 'form-control form-control-sm mb-2';
            fichier.setAttribute('aria-label', 'Choisir une image');
            fichier.addEventListener('change', function () {
                if (!fichier.files[0]) return;
                const fd = new FormData(); fd.append('image', fichier.files[0]);
                etat.textContent = 'Téléversement de l\'image…';
                fetch(URLS.images, { method: 'POST', headers: { 'X-CSRF-TOKEN': CSRF, Accept: 'application/json' }, body: fd })
                    .then(r => r.ok ? r.json() : r.json().then(e => Promise.reject(e)))
                    .then(d => { bloc.chemin = d.chemin; apercu.src = d.url; apercu.style.display = 'block'; marquer(); })
                    .catch(e => erreur((e && e.message) || 'Image refusée (JPG, PNG, GIF ou WebP, 5 Mo maximum).'));
            });
            corps.append(apercu, fichier, champ(bloc, 'legende', 'Légende (facultatif)', { maxLength: 300 }), champ(bloc, 'lien', 'Lien au clic (facultatif)', { placeholder: 'https://… ou /intranet/…', maxLength: 500 }));
        } else if (bloc.type === 'bouton') {
            corps.append(champ(bloc, 'libelle', 'Texte du bouton', { maxLength: 100, placeholder: 'Ex. Voir l\'agenda' }), champ(bloc, 'url', 'Lien', { placeholder: 'https://… ou /intranet/…', maxLength: 500 }));
        } else if (bloc.type === 'separateur') {
            corps.innerHTML = '<div class="text-muted" style="font-size:.78rem;">Ligne de séparation</div>';
        } else if (bloc.type === 'intranet') {
            const f = fiches[bloc.source + ':' + bloc.id];
            const fiche = document.createElement('div'); fiche.className = 'nl-fiche';
            if (f && f.image && bloc.avec_image !== false) { const im = document.createElement('img'); im.src = URLS.stockage + '/' + f.image; im.alt = ''; fiche.appendChild(im); }
            const t = document.createElement('div');
            const titre = document.createElement('div'); titre.className = 'fw-semibold'; titre.textContent = f ? f.titre : 'Contenu n°' + bloc.id;
            const info = document.createElement('div'); info.className = 'text-muted'; info.style.fontSize = '.75rem'; info.textContent = f ? [f.type, f.date].filter(Boolean).join(' · ') : NOMS.intranet;
            t.append(titre, info); fiche.appendChild(t); corps.appendChild(fiche);
            const lab = document.createElement('label'); lab.className = 'form-check mt-2 mb-0'; lab.style.fontSize = '.78rem';
            const cb = document.createElement('input'); cb.type = 'checkbox'; cb.className = 'form-check-input'; cb.checked = bloc.avec_image !== false;
            cb.addEventListener('change', () => { bloc.avec_image = cb.checked; marquer(); });
            lab.append(cb, document.createTextNode(' Afficher l\'image')); corps.appendChild(lab);
        }
        el.append(tete, corps);
        return el;
    }

    function majVide() { vide.classList.toggle('d-none', blocs.length > 0); }
    function ajouter(bloc) { blocs.push(bloc); conteneur.appendChild(rendreBloc(bloc)); majVide(); marquer(); }
    document.querySelectorAll('[data-ajout]').forEach(b => b.addEventListener('click', () => {
        const type = b.dataset.ajout;
        ajouter(type === 'libre' ? { type: 'texte', html: '', pleine: true } : type === 'titre' ? { type, texte: '', niveau: 2 } : type === 'texte' ? { type, html: '' } : { type });
        conteneur.lastElementChild.scrollIntoView({ behavior: 'smooth', block: 'center' });
    }));
    if (!LECTURE_SEULE) {
        Sortable.create(conteneur, { handle: '.poignee', animation: 150, onEnd: () => { blocs = [...conteneur.children].map(el => el._bloc); marquer(); } });
    }

    // Fiches des contenus déjà présents, puis premier affichage
    const aCharger = blocs.filter(b => b.type === 'intranet');
    Promise.all([...new Set(aCharger.map(b => b.source))].map(s => fetch(URLS.contenus + '?source=' + s + '&limite=30', { headers: { Accept: 'application/json' } }).then(r => r.ok ? r.json() : []).catch(() => [])))
        .then(listes => listes.flat().forEach(f => fiches[f.source + ':' + f.id] = f))
        .finally(() => { blocs.forEach(b => conteneur.appendChild(rendreBloc(b))); majVide(); apercu(); });

    // ── Contenus de l'intranet ──
    const modal = document.getElementById('nlContenusModal');
    const liste = document.getElementById('nlContenusListe');
    const recherche = document.getElementById('nlContenusRecherche');
    let source = modal.querySelector('[data-source]')?.dataset.source || 'news', tempo = null, req = 0, derniers = [];
    function message(t) { liste.textContent = ''; const d = document.createElement('div'); d.className = 'text-muted text-center p-3'; d.style.fontSize = '.85rem'; d.textContent = t; liste.appendChild(d); }
    function chercher() {
        const n = ++req; message('Chargement…');
        fetch(URLS.contenus + '?source=' + source + '&q=' + encodeURIComponent(recherche.value.trim()), { headers: { Accept: 'application/json' } })
            .then(r => r.ok ? r.json() : []).then(function (res) {
                if (n !== req) return; derniers = res;
                if (!res.length) { message('Aucun contenu publié dans cette rubrique.'); return; }
                liste.textContent = '';
                res.forEach(function (f) {
                    fiches[f.source + ':' + f.id] = f;
                    const l = document.createElement('div'); l.className = 'ligne';
                    if (f.image) { const im = document.createElement('img'); im.src = URLS.stockage + '/' + f.image; im.alt = ''; im.style.cssText = 'width:64px;height:46px;object-fit:cover;border-radius:6px;'; l.appendChild(im); }
                    const t = document.createElement('div'); t.className = 'flex-grow-1'; t.style.minWidth = '0';
                    const ti = document.createElement('div'); ti.className = 'titre text-truncate'; ti.textContent = f.titre;
                    const inf = document.createElement('div'); inf.className = 'info text-truncate'; inf.textContent = [f.date, f.extrait].filter(Boolean).join(' · ');
                    t.append(ti, inf);
                    const deja = blocs.some(b => b.type === 'intranet' && b.source === f.source && b.id === f.id);
                    const btn = document.createElement('button'); btn.type = 'button'; btn.className = 'btn btn-sm ' + (deja ? 'btn-outline-secondary' : 'btn-outline-primary'); btn.textContent = deja ? 'Ajouté' : 'Ajouter'; btn.disabled = deja;
                    btn.addEventListener('click', () => { ajouter({ type: 'intranet', source: f.source, id: f.id, avec_image: true }); btn.textContent = 'Ajouté'; btn.disabled = true; btn.className = 'btn btn-sm btn-outline-secondary'; });
                    l.append(t, btn); liste.appendChild(l);
                });
            }).catch(() => message('Chargement impossible.'));
    }
    modal.querySelectorAll('[data-source]').forEach(b => b.addEventListener('click', () => {
        modal.querySelectorAll('[data-source]').forEach(x => x.classList.toggle('active', x === b)); source = b.dataset.source; chercher();
    }));
    recherche.addEventListener('input', () => { clearTimeout(tempo); tempo = setTimeout(chercher, 250); });
    modal.addEventListener('shown.bs.modal', chercher);
    document.getElementById('nlRecents').addEventListener('click', () => {
        derniers.slice(0, 3).filter(f => !blocs.some(b => b.type === 'intranet' && b.source === f.source && b.id === f.id))
            .forEach(f => ajouter({ type: 'intranet', source: f.source, id: f.id, avec_image: true }));
        chercher();
    });

    // ── Aperçu ──
    const iframe = document.getElementById('nlApercu');
    let tempoApercu = null;
    function donnees() {
        return { titre: document.getElementById('nlTitre').value, sujet: document.getElementById('nlSujet').value, chapo: document.getElementById('nlChapo').value,
                 compte_id: document.getElementById('nlCompte')?.value || null, numero: NUMERO, blocs: blocs, destinataires: destinataires.items };
    }
    function apercu() {
        fetch(URLS.apercu, { method: 'POST', headers: { 'X-CSRF-TOKEN': CSRF, 'Content-Type': 'application/json', Accept: 'text/html' }, body: JSON.stringify(donnees()) })
            .then(r => r.ok ? r.text() : Promise.reject()).then(h => { iframe.srcdoc = h; }).catch(() => {});
    }
    function planifierApercu() { clearTimeout(tempoApercu); tempoApercu = setTimeout(apercu, 600); }
    ['nlTitre', 'nlSujet', 'nlChapo', 'nlCompte'].forEach(id => document.getElementById(id)?.addEventListener('input', marquer));
    document.querySelectorAll('[data-largeur]').forEach(b => b.addEventListener('click', () => {
        document.querySelectorAll('[data-largeur]').forEach(x => x.classList.toggle('active', x === b));
        document.getElementById('nlApercuZone').classList.toggle('mobile', b.dataset.largeur === 'mobile');
    }));

    // ── Enregistrement ──
    function erreur(t) { const e = document.getElementById('nlErreur'); e.textContent = t; e.classList.toggle('d-none', !t); if (t) e.scrollIntoView({ behavior: 'smooth', block: 'center' }); }
    function enregistrer() {
        if (!document.getElementById('nlTitre').value.trim()) { erreur('Donnez un titre à la newsletter.'); document.getElementById('nlTitre').focus(); return Promise.reject(); }
        erreur(''); etat.textContent = 'Enregistrement…';
        return fetch(URLS.enregistrer, { method: URLS.methode, headers: { 'X-CSRF-TOKEN': CSRF, 'Content-Type': 'application/json', Accept: 'application/json' }, body: JSON.stringify(donnees()) })
            .then(r => r.ok ? r.json() : r.json().then(e => Promise.reject(e)))
            .then(function (d) {
                modifie = false;
                if (URLS.methode === 'POST') { window.location = d.url; return d; }
                etat.textContent = 'Enregistré à ' + new Date().toLocaleTimeString('fr-FR', { hour: '2-digit', minute: '2-digit' });
                return d;
            })
            .catch(function (e) {
                etat.textContent = '';
                erreur(e && e.errors ? Object.values(e.errors).flat().join(' ') : (e && e.message) || 'Enregistrement impossible.');
                return Promise.reject(e);
            });
    }
    document.getElementById('nlEnregistrer')?.addEventListener('click', enregistrer);
    window.addEventListener('beforeunload', e => { if (modifie && !LECTURE_SEULE) { e.preventDefault(); e.returnValue = ''; } });

    // ── Publication (enregistre d'abord les modifications) ──
    const avantAction = () => modifie ? enregistrer() : Promise.resolve();
    function soumettre(id) {
        const f = document.getElementById(id); const c = f.querySelector('[name=compte_id]');
        if (c) c.value = document.getElementById('nlCompte')?.value || '';
        modifie = false; f.submit();
    }
    document.querySelectorAll('[data-action-form]').forEach(b => b.addEventListener('click', () => avantAction().then(() => {
        if (b.dataset.actionForm === 'nlFormPublier' && !confirm('Publier la newsletter dans l\'intranet sans l\'envoyer par mail ?')) return;
        soumettre(b.dataset.actionForm);
    }).catch(() => {})));
    document.getElementById('nlEnvoyer')?.addEventListener('click', () => avantAction().then(() =>
        fetch(URLS.compter, { headers: { Accept: 'application/json' } }).then(r => r.json()).then(function (d) {
            if (d.erreurs && d.erreurs.length) { erreur(d.erreurs.join(' ')); return; }
            if (!d.total) { erreur('Choisissez au moins un destinataire.'); return; }
            if (confirm('Envoyer la newsletter à ' + d.total + ' destinataire(s) (' + d.lots + ' envoi(s) en copie cachée) ?\nCette action est définitive.')) soumettre('nlFormEnvoyer');
        })
    ).catch(() => {}));
})();
</script>
@endpush
