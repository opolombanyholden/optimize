@extends('layouts.app')

@section('title', 'Bloc-notes')

@section('breadcrumb')
<ol class="breadcrumb mb-0">
    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Intranet</a></li>
    <li class="breadcrumb-item">Agenda</li>
    <li class="breadcrumb-item active">Bloc-notes</li>
</ol>
@endsection

@push('styles')
<link href="https://cdn.jsdelivr.net/npm/quill@2.0.2/dist/quill.snow.css" rel="stylesheet" integrity="sha384-VvSC4PGxeMkOaAmyuDGZECjY2dkqdO/IdBYBUK+BCYNc3WIvRxHLUzQ5OSgUaMA7" crossorigin="anonymous">
<style>
.bn { --trait:#E2E8F0; --gris:#64748B; --encre:#0F172A; display:grid; grid-template-columns:220px 330px 1fr; height:calc(100vh - 150px); min-height:520px;
      background:#fff; border:1px solid var(--trait); border-radius:14px; overflow:hidden; }
.bn-col { min-height:0; display:flex; flex-direction:column; }
/* Liste des notes repliable : la colonne devient une fine barre verticale */
.bn { transition:grid-template-columns .2s ease; }
.bn.liste-pliee { grid-template-columns:220px 46px 1fr; }
.bn-rail { display:none; flex:1; flex-direction:column; align-items:center; gap:.6rem; padding:.6rem 0; background:#F8FAFC; cursor:pointer; border:0; width:100%; color:#334155; }
.bn-rail:hover { background:#EEF2F6; }
.bn-rail .vertical { writing-mode:vertical-rl; transform:rotate(180deg); font-size:.8rem; font-weight:600; white-space:nowrap; overflow:hidden; text-overflow:ellipsis; max-height:60vh; }
.bn-rail .n { font-size:.7rem; background:#E0E7FF; color:#3730A3; border-radius:999px; padding:.05rem .45rem; font-weight:700; }
.bn.liste-pliee .bn-col-liste > :not(.bn-rail) { display:none; }
.bn.liste-pliee .bn-rail { display:flex; }
.bn-plier { padding:.15rem .45rem; }
@media (prefers-reduced-motion: reduce) { .bn { transition:none; } }
.bn-col + .bn-col { border-left:1px solid var(--trait); }

/* Dossiers */
.bn-dossiers { background:#F8FAFC; padding:.75rem .6rem; overflow:auto; }
.bn-nav { list-style:none; margin:0; padding:0; }
.bn-nav li { position:relative; }
.bn-nav button.bn-lien { width:100%; display:flex; align-items:center; gap:.55rem; border:0; background:none; text-align:left; padding:.45rem .6rem; border-radius:8px; font-size:.85rem; color:#334155; }
.bn-nav button.bn-lien:hover { background:#EEF2F6; }
.bn-nav button.bn-lien.actif { background:#E0E7FF; color:#3730A3; font-weight:600; }
.bn-nav .n { margin-left:auto; font-size:.72rem; color:var(--gris); }
.bn-nav .bn-lien.actif .n { color:#4338CA; }
.bn-nav .outils { position:absolute; right:.25rem; top:50%; transform:translateY(-50%); display:none; gap:.1rem; background:#EEF2F6; border-radius:6px; }
.bn-nav li:hover .outils, .bn-nav li:focus-within .outils { display:flex; }
.bn-nav .outils button { border:0; background:none; color:var(--gris); font-size:.72rem; padding:.2rem .35rem; }
.bn-nav .outils button:hover { color:var(--encre); }
.bn-titre-section { font-size:.66rem; text-transform:uppercase; letter-spacing:.08em; font-weight:700; color:#94A3B8; margin:.9rem .6rem .35rem; }

/* Liste */
.bn-tete { padding:.75rem .9rem; border-bottom:1px solid var(--trait); }
.bn-tete h2 { font-size:.95rem; font-weight:700; margin:0; }
.bn-liste { overflow:auto; padding:.6rem; flex:1; }
.bn-carte { display:block; width:100%; text-align:left; border:1px solid transparent; border-radius:10px; padding:.6rem .7rem .6rem .85rem; margin-bottom:.45rem;
            background:var(--fond); position:relative; color:var(--encre); transition:transform .12s, box-shadow .12s; }
.bn-carte::before { content:''; position:absolute; left:0; top:8px; bottom:8px; width:3px; border-radius:3px; background:var(--accent); }
.bn-carte:hover { box-shadow:0 6px 16px -12px rgba(15,23,42,.5); transform:translateY(-1px); }
.bn-carte.actif { border-color:var(--accent); box-shadow:0 0 0 1px var(--accent); }
.bn-carte .t { font-weight:600; font-size:.88rem; display:flex; gap:.4rem; align-items:center; }
.bn-carte .t .vide { color:#94A3B8; font-style:italic; font-weight:500; }
.bn-carte .x { font-size:.78rem; color:#475569; margin-top:.15rem; display:-webkit-box; -webkit-line-clamp:2; -webkit-box-orient:vertical; overflow:hidden; }
.bn-carte .d { font-size:.68rem; color:var(--gris); margin-top:.3rem; }
.bn-carte .epingle { color:var(--accent); font-size:.75rem; }
.bn-aucune { text-align:center; color:var(--gris); font-size:.86rem; padding:2.5rem 1rem; }

/* Éditeur */
.bn-editeur { background:var(--fond-page, #fff); transition:background .2s; }
.bn-barre { display:flex; align-items:center; gap:.5rem; padding:.55rem .8rem; border-bottom:1px solid var(--trait); flex-wrap:wrap; background:rgba(255,255,255,.7); }
.bn-barre select { max-width:180px; }
.bn-pastilles { display:flex; gap:.3rem; }
.bn-pastille { width:20px; height:20px; border-radius:50%; border:2px solid #fff; box-shadow:0 0 0 1px var(--trait); background:var(--fond); padding:0; }
.bn-pastille[aria-pressed="true"] { box-shadow:0 0 0 2px var(--accent); }
.bn-etat { margin-left:auto; font-size:.74rem; color:var(--gris); }
.bn-page { flex:1; overflow:auto; padding:1.2rem 1.6rem 2rem; }
.bn-page input.bn-titre { width:100%; border:0; background:transparent; font-size:1.45rem; font-weight:700; color:var(--encre); padding:0; margin-bottom:.4rem; }
.bn-page input.bn-titre:focus { outline:none; }
.bn-page .ql-toolbar.ql-snow { border:0; border-bottom:1px solid rgba(15,23,42,.08); padding:.3rem 0; margin-bottom:.4rem; }
.bn-page .ql-container.ql-snow { border:0; font-size:.98rem; font-family:inherit; }
.bn-page .ql-editor { padding:0; min-height:300px; line-height:1.65; }
.bn-page .ql-editor.ql-blank::before { left:0; font-style:normal; color:#94A3B8; }
.bn-accueil { flex:1; display:flex; flex-direction:column; align-items:center; justify-content:center; color:var(--gris); text-align:center; padding:2rem; }
.bn-accueil i { font-size:2.4rem; color:#CBD5E1; margin-bottom:.75rem; }
.bn-retour { display:none; }
/* Enregistrement d'une discussion */
.bn-micro.actif { background:#DC2626; color:#fff; border-color:#DC2626; }
.bn-rec { display:none; align-items:center; gap:.7rem; flex-wrap:wrap; padding:.55rem .9rem; background:#FEF2F2; border-bottom:1px solid #FECACA; font-size:.84rem; }
.bn-rec.visible { display:flex; }
.bn-rec .point { width:10px; height:10px; border-radius:50%; background:#DC2626; flex-shrink:0; animation:bn-pouls 1.4s ease-in-out infinite; }
.bn-rec.en-pause .point { animation:none; background:#94A3B8; }
@keyframes bn-pouls { 0%,100% { opacity:1; } 50% { opacity:.25; } }
.bn-rec .chrono { font-variant-numeric:tabular-nums; font-weight:700; color:#991B1B; }
.bn-rec .direct { flex:1 1 220px; min-width:0; color:#475569; font-style:italic; white-space:nowrap; overflow:hidden; text-overflow:ellipsis; }
.bn-rec .info { flex-basis:100%; font-size:.74rem; color:#7F1D1D; }
.bn-trans { display:none; align-items:center; gap:.7rem; padding:.55rem .9rem; background:#EEF2FF; border-bottom:1px solid #C7D2FE; font-size:.82rem; color:#3730A3; }
.bn-trans.visible { display:flex; }
.bn-cr { display:none; padding:.55rem .9rem; background:#F5F3FF; border-bottom:1px solid #DDD6FE; font-size:.82rem; color:#5B21B6; }
.bn-cr.visible { display:block; }
.bn-cr-apercu { white-space:pre-wrap; max-height:110px; overflow:auto; margin-top:.4rem; font-size:.78rem; color:#4C1D95; background:rgba(255,255,255,.6); border-radius:8px; padding:.3rem .5rem; }
.bn-cr-apercu:empty { display:none; }
.bn-audios { margin-top:1.5rem; padding-top:.9rem; border-top:1px dashed rgba(15,23,42,.15); }
.bn-audios h3 { font-size:.72rem; text-transform:uppercase; letter-spacing:.07em; color:var(--gris); font-weight:700; margin:0 0 .5rem; }
.bn-audio { display:flex; align-items:center; gap:.6rem; flex-wrap:wrap; padding:.45rem .55rem; background:rgba(255,255,255,.75); border:1px solid var(--trait); border-radius:10px; margin-bottom:.4rem; }
.bn-audio audio { height:34px; flex:1 1 240px; min-width:200px; }
.bn-audio .m { font-size:.74rem; color:var(--gris); }
@media (prefers-reduced-motion: reduce) { .bn-rec .point { animation:none; } }
.bn :focus-visible { outline:3px solid rgba(99,102,241,.45); outline-offset:2px; }
.bn .ql-editor:focus-visible, .bn input.bn-titre:focus-visible { outline:none; }
.bn-page .ql-snow .ql-picker.ql-header .ql-picker-label::before, .bn-page .ql-snow .ql-picker.ql-header .ql-picker-item::before { content:'Texte'; }
.bn-page .ql-snow .ql-picker.ql-header .ql-picker-label[data-value="2"]::before, .bn-page .ql-snow .ql-picker.ql-header .ql-picker-item[data-value="2"]::before { content:'Titre'; }
.bn-page .ql-snow .ql-picker.ql-header .ql-picker-label[data-value="3"]::before, .bn-page .ql-snow .ql-picker.ql-header .ql-picker-item[data-value="3"]::before { content:'Sous-titre'; }
.bn-page .ql-snow .ql-tooltip::before { content:'Lien :'; } .bn-page .ql-snow .ql-tooltip[data-mode=link]::before { content:'Adresse du lien :'; }
.bn-page .ql-snow .ql-tooltip a.ql-action::after { content:'Modifier'; } .bn-page .ql-snow .ql-tooltip.ql-editing a.ql-action::after { content:'Enregistrer'; }
.bn-page .ql-snow .ql-tooltip a.ql-remove::before { content:'Retirer'; }
.bn-page .ql-editor li[data-list="checked"] { color:#64748B; text-decoration:line-through; }

/* Mobile : un volet à la fois */
@media (max-width: 991.98px) {
  .bn, .bn.liste-pliee { grid-template-columns:1fr; height:calc(100vh - 130px); }
  .bn-plier { display:none; }
  .bn.liste-pliee .bn-col-liste > :not(.bn-rail) { display:revert; }
  .bn.liste-pliee .bn-rail { display:none; }
  .bn-col + .bn-col { border-left:0; }
  .bn[data-vue="dossiers"] .bn-col:not(.bn-dossiers), .bn[data-vue="liste"] .bn-col:not(.bn-col-liste), .bn[data-vue="editeur"] .bn-col:not(.bn-editeur) { display:none; }
  .bn-retour { display:inline-flex; }
}
</style>
@endpush

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div>
        <h1 class="h4 mb-1"><i class="fas fa-note-sticky me-2" style="color:#CA8A04;"></i>Bloc-notes</h1>
        <p class="text-muted mb-0" style="font-size:.85rem;">Vos notes personnelles, visibles par vous seul. Enregistrement automatique.</p>
    </div>
    <button type="button" class="btn btn-primary" data-nouvelle><i class="fas fa-plus me-1"></i>Nouvelle note</button>
</div>

<div class="bn" id="bn" data-vue="liste">
    {{-- Dossiers --}}
    <nav class="bn-col bn-dossiers" aria-label="Dossiers du bloc-notes">
        <ul class="bn-nav" id="bnNavFixe"></ul>
        <div class="bn-titre-section">Dossiers</div>
        <ul class="bn-nav" id="bnNavDossiers"></ul>
        <form class="px-1 mt-2" id="bnFormDossier" autocomplete="off">
            <div class="input-group input-group-sm">
                <input type="text" class="form-control" id="bnNomDossier" maxlength="80" placeholder="Nouveau dossier" aria-label="Nom du nouveau dossier">
                <button class="btn btn-outline-secondary" aria-label="Créer le dossier"><i class="fas fa-plus"></i></button>
            </div>
        </form>
    </nav>

    {{-- Liste des notes --}}
    <section class="bn-col bn-col-liste" aria-labelledby="bnTitreListe">
        <div class="bn-tete">
            <div class="d-flex align-items-center gap-2 mb-2">
                <button type="button" class="btn btn-sm btn-light bn-retour" data-vue-cible="dossiers" aria-label="Voir les dossiers"><i class="fas fa-folder"></i></button>
                <h2 id="bnTitreListe" class="flex-grow-1 text-truncate">Toutes les notes</h2>
                <span class="text-muted" style="font-size:.75rem;" id="bnCompte"></span>
                <button type="button" class="btn btn-sm btn-light bn-plier" id="bnPlier" aria-expanded="true" aria-controls="bnListe" title="Replier la liste des notes" aria-label="Replier la liste des notes"><i class="fas fa-angles-left"></i></button>
            </div>
            <input type="search" class="form-control form-control-sm" id="bnRecherche" placeholder="Rechercher dans les notes…" aria-label="Rechercher dans les notes">
        </div>
        <div class="bn-liste" id="bnListe" role="list"></div>
        <button type="button" class="bn-rail" id="bnDeplier" aria-expanded="false" aria-controls="bnListe" title="Déplier la liste des notes">
            <i class="fas fa-angles-right"></i>
            <span class="n" id="bnRailCompte"></span>
            <span class="vertical" id="bnRailTitre">Toutes les notes</span>
            <span class="visually-hidden">Déplier la liste des notes</span>
        </button>
    </section>

    {{-- Éditeur --}}
    <section class="bn-col bn-editeur" id="bnEditeur" aria-label="Note">
        <div class="bn-accueil" id="bnAccueil">
            <i class="fas fa-note-sticky"></i>
            <div class="fw-semibold" style="color:#334155;">Choisissez une note ou créez-en une</div>
            <div style="font-size:.85rem;">Idées, listes à cocher, comptes rendus rapides… tout reste privé.</div>
            <button type="button" class="btn btn-primary btn-sm mt-3" data-nouvelle><i class="fas fa-plus me-1"></i>Nouvelle note</button>
        </div>
        <div class="d-none flex-column h-100" id="bnZone" style="min-height:0;">
            <div class="bn-barre" id="bnBarre">
                <button type="button" class="btn btn-sm btn-light bn-retour" data-vue-cible="liste" aria-label="Retour à la liste"><i class="fas fa-arrow-left"></i></button>
                <select class="form-select form-select-sm" id="bnDossier" aria-label="Dossier de la note"></select>
                <div class="bn-pastilles" role="group" aria-label="Couleur de la note" id="bnCouleurs"></div>
                <div class="btn-group">
                    <button type="button" class="btn btn-sm btn-light bn-micro" id="bnMicro" title="Enregistrer une discussion et la transcrire dans la note (Whisper, sur votre ordinateur)"><i class="fas fa-microphone me-1"></i><span>Enregistrer</span></button>
                    <button type="button" class="btn btn-sm btn-light dropdown-toggle dropdown-toggle-split" data-bs-toggle="dropdown" aria-expanded="false" aria-label="Qualité de la transcription"></button>
                    <div class="dropdown-menu p-2" style="min-width:290px;font-size:.82rem;">
                        <div class="fw-semibold mb-1">Qualité de la transcription (Whisper)</div>
                        <div class="list-group">
                            <button type="button" class="list-group-item list-group-item-action py-1" data-modele="standard"><strong>Standard</strong> — rapide, modèle d'environ 77 Mo</button>
                            <button type="button" class="list-group-item list-group-item-action py-1" data-modele="precis"><strong>Précise</strong> — meilleure en français, environ 250 Mo, plus lente</button>
                        </div>
                        <div class="text-muted mt-2" style="font-size:.74rem;">Le modèle est téléchargé une fois puis gardé par le navigateur. La transcription se fait sur votre ordinateur : l'audio n'est envoyé à aucun service.</div>
                    </div>
                </div>
                <button type="button" class="btn btn-sm btn-light" id="bnCr" title="Générer le compte rendu de la discussion à partir de la transcription (modèle open source, sur votre ordinateur)"><i class="fas fa-wand-magic-sparkles me-1"></i>Compte rendu</button>
                <button type="button" class="btn btn-sm btn-light" id="bnEpingler" aria-pressed="false" title="Épingler en haut de la liste"><i class="fas fa-thumbtack"></i></button>
                <button type="button" class="btn btn-sm btn-light text-danger" id="bnSupprimer" title="Mettre à la corbeille" aria-label="Mettre la note à la corbeille"><i class="fas fa-trash"></i></button>
                <span class="bn-etat" id="bnEtat" aria-live="polite"></span>
            </div>
            <div class="bn-barre d-none" id="bnBarreCorbeille">
                <button type="button" class="btn btn-sm btn-light bn-retour" data-vue-cible="liste" aria-label="Retour à la liste"><i class="fas fa-arrow-left"></i></button>
                <span class="text-muted" style="font-size:.82rem;"><i class="fas fa-trash me-1"></i>Note dans la corbeille</span>
                <button type="button" class="btn btn-sm btn-success ms-auto" id="bnRestaurer"><i class="fas fa-rotate-left me-1"></i>Restaurer</button>
                <button type="button" class="btn btn-sm btn-outline-danger" id="bnEffacer"><i class="fas fa-trash me-1"></i>Supprimer définitivement</button>
            </div>
            <div class="bn-rec" id="bnRec" role="status" aria-live="polite">
                <span class="point" aria-hidden="true"></span>
                <span class="chrono" id="bnChrono">00:00</span>
                <span class="direct" id="bnDirect">À l'écoute…</span>
                <button type="button" class="btn btn-sm btn-outline-secondary" id="bnPause"><i class="fas fa-pause me-1"></i>Pause</button>
                <button type="button" class="btn btn-sm btn-danger" id="bnTerminer"><i class="fas fa-stop me-1"></i>Terminer</button>
                <span class="info d-none" id="bnRecInfo"></span>
            </div>
            <div class="bn-trans" id="bnTrans" role="status" aria-live="polite">
                <i class="fas fa-closed-captioning"></i>
                <div class="flex-grow-1" style="min-width:0;">
                    <div id="bnTransTexte">Transcription…</div>
                    <div class="progress mt-1" style="height:5px;"><div class="progress-bar" id="bnTransBarre" style="width:0%"></div></div>
                </div>
            </div>
            <div class="bn-cr" id="bnCrPanneau" role="status" aria-live="polite">
                <div class="d-flex align-items-center gap-2">
                    <i class="fas fa-wand-magic-sparkles"></i>
                    <div class="flex-grow-1" style="min-width:0;">
                        <div id="bnCrTexte">Compte rendu…</div>
                        <div class="progress mt-1" style="height:5px;"><div class="progress-bar" id="bnCrBarre" style="width:0%;background:#7C3AED;"></div></div>
                    </div>
                    <button type="button" class="btn btn-sm btn-outline-secondary" id="bnCrAnnuler">Annuler</button>
                </div>
                <div class="bn-cr-apercu" id="bnCrApercu" aria-label="Aperçu du compte rendu en cours de rédaction"></div>
            </div>
            <div class="bn-page">
                <input type="text" class="bn-titre" id="bnTitre" maxlength="200" placeholder="Titre" aria-label="Titre de la note">
                <div id="bnTexte"></div>
                <div class="bn-audios d-none" id="bnAudios">
                    <h3><i class="fas fa-headphones me-1"></i>Enregistrements</h3>
                    <div id="bnAudiosListe"></div>
                </div>
            </div>
        </div>
    </section>
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/quill@2.0.2/dist/quill.js" integrity="sha384-hcxmSutM10NL6iGBAA0LStIhy+kWJxfrhqWVMRuABZH5Vqztexq2nBz/Xnfllly9" crossorigin="anonymous"></script>
<script>
(function () {
    const CSRF = document.querySelector('meta[name="csrf-token"]').content;
    const BASE = @json(url('intranet/bloc-notes'));
    const COULEURS = @json(\App\Models\Intranet\Note::COULEURS);
    let notes = @json($notes);
    let corbeille = @json($corbeille);
    let dossiers = @json($dossiers);
    let filtre = 'toutes';       // toutes | epinglees | sans | corbeille | dossier:ID
    let courante = null;         // note ouverte (copie de travail)
    let minuterie = null, enCours = Promise.resolve(), chargement = false;

    const $ = id => document.getElementById(id);
    const bn = $('bn');
    const api = (methode, chemin, corps) => fetch(BASE + chemin, {
        method: methode, headers: { 'X-CSRF-TOKEN': CSRF, Accept: 'application/json', 'Content-Type': 'application/json' },
        body: corps ? JSON.stringify(corps) : undefined,
    }).then(r => r.ok ? r.json() : r.json().catch(() => ({})).then(e => Promise.reject(e)));
    const quand = iso => {
        if (!iso) return '';
        const d = new Date(iso), s = (Date.now() - d) / 1000;
        if (s < 60) return "à l'instant";
        if (s < 3600) return 'il y a ' + Math.floor(s / 60) + ' min';
        if (d.toDateString() === new Date().toDateString()) return "aujourd'hui à " + d.toLocaleTimeString('fr-FR', { hour: '2-digit', minute: '2-digit' });
        return d.toLocaleDateString('fr-FR', { day: 'numeric', month: 'short', year: d.getFullYear() === new Date().getFullYear() ? undefined : 'numeric' });
    };
    const vue = v => { bn.dataset.vue = v; };

    // ── Éditeur ──
    const quill = new Quill('#bnTexte', {
        theme: 'snow', placeholder: 'Écrivez votre note… (@_ pour citer un contenu de l\'ERP)',
        modules: { toolbar: [[{ header: [2, 3, false] }], ['bold', 'italic', 'underline', 'strike'], [{ list: 'check' }, { list: 'bullet' }, { list: 'ordered' }], ['blockquote', 'link'], ['clean']] },
    });
    if (window.MentionsErp) MentionsErp.quill(quill, { url: document.getElementById('mentionsErpScript')?.dataset.mentionUrl });

    // ── Navigation (dossiers) ──
    function compte(f) {
        if (f === 'toutes') return notes.length;
        if (f === 'epinglees') return notes.filter(n => n.epinglee).length;
        if (f === 'sans') return notes.filter(n => !n.dossier_id).length;
        if (f === 'corbeille') return corbeille.length;
        return notes.filter(n => 'dossier:' + n.dossier_id === f).length;
    }
    function lienNav(f, icone, libelle) {
        const li = document.createElement('li');
        const b = document.createElement('button'); b.type = 'button'; b.className = 'bn-lien' + (filtre === f ? ' actif' : '');
        b.innerHTML = '<i class="fas ' + icone + ' fa-fw"></i>';
        const t = document.createElement('span'); t.className = 'text-truncate'; t.textContent = libelle; b.appendChild(t);
        const n = document.createElement('span'); n.className = 'n'; n.textContent = compte(f) || ''; b.appendChild(n);
        b.addEventListener('click', () => { filtre = f; plier(false); rendre(); vue('liste'); });
        li.appendChild(b);
        return li;
    }
    function rendreNav() {
        const fixe = $('bnNavFixe'); fixe.textContent = '';
        fixe.append(lienNav('toutes', 'fa-note-sticky', 'Toutes les notes'), lienNav('epinglees', 'fa-thumbtack', 'Épinglées'), lienNav('sans', 'fa-inbox', 'Sans dossier'), lienNav('corbeille', 'fa-trash', 'Corbeille'));
        const ul = $('bnNavDossiers'); ul.textContent = '';
        dossiers.forEach(function (d) {
            const li = lienNav('dossier:' + d.id, 'fa-folder', d.nom);
            const o = document.createElement('span'); o.className = 'outils';
            const ren = document.createElement('button'); ren.type = 'button'; ren.innerHTML = '<i class="fas fa-pen"></i>'; ren.setAttribute('aria-label', 'Renommer le dossier ' + d.nom);
            ren.addEventListener('click', function (e) {
                e.stopPropagation();
                const nom = prompt('Nouveau nom du dossier :', d.nom); if (!nom || !nom.trim()) return;
                api('PUT', '/dossiers/' + d.id, { nom: nom.trim() }).then(r => { d.nom = r.dossier.nom; rendre(); });
            });
            const sup = document.createElement('button'); sup.type = 'button'; sup.innerHTML = '<i class="fas fa-trash"></i>'; sup.setAttribute('aria-label', 'Supprimer le dossier ' + d.nom);
            sup.addEventListener('click', function (e) {
                e.stopPropagation();
                if (!confirm('Supprimer le dossier « ' + d.nom + ' » ? Ses notes sont conservées, sans dossier.')) return;
                api('DELETE', '/dossiers/' + d.id).then(() => {
                    dossiers = dossiers.filter(x => x.id !== d.id);
                    [...notes, ...corbeille].forEach(n => { if (n.dossier_id === d.id) n.dossier_id = null; });
                    if (filtre === 'dossier:' + d.id) filtre = 'toutes';
                    rendre();
                });
            });
            o.append(ren, sup); li.appendChild(o); ul.appendChild(li);
        });
        // Liste de choix du dossier dans l'éditeur
        const sel = $('bnDossier'); const v = sel.value; sel.textContent = '';
        sel.appendChild(new Option('Sans dossier', ''));
        dossiers.forEach(d => sel.appendChild(new Option(d.nom, d.id)));
        sel.value = courante ? (courante.dossier_id || '') : v;
    }
    $('bnFormDossier').addEventListener('submit', function (e) {
        e.preventDefault();
        const nom = $('bnNomDossier').value.trim(); if (!nom) return;
        api('POST', '/dossiers', { nom }).then(r => { dossiers.push(r.dossier); $('bnNomDossier').value = ''; filtre = 'dossier:' + r.dossier.id; rendre(); });
    });

    // ── Liste des notes ──
    function titreFiltre() {
        return { toutes: 'Toutes les notes', epinglees: 'Épinglées', sans: 'Sans dossier', corbeille: 'Corbeille' }[filtre]
            || (dossiers.find(d => 'dossier:' + d.id === filtre) || {}).nom || 'Notes';
    }
    function visibles() {
        const q = $('bnRecherche').value.trim().toLowerCase();
        let l = filtre === 'corbeille' ? corbeille : notes.filter(n =>
            filtre === 'toutes' || (filtre === 'epinglees' && n.epinglee) || (filtre === 'sans' && !n.dossier_id) || 'dossier:' + n.dossier_id === filtre);
        if (q) l = l.filter(n => n.texte.includes(q));
        return filtre === 'corbeille' ? l : [...l].sort((a, b) => (b.epinglee - a.epinglee) || (b.modifiee || '').localeCompare(a.modifiee || ''));
    }
    function rendreListe() {
        const l = visibles(), zone = $('bnListe'); zone.textContent = '';
        $('bnTitreListe').textContent = titreFiltre();
        $('bnCompte').textContent = l.length + ' note' + (l.length > 1 ? 's' : '');
        $('bnRailTitre').textContent = titreFiltre(); $('bnRailCompte').textContent = l.length;
        if (filtre === 'corbeille' && corbeille.length) {
            const v = document.createElement('button'); v.type = 'button'; v.className = 'btn btn-sm btn-outline-danger w-100 mb-2'; v.innerHTML = '<i class="fas fa-broom me-1"></i>Vider la corbeille';
            v.addEventListener('click', () => { if (confirm('Supprimer définitivement les ' + corbeille.length + ' note(s) de la corbeille ?')) api('DELETE', '/corbeille').then(() => { corbeille = []; if (courante && courante.supprimee) fermer(); rendre(); }); });
            zone.appendChild(v);
        }
        if (!l.length) {
            const d = document.createElement('div'); d.className = 'bn-aucune';
            d.textContent = $('bnRecherche').value.trim() ? 'Aucune note ne correspond à la recherche.' : (filtre === 'corbeille' ? 'La corbeille est vide.' : 'Aucune note ici pour l\'instant.');
            zone.appendChild(d); return;
        }
        l.forEach(function (n) {
            const c = COULEURS[n.couleur] || COULEURS.jaune;
            const b = document.createElement('button'); b.type = 'button'; b.className = 'bn-carte' + (courante && courante.id === n.id ? ' actif' : ''); b.setAttribute('role', 'listitem');
            b.style.setProperty('--fond', c[0]); b.style.setProperty('--accent', c[1]);
            const t = document.createElement('div'); t.className = 't';
            if (n.epinglee) { const e = document.createElement('i'); e.className = 'fas fa-thumbtack epingle'; e.setAttribute('aria-label', 'Épinglée'); t.appendChild(e); }
            const tt = document.createElement('span'); tt.className = 'text-truncate' + (n.titre ? '' : ' vide'); tt.textContent = n.titre || 'Sans titre'; t.appendChild(tt);
            const x = document.createElement('div'); x.className = 'x'; x.textContent = n.extrait || '';
            const d = document.createElement('div'); d.className = 'd'; d.textContent = filtre === 'corbeille' ? 'Supprimée ' + quand(n.supprimee) : quand(n.modifiee);
            b.append(t, x, d);
            b.addEventListener('click', () => ouvrir(n));
            zone.appendChild(b);
        });
    }
    $('bnRecherche').addEventListener('input', rendreListe);
    function rendre() { rendreNav(); rendreListe(); }

    // ── Ouverture / enregistrement ──
    function appliquerCouleur(cle) {
        const c = COULEURS[cle] || COULEURS.jaune;
        $('bnEditeur').style.setProperty('--fond-page', 'color-mix(in srgb, ' + c[0] + ' 45%, #fff)');
        $('bnCouleurs').querySelectorAll('.bn-pastille').forEach(p => p.setAttribute('aria-pressed', p.dataset.couleur === cle ? 'true' : 'false'));
        $('bnCouleurs').style.setProperty('--accent', c[1]);
    }
    Object.entries(COULEURS).forEach(function ([cle, c]) {
        const p = document.createElement('button'); p.type = 'button'; p.className = 'bn-pastille'; p.dataset.couleur = cle;
        p.style.setProperty('--fond', c[0]); p.setAttribute('aria-label', 'Couleur ' + cle); p.setAttribute('aria-pressed', 'false');
        p.addEventListener('click', () => { if (!courante) return; courante.couleur = cle; appliquerCouleur(cle); planifier(true); });
        $('bnCouleurs').appendChild(p);
    });

    function ouvrir(n) {
        arreterEnregistrement().then(flush).then(function () {
            courante = { ...n };
            chargement = true;
            $('bnAccueil').classList.add('d-none'); $('bnZone').classList.remove('d-none'); $('bnZone').classList.add('d-flex');
            $('bnTitre').value = n.titre || '';
            quill.setContents([]); if (n.contenu) quill.clipboard.dangerouslyPasteHTML(n.contenu);
            const enCorbeille = !!n.supprimee;
            quill.enable(!enCorbeille); $('bnTitre').readOnly = enCorbeille;
            $('bnBarre').classList.toggle('d-none', enCorbeille); $('bnBarreCorbeille').classList.toggle('d-none', !enCorbeille);
            $('bnDossier').value = n.dossier_id || '';
            $('bnEpingler').setAttribute('aria-pressed', n.epinglee ? 'true' : 'false'); $('bnEpingler').classList.toggle('btn-warning', !!n.epinglee);
            appliquerCouleur(n.couleur || 'jaune');
            $('bnEtat').textContent = n.id ? 'Modifiée ' + quand(n.modifiee) : 'Nouvelle note';
            $('bnMicro').disabled = enCorbeille;
            rendreAudios();
            chargement = false;
            rendreListe(); vue('editeur');
            if (!n.id) $('bnTitre').focus();
        });
    }
    function fermer() { courante = null; $('bnZone').classList.add('d-none'); $('bnZone').classList.remove('d-flex'); $('bnAccueil').classList.remove('d-none'); vue('liste'); }

    function nouvelle() {
        const dossier = filtre.startsWith('dossier:') ? +filtre.slice(8) : null;
        if (filtre === 'corbeille') filtre = 'toutes';
        ouvrir({ id: null, titre: '', contenu: '', couleur: 'jaune', epinglee: filtre === 'epinglees', dossier_id: dossier, texte: '' });
    }
    document.querySelectorAll('[data-nouvelle]').forEach(b => b.addEventListener('click', nouvelle));

    function donnees() {
        const html = quill.root.innerHTML;
        return { titre: $('bnTitre').value, contenu: html === '<p><br></p>' ? '' : html, couleur: courante.couleur, epinglee: !!courante.epinglee, dossier_id: courante.dossier_id || null };
    }
    function planifier(immediat) {
        if (!courante || chargement || courante.supprimee) return;
        $('bnEtat').textContent = 'Modifications…';
        clearTimeout(minuterie);
        minuterie = setTimeout(enregistrer, immediat ? 50 : 700);
    }
    function enregistrer() {
        clearTimeout(minuterie); minuterie = null;
        if (!courante) return enCours;
        const cible = courante, d = donnees();
        // Note neuve jamais remplie : rien à créer
        if (!cible.id && !d.titre.trim() && !d.contenu) return enCours;
        enCours = enCours.then(() => (cible.id ? api('PUT', '/notes/' + cible.id, d) : api('POST', '/notes', d)).then(function (r) {
            Object.assign(cible, r.note);
            const i = notes.findIndex(n => n.id === r.note.id);
            if (i >= 0) notes[i] = r.note; else notes.unshift(r.note);
            if (courante === cible) $('bnEtat').textContent = 'Enregistrée ' + quand(r.note.modifiee);
            rendre();
        }).catch(function (e) { $('bnEtat').textContent = (e && e.message) || 'Échec de l\'enregistrement — vérifiez la connexion'; }));
        return enCours;
    }
    function flush() { return minuterie ? enregistrer() : enCours; }
    $('bnTitre').addEventListener('input', () => planifier());
    quill.on('text-change', (d, o, source) => { if (source === 'user') planifier(); });
    $('bnDossier').addEventListener('change', function () { if (!courante) return; courante.dossier_id = this.value ? +this.value : null; planifier(true); });
    $('bnEpingler').addEventListener('click', function () {
        if (!courante) return; courante.epinglee = !courante.epinglee;
        this.setAttribute('aria-pressed', courante.epinglee ? 'true' : 'false'); this.classList.toggle('btn-warning', courante.epinglee); planifier(true);
    });
    $('bnSupprimer').addEventListener('click', function () {
        if (!courante) return;
        if (!courante.id) { fermer(); return; }
        const id = courante.id;
        flush().then(() => api('DELETE', '/notes/' + id)).then(function (r) {
            notes = notes.filter(n => n.id !== id); corbeille.unshift(r.note); fermer(); rendre();
        });
    });
    $('bnRestaurer').addEventListener('click', function () {
        const id = courante.id;
        api('POST', '/corbeille/' + id + '/restaurer').then(function (r) {
            corbeille = corbeille.filter(n => n.id !== id); notes.unshift(r.note); filtre = 'toutes'; ouvrir(r.note); rendre();
        });
    });
    $('bnEffacer').addEventListener('click', function () {
        if (!confirm('Supprimer définitivement cette note ?')) return;
        const id = courante.id;
        api('DELETE', '/corbeille/' + id).then(() => { corbeille = corbeille.filter(n => n.id !== id); fermer(); rendre(); });
    });
    document.querySelectorAll('[data-vue-cible]').forEach(b => b.addEventListener('click', () => { flush(); vue(b.dataset.vueCible); }));
    // Enregistre avant de quitter la page
    window.addEventListener('beforeunload', function (e) { if (minuterie || rec.actif) { if (minuterie) enregistrer(); e.preventDefault(); e.returnValue = ''; } });

    // ══ Enregistrement d'une discussion + transcription locale par Whisper (open source) ══
    const URL_AUDIO = id => BASE + '/notes/' + id + '/audios';
    const URL_WORKER = @json(asset('js/transcription-worker.js')) + '?v=' + @json(@filemtime(public_path('js/transcription-worker.js')));
    const DUREE_MAX = 80 * 60;                       // 80 min ≈ 20 Mo en Opus 32 kb/s
    const MODELES = {
        standard: { id: 'onnx-community/whisper-base',  libelle: 'Standard', taille: 'environ 77 Mo' },
        precis:   { id: 'onnx-community/whisper-small', libelle: 'Précise',  taille: 'environ 250 Mo' },
    };
    const rec = { actif: false, pause: false, flux: null, enreg: null, morceaux: [], debut: 0, cumul: 0, tic: null, note: null, mime: '' };
    const deuxChiffres = n => String(n).padStart(2, '0');
    const chrono = s => (s >= 3600 ? Math.floor(s / 3600) + ':' : '') + deuxChiffres(Math.floor(s / 60) % 60) + ':' + deuxChiffres(Math.floor(s % 60));
    const ecoule = () => Math.floor((rec.cumul + (rec.pause ? 0 : Date.now() - rec.debut)) / 1000);

    function rendreAudios() {
        const zone = $('bnAudiosListe'); zone.textContent = '';
        const liste = (courante && courante.audios) || [];
        $('bnAudios').classList.toggle('d-none', !liste.length);
        liste.forEach(function (a) {
            const l = document.createElement('div'); l.className = 'bn-audio';
            const lecteur = document.createElement('audio'); lecteur.controls = true; lecteur.preload = 'none'; lecteur.src = a.url;
            const m = document.createElement('span'); m.className = 'm';
            m.textContent = new Date(a.cree).toLocaleString('fr-FR', { day: 'numeric', month: 'short', hour: '2-digit', minute: '2-digit' }) + (a.duree ? ' · ' + chrono(a.duree) : '') + ' · ' + (a.taille / 1048576).toLocaleString('fr-FR', { maximumFractionDigits: 1 }) + ' Mo';
            const tr = document.createElement('button'); tr.type = 'button'; tr.className = 'btn btn-sm btn-outline-primary py-0'; tr.innerHTML = '<i class="fas fa-closed-captioning me-1"></i>Transcrire';
            tr.title = 'Transcrire cet enregistrement dans la note (Whisper, sur votre ordinateur)';
            tr.disabled = !!(courante && courante.supprimee);
            tr.addEventListener('click', function () {
                const noteId = courante.id, quandA = new Date(a.cree);
                tr.disabled = true;
                fetch(a.url, { credentials: 'same-origin' }).then(r => r.ok ? r.blob() : Promise.reject())
                    .then(blob => transcrire(blob, noteId, '🎙 Transcription de l\'enregistrement du ' + quandA.toLocaleString('fr-FR', { day: 'numeric', month: 'long', hour: '2-digit', minute: '2-digit' })))
                    .catch(() => alert('Enregistrement introuvable.'))
                    .finally(() => { tr.disabled = false; });
            });
            const sup = document.createElement('button'); sup.type = 'button'; sup.className = 'btn btn-sm btn-link text-danger p-0'; sup.innerHTML = '<i class="fas fa-trash"></i>';
            sup.setAttribute('aria-label', 'Supprimer cet enregistrement');
            sup.disabled = !!(courante && courante.supprimee);
            sup.addEventListener('click', function () {
                if (!confirm('Supprimer cet enregistrement audio ? La transcription reste dans la note.')) return;
                api('DELETE', '/audios/' + a.id).then(r => { majNote(r.note); rendreAudios(); });
            });
            l.append(lecteur, m, tr, sup); zone.appendChild(l);
        });
    }
    function majNote(n) {
        const i = notes.findIndex(x => x.id === n.id); if (i >= 0) notes[i] = n;
        if (courante && courante.id === n.id) { courante.audios = n.audios; }
    }

    // Texte ajouté à la fin de la note ouverte (enregistré automatiquement)
    function ajouterTexte(texte, gras) {
        const fin = quill.getLength() - 1;
        quill.insertText(fin, (fin > 0 ? '\n' : '') + texte, 'api');
        quill.formatText(quill.getLength() - 1 - texte.length, texte.length, { bold: !!gras }, 'api');
        planifier();
    }
    function info(t) { $('bnRecInfo').textContent = t; $('bnRecInfo').classList.toggle('d-none', !t); }

    // ── Choix du modèle (mémorisé) ──
    function modeleChoisi() { try { return MODELES[localStorage.getItem('blocNotes.modele')] ? localStorage.getItem('blocNotes.modele') : 'standard'; } catch (e) { return 'standard'; } }
    document.querySelectorAll('[data-modele]').forEach(function (b) {
        b.addEventListener('click', function () { try { localStorage.setItem('blocNotes.modele', b.dataset.modele); } catch (e) {} majModele(); });
    });
    function majModele() {
        const m = modeleChoisi();
        document.querySelectorAll('[data-modele]').forEach(b => b.classList.toggle('active', b.dataset.modele === m));
    }
    majModele();

    // ── Transcription : file d'attente, une à la fois, dans un Worker ──
    let travailleur = null, fileTranscription = Promise.resolve(), numero = 0;
    function lePanneau(visible) { $('bnTrans').classList.toggle('visible', visible); }
    function etatTrans(texte, pourcent) {
        $('bnTransTexte').textContent = texte;
        $('bnTransBarre').style.width = (pourcent == null ? 100 : pourcent) + '%';
        $('bnTransBarre').classList.toggle('progress-bar-animated', pourcent == null);
        $('bnTransBarre').classList.toggle('progress-bar-striped', pourcent == null);
    }
    async function audioEnPcm(blob) {
        // Décodage + rééchantillonnage en 16 kHz mono (format attendu par Whisper)
        const Ctx = window.AudioContext || window.webkitAudioContext;
        const ctx = new Ctx({ sampleRate: 16000 });
        try {
            const tampon = await ctx.decodeAudioData(await blob.arrayBuffer());
            if (tampon.numberOfChannels === 1) return tampon.getChannelData(0).slice();
            const a = tampon.getChannelData(0), b = tampon.getChannelData(1), m = new Float32Array(a.length);
            for (let i = 0; i < a.length; i++) m[i] = (a[i] + b[i]) / 2;
            return m;
        } finally { ctx.close(); }
    }
    function transcrire(blob, noteId, entete) {
        fileTranscription = fileTranscription.then(() => executer(blob, noteId, entete)).catch(() => {});
        return fileTranscription;
    }
    function executer(blob, noteId, entete) {
        return new Promise(async function (fini) {
            const id = ++numero, modele = MODELES[modeleChoisi()];
            const enAttente = [];          // phrases à ajouter côté serveur si la note n'est plus ouverte
            let nb = 0, enteteFait = false;
            lePanneau(true); etatTrans('Préparation de l\'audio…', null);
            let audio;
            try { audio = await audioEnPcm(blob); }
            catch (e) { etatTrans('Format audio non lisible par ce navigateur : transcription impossible.', 0); setTimeout(() => lePanneau(false), 6000); fini(); return; }
            if (!travailleur) travailleur = new Worker(URL_WORKER, { type: 'module' });
            const ouverte = () => courante && courante.id === noteId && !courante.supprimee;
            const ajouter = function (ligne, gras) {
                if (ouverte()) ajouterTexte(ligne, gras); else enAttente.push({ ligne, gras });
            };
            const ecoute = function (ev) {
                const d = ev.data; if (d.id !== id) return;
                if (d.type === 'modele') d.progression >= 100
                    ? etatTrans('Préparation du modèle sur votre ordinateur (première utilisation : jusqu\'à une minute)…', null)
                    : etatTrans('Téléchargement du modèle Whisper « ' + modele.libelle + ' » (' + modele.taille + ', une seule fois)… ' + d.progression + ' %', d.progression);
                else if (d.type === 'avancement') etatTrans('Transcription en cours sur votre ordinateur… ' + (d.total > 1 ? d.fait + ' / ' + d.total + ' min' : ''), d.total ? Math.round(d.fait / d.total * 100) : null);
                else if (d.type === 'segment') {
                    if (!enteteFait && entete) { ajouter(entete, true); enteteFait = true; }
                    ajouter('[' + chrono(Math.floor(d.debut)) + '] ' + d.texte.charAt(0).toUpperCase() + d.texte.slice(1), false);
                    nb++;
                }
                else if (d.type === 'fini' || d.type === 'erreur') {
                    travailleur.removeEventListener('message', ecoute);
                    const conclure = function () {
                        etatTrans(d.type === 'erreur' ? 'Échec de la transcription : ' + d.message : (nb ? 'Transcription terminée : ' + nb + ' passage(s) ajouté(s) à la note.' : 'Aucune parole détectée dans l\'enregistrement.'), d.type === 'erreur' ? 0 : 100);
                        setTimeout(() => lePanneau(false), d.type === 'erreur' ? 10000 : 5000);
                        fini();
                    };
                    // Phrases restées en attente : dans l'éditeur si la note est rouverte, sinon ajoutées par le serveur
                    if (enAttente.length && ouverte()) { enAttente.forEach(p => ajouterTexte(p.ligne, p.gras)); conclure(); }
                    else if (enAttente.length) {
                        const titre = enAttente[0].gras ? enAttente.shift().ligne : null;
                        api('POST', '/notes/' + noteId + '/transcription', { entete: titre, lignes: enAttente.map(p => p.ligne) })
                            .then(r => { const i = notes.findIndex(x => x.id === r.note.id); if (i >= 0) notes[i] = r.note; rendreListe(); })
                            .finally(conclure);
                    } else conclure();
                }
            };
            travailleur.addEventListener('message', ecoute);
            travailleur.postMessage({ id, audio, modele: modele.id, langue: 'french' }, [audio.buffer]);
        });
    }

    async function demarrer() {
        if (!courante || courante.supprimee || rec.actif) return;
        if (!navigator.mediaDevices || !window.MediaRecorder) { alert('Votre navigateur ne permet pas d\'enregistrer le son.'); return; }
        try {
            rec.flux = await navigator.mediaDevices.getUserMedia({ audio: { echoCancellation: true, noiseSuppression: true } });
        } catch (e) {
            alert(e && e.name === 'NotAllowedError'
                ? 'Accès au micro refusé. Autorisez le micro pour ce site (icône à gauche de l\'adresse), puis réessayez.'
                : 'Aucun micro disponible.');
            return;
        }
        // La note doit exister pour y attacher l'enregistrement
        const quandDebut = new Date();
        const entete = 'Discussion du ' + quandDebut.toLocaleDateString('fr-FR', { weekday: 'long', day: 'numeric', month: 'long' }) + ' à ' + quandDebut.toLocaleTimeString('fr-FR', { hour: '2-digit', minute: '2-digit' });
        if (!$('bnTitre').value.trim()) $('bnTitre').value = entete;
        ajouterTexte('🎙 ' + entete, true);
        await enregistrer();
        if (!courante.id) { rec.flux.getTracks().forEach(t => t.stop()); alert('La note n\'a pas pu être enregistrée.'); return; }
        rec.note = courante;

        rec.mime = ['audio/webm;codecs=opus', 'audio/ogg;codecs=opus', 'audio/webm', 'audio/mp4'].find(t => MediaRecorder.isTypeSupported(t)) || '';
        rec.enreg = new MediaRecorder(rec.flux, rec.mime ? { mimeType: rec.mime, audioBitsPerSecond: 32000 } : {});
        rec.morceaux = [];
        rec.enreg.ondataavailable = e => { if (e.data && e.data.size) rec.morceaux.push(e.data); };
        rec.enreg.start(1000);
        Object.assign(rec, { actif: true, pause: false, debut: Date.now(), cumul: 0 });

        $('bnDirect').textContent = 'Enregistrement en cours — la transcription sera faite à la fin, sur votre ordinateur.';
        info('');
        $('bnRec').classList.add('visible'); $('bnRec').classList.remove('en-pause');
        $('bnMicro').classList.add('actif'); $('bnMicro').querySelector('span').textContent = 'En cours';
        $('bnPause').innerHTML = '<i class="fas fa-pause me-1"></i>Pause';
        rec.tic = setInterval(function () {
            const s = ecoule(); $('bnChrono').textContent = chrono(s);
            if (s >= DUREE_MAX) { info('Durée maximale atteinte (80 min) : enregistrement terminé.'); terminer(); }
        }, 500);
    }

    function basculerPause() {
        if (!rec.actif) return;
        if (!rec.pause) {
            rec.pause = true; rec.cumul += Date.now() - rec.debut; rec.enreg.pause();
            $('bnRec').classList.add('en-pause'); $('bnPause').innerHTML = '<i class="fas fa-play me-1"></i>Reprendre'; $('bnDirect').textContent = 'En pause';
        } else {
            rec.pause = false; rec.debut = Date.now(); rec.enreg.resume();
            $('bnRec').classList.remove('en-pause'); $('bnPause').innerHTML = '<i class="fas fa-pause me-1"></i>Pause'; $('bnDirect').textContent = 'Enregistrement en cours…';
        }
    }

    function terminer() {
        if (!rec.actif) return Promise.resolve();
        const duree = ecoule(), note = rec.note;
        rec.actif = false; clearInterval(rec.tic);
        $('bnMicro').classList.remove('actif'); $('bnMicro').querySelector('span').textContent = 'Enregistrer';
        $('bnDirect').textContent = 'Envoi de l\'enregistrement…';
        return new Promise(function (fini) {
            rec.enreg.onstop = function () {
                rec.flux.getTracks().forEach(t => t.stop());
                const blob = new Blob(rec.morceaux, { type: (rec.mime || 'audio/webm').split(';')[0] });
                const fd = new FormData();
                fd.append('audio', blob, 'discussion.' + (blob.type.includes('ogg') ? 'ogg' : blob.type.includes('mp4') ? 'm4a' : 'webm'));
                fd.append('duree', duree);
                fetch(URL_AUDIO(note.id), { method: 'POST', headers: { 'X-CSRF-TOKEN': CSRF, Accept: 'application/json' }, body: fd })
                    .then(r => r.ok ? r.json() : r.json().catch(() => ({})).then(e => Promise.reject(e)))
                    .then(function (r) { majNote(r.note); if (courante && courante.id === note.id) rendreAudios(); $('bnRec').classList.remove('visible'); info(''); })
                    .catch(function (e) { info('L\'enregistrement audio n\'a pas pu être envoyé' + (e && e.message ? ' : ' + e.message : '') + '. La transcription sera quand même ajoutée à la note.'); $('bnDirect').textContent = 'Échec de l\'envoi'; })
                    .finally(() => { flush(); fini(); transcrire(blob, note.id, null); });
            };
            try { rec.enreg.state !== 'inactive' ? rec.enreg.stop() : rec.enreg.onstop(); } catch (e) { rec.enreg.onstop(); }
        });
    }
    function arreterEnregistrement() { return rec.actif ? terminer() : Promise.resolve(); }

    $('bnMicro').addEventListener('click', () => rec.actif ? terminer() : demarrer());
    $('bnPause').addEventListener('click', basculerPause);
    $('bnTerminer').addEventListener('click', () => terminer());
    // ══ Compte rendu généré à partir de la transcription (modèle open source local) ══
    const URL_WORKER_CR = @json(asset('js/compte-rendu-worker.js')) + '?v=' + @json(@filemtime(public_path('js/compte-rendu-worker.js')));
    let travailleurCr = null, crEnCours = false, crNumero = 0;
    const MODELE_CR_LEGER = { id: 'onnx-community/Qwen2.5-0.5B-Instruct', dtype: 'q4', device: 'wasm', taille: 'environ 0,8 Go', libelle: 'Qwen2.5 0.5B — sans accélération graphique : plus lent et moins précis' };
    async function modeleCr() {
        try { if (localStorage.getItem('blocNotes.cr.sansGpu') === '1') return MODELE_CR_LEGER; } catch (e) {}
        let adaptateur = null;
        try { adaptateur = navigator.gpu ? await navigator.gpu.requestAdapter() : null; } catch (e) {}
        if (adaptateur) {
            const f16 = adaptateur.features && adaptateur.features.has('shader-f16');
            return { id: 'onnx-community/Qwen2.5-1.5B-Instruct', dtype: f16 ? 'q4f16' : 'q4', device: 'webgpu', taille: f16 ? 'environ 1,2 Go' : 'environ 1,8 Go', libelle: 'Qwen2.5 1.5B (accélération graphique)' };
        }
        return MODELE_CR_LEGER;
    }
    function etatCr(texte, pourcent) {
        $('bnCrTexte').textContent = texte;
        $('bnCrBarre').style.width = (pourcent == null ? 100 : pourcent) + '%';
        $('bnCrBarre').classList.toggle('progress-bar-animated', pourcent == null);
        $('bnCrBarre').classList.toggle('progress-bar-striped', pourcent == null);
    }
    const echapper = t => t.replace(/[&<>"]/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]));
    // Texte « ## titre / - puce » du modèle → HTML de note
    function versHtml(texte) {
        let html = '<p><em>Compte rendu généré automatiquement à partir de la transcription, sur votre ordinateur — à relire et compléter.</em></p>', liste = false;
        const enLigne = t => echapper(t).replace(/\*\*(.+?)\*\*/g, '<strong>$1</strong>');
        texte.split('\n').map(l => l.trim()).filter(Boolean).forEach(function (l) {
            const titre = l.match(/^#{1,4}\s*(.+)$/), puce = l.match(/^(?:[-*•]|\d+[.)])\s+(.+)$/);
            if (puce) { if (!liste) { html += '<ul>'; liste = true; } html += '<li>' + enLigne(puce[1]) + '</li>'; return; }
            if (liste) { html += '</ul>'; liste = false; }
            html += titre ? '<h3>' + enLigne(titre[1].replace(/\*\*/g, '')) + '</h3>' : '<p>' + enLigne(l) + '</p>';
        });
        return html + (liste ? '</ul>' : '');
    }

    async function genererCompteRendu(modeleImpose) {
        if (!courante || (crEnCours && !modeleImpose)) return;
        await flush();
        const source = courante, texte = quill.getText().trim();
        if (texte.length < 200) { alert('La note est trop courte pour en tirer un compte rendu : enregistrez et transcrivez d\'abord la discussion.'); return; }
        const m = modeleImpose || await modeleCr();
        let deja = false; try { deja = localStorage.getItem('blocNotes.cr.' + m.id + m.dtype) === '1'; } catch (e) {}
        if (!deja && !modeleImpose && !confirm('Le compte rendu est rédigé sur votre ordinateur par un modèle open source (' + m.libelle + ').\n\n'
            + 'Il sera téléchargé une seule fois (' + m.taille + '), puis gardé par le navigateur. Rien n\'est envoyé à l\'extérieur.\n\nContinuer ?')) return;
        crEnCours = true; $('bnCr').disabled = true;
        const id = ++crNumero;
        $('bnCrPanneau').classList.add('visible'); $('bnCrApercu').textContent = ''; etatCr('Préparation…', null);
        if (!travailleurCr) travailleurCr = new Worker(URL_WORKER_CR, { type: 'module' });
        const finir = function () { crEnCours = false; $('bnCr').disabled = false; travailleurCr && travailleurCr.removeEventListener('message', ecoute); };
        const ecoute = function (ev) {
            const d = ev.data; if (d.id !== id) return;
            if (d.type === 'modele') {
                if (d.progression >= 100) etatCr('Préparation du modèle sur votre ordinateur (première utilisation : une à deux minutes)…', null);
                else etatCr('Téléchargement du modèle ' + m.libelle + ' (' + m.taille + ', une seule fois)… ' + d.progression + ' %', d.progression);
            } else if (d.type === 'etape') {
                try { localStorage.setItem('blocNotes.cr.' + m.id + m.dtype, '1'); } catch (e) {}
                etatCr(d.libelle + '…', d.total > 1 ? Math.round(d.fait / d.total * 100) : null);
            } else if (d.type === 'jeton') {
                const a = $('bnCrApercu'); a.textContent += d.texte; a.scrollTop = a.scrollHeight;
            } else if (d.type === 'fini') {
                etatCr('Enregistrement du compte rendu…', 100);
                api('POST', '/notes', { titre: 'Compte rendu — ' + (source.titre || 'réunion'), contenu: versHtml(d.texte), dossier_id: source.dossier_id || null, couleur: 'violet' })
                    .then(function (r) {
                        notes.unshift(r.note); rendre(); ouvrir(r.note);
                        etatCr('Compte rendu créé dans une nouvelle note. Relisez-le : un modèle de cette taille peut se tromper.', 100);
                        setTimeout(() => $('bnCrPanneau').classList.remove('visible'), 8000);
                    })
                    .catch(() => etatCr('Le compte rendu n\'a pas pu être enregistré.', 0))
                    .finally(finir);
            } else if (d.type === 'erreur') {
                // Accélération graphique défaillante (mémoire insuffisante…) : nouvel essai avec le modèle léger
                if (m.device === 'webgpu') {
                    try { localStorage.setItem('blocNotes.cr.sansGpu', '1'); } catch (e) {}
                    finir(); travailleurCr.terminate(); travailleurCr = null;
                    etatCr('Accélération graphique indisponible sur ce poste : nouvel essai avec le modèle léger…', null);
                    crEnCours = true; $('bnCr').disabled = true;
                    genererCompteRendu(MODELE_CR_LEGER);
                    return;
                }
                etatCr('Échec de la génération : ' + (/^\d+$/.test(String(d.message)) ? 'mémoire insuffisante sur ce poste' : d.message), 0); finir();
            }
        };
        travailleurCr.addEventListener('message', ecoute);
        travailleurCr.postMessage({ id, texte, titre: source.titre || '', modele: m.id, dtype: m.dtype, device: m.device });
    }
    $('bnCr').addEventListener('click', () => genererCompteRendu());
    $('bnCrAnnuler').addEventListener('click', function () {
        if (travailleurCr) { travailleurCr.terminate(); travailleurCr = null; }
        crEnCours = false; $('bnCr').disabled = false; $('bnCrPanneau').classList.remove('visible');
    });

    // ── Plier / déplier la liste des notes (mémorisé dans le navigateur) ──
    function plier(pliee) {
        bn.classList.toggle('liste-pliee', pliee);
        $('bnPlier').setAttribute('aria-expanded', pliee ? 'false' : 'true');
        $('bnDeplier').setAttribute('aria-expanded', pliee ? 'false' : 'true');
        try { localStorage.setItem('blocNotes.listePliee', pliee ? '1' : '0'); } catch (e) {}
    }
    $('bnPlier').addEventListener('click', () => { plier(true); $('bnDeplier').focus(); });
    $('bnDeplier').addEventListener('click', () => { plier(false); $('bnPlier').focus(); });
    try { if (localStorage.getItem('blocNotes.listePliee') === '1') plier(true); } catch (e) {}

    rendre();
    if (window.matchMedia('(min-width: 992px)').matches && notes.length) ouvrir(visibles()[0]);
})();
</script>
@endpush
