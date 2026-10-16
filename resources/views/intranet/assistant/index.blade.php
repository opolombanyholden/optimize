@extends('layouts.app')

@section('title', 'Assistant OptimiZe')

@section('breadcrumb')
<ol class="breadcrumb mb-0">
    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Intranet</a></li>
    <li class="breadcrumb-item active">Assistant</li>
</ol>
@endsection

@push('styles')
<style>
.ia { --ia-violet:#6D28D9; --ia-indigo:#4F46E5; --ia-trait:#E5E7EB; --ia-gris:#6B7280; --ia-encre:#111827;
      display:grid; grid-template-columns:260px 1fr; position:relative; height:calc(100vh - 110px); min-height:520px; background:#fff; border:1px solid var(--ia-trait); border-radius:16px; overflow:hidden; }
/* Historique */
.ia-histo { background:#F9FAFB; border-right:1px solid var(--ia-trait); display:flex; flex-direction:column; min-height:0; }
.ia-histo .tete { padding:.8rem; }
.ia-histo ul { list-style:none; margin:0; padding:0 .5rem .8rem; overflow:auto; flex:1; }
.ia-histo li { display:flex; align-items:center; border-radius:8px; }
.ia-histo li a { flex:1; min-width:0; padding:.45rem .6rem; color:#374151; text-decoration:none; font-size:.84rem; white-space:nowrap; overflow:hidden; text-overflow:ellipsis; }
.ia-histo li:hover, .ia-histo li.actif { background:#EEF2FF; }
.ia-histo li.actif a { color:#3730A3; font-weight:600; }
.ia-histo li button { border:0; background:none; color:#9CA3AF; padding:.3rem .5rem; visibility:hidden; }
.ia-histo li:hover button, .ia-histo li:focus-within button { visibility:visible; }
.ia-histo .groupe { font-size:.68rem; text-transform:uppercase; letter-spacing:.08em; color:#9CA3AF; font-weight:700; padding:.6rem .6rem .25rem; }

/* Conversation */
.ia-main { display:flex; flex-direction:column; min-height:0; position:relative; }
.ia-barre { display:flex; align-items:center; gap:.6rem; padding:.6rem 1rem; border-bottom:1px solid var(--ia-trait); }
.ia-barre h1 { font-size:1rem; font-weight:700; margin:0; }
.ia-logo { width:30px; height:30px; border-radius:9px; display:grid; place-items:center; color:#fff; background:linear-gradient(135deg, var(--ia-violet), var(--ia-indigo)); flex-shrink:0; }
.ia-fil { flex:1; overflow:auto; padding:1.5rem 1rem 1rem; }
.ia-colonne { max-width:780px; margin:0 auto; }
.ia-accueil { text-align:center; padding:6vh 0 2rem; }
.ia-accueil .ia-logo { width:56px; height:56px; border-radius:16px; margin:0 auto 1rem; font-size:1.5rem; }
.ia-accueil h2 { font-size:1.6rem; font-weight:700; margin:0 0 .35rem; }
.ia-accueil p { color:var(--ia-gris); margin:0 0 1.6rem; }
.ia-suggestions { display:grid; grid-template-columns:repeat(auto-fill, minmax(220px, 1fr)); gap:.6rem; text-align:left; }
.ia-sugg { border:1px solid var(--ia-trait); background:#fff; border-radius:12px; padding:.7rem .85rem; font-size:.86rem; color:#374151; text-align:left; transition:background .12s, border-color .12s; }
.ia-sugg:hover { background:#F5F3FF; border-color:#DDD6FE; }
.ia-sugg i { color:var(--ia-violet); margin-right:.4rem; }

.ia-msg { display:flex; gap:.7rem; margin-bottom:1.3rem; }
.ia-msg.u { justify-content:flex-end; }
.ia-msg.u .bulle { background:#F3F4F6; border-radius:18px 18px 4px 18px; padding:.6rem .95rem; max-width:80%; white-space:pre-wrap; }
.ia-msg.a .corps { flex:1; min-width:0; }
.ia-msg.a .texte { line-height:1.6; color:var(--ia-encre); }
.ia-msg.a .texte p { margin:0 0 .5rem; }
.ia-msg.a .texte ul { margin:0 0 .5rem; padding-left:1.2rem; }
.ia-carte { border:1px solid var(--ia-trait); border-radius:12px; margin-top:.6rem; overflow:hidden; }
.ia-carte .titre { display:flex; justify-content:space-between; align-items:center; gap:.5rem; padding:.55rem .8rem; background:#F9FAFB; font-weight:600; font-size:.86rem; border-bottom:1px solid var(--ia-trait); }
.ia-carte .titre a { font-weight:500; font-size:.8rem; text-decoration:none; }
.ia-el { display:flex; gap:.7rem; align-items:flex-start; padding:.55rem .8rem; border-bottom:1px solid #F3F4F6; text-decoration:none; color:inherit; }
.ia-el:last-child { border-bottom:0; }
a.ia-el:hover { background:#FAFAFF; }
.ia-el .ic { width:30px; height:30px; border-radius:8px; background:#EEF2FF; color:var(--ia-indigo); display:grid; place-items:center; flex-shrink:0; font-size:.8rem; }
.ia-el .t { font-weight:600; font-size:.88rem; }
.ia-el .s, .ia-el .m { font-size:.77rem; color:var(--ia-gris); }
.ia-el .badge { margin-left:auto; flex-shrink:0; }
.ia-pied { display:flex; align-items:center; gap:.3rem; margin-top:.45rem; color:#9CA3AF; font-size:.74rem; }
.ia-pied .moteur { border:1px solid var(--ia-trait); border-radius:999px; padding:.05rem .5rem; margin-right:.3rem; }
.ia-pied button { border:0; background:none; color:#9CA3AF; padding:.2rem .35rem; border-radius:6px; }
.ia-pied button:hover { color:#374151; background:#F3F4F6; }
.ia-pied button.choisi { color:var(--ia-violet); }
.ia-actions { display:flex; flex-wrap:wrap; gap:.4rem; margin-top:.6rem; }
.ia-attente span { display:inline-block; width:7px; height:7px; border-radius:50%; background:#9CA3AF; margin-right:3px; animation:ia-saut 1.2s infinite; }
.ia-attente span:nth-child(2) { animation-delay:.15s; } .ia-attente span:nth-child(3) { animation-delay:.3s; }
@keyframes ia-saut { 0%,60%,100% { opacity:.3; transform:translateY(0); } 30% { opacity:1; transform:translateY(-3px); } }

/* Saisie */
.ia-saisie { padding:.6rem 1rem 1rem; }
.ia-zone { max-width:780px; margin:0 auto; border:1px solid #D1D5DB; border-radius:22px; padding:.45rem .5rem .45rem .95rem; display:flex; align-items:flex-end; gap:.4rem; background:#fff; box-shadow:0 8px 24px -18px rgba(17,24,39,.5); }
.ia-zone:focus-within { border-color:#A78BFA; box-shadow:0 0 0 3px rgba(167,139,250,.25); }
.ia-zone textarea { flex:1; border:0; resize:none; outline:none; max-height:180px; padding:.4rem 0; font-size:.95rem; line-height:1.45; background:transparent; }
.ia-rond { width:38px; height:38px; border-radius:50%; border:0; display:grid; place-items:center; flex-shrink:0; }
.ia-micro { background:#F3F4F6; color:#374151; }
.ia-micro.actif { background:#DC2626; color:#fff; animation:ia-pouls 1.4s infinite; }
@keyframes ia-pouls { 0%,100% { box-shadow:0 0 0 0 rgba(220,38,38,.45); } 50% { box-shadow:0 0 0 8px rgba(220,38,38,0); } }
.ia-envoi { background:var(--ia-encre); color:#fff; }
.ia-envoi:disabled { background:#D1D5DB; }
.ia-note { max-width:780px; margin:.4rem auto 0; text-align:center; font-size:.72rem; color:#9CA3AF; }
.ia-etat-voix { max-width:780px; margin:0 auto .4rem; font-size:.8rem; color:#5B21B6; display:none; }
.ia-etat-voix.visible { display:block; }
.ia :focus-visible { outline:3px solid rgba(124,58,237,.4); outline-offset:2px; }
.ia-zone textarea:focus-visible { outline:0; }
.ia-menu { display:none; }
@media (prefers-reduced-motion: reduce) { .ia-attente span, .ia-micro.actif { animation:none; } }
@media (max-width: 991.98px) {
  .ia { grid-template-columns:1fr; height:calc(100vh - 96px); }
  .ia-histo { display:none; position:absolute; z-index:20; inset:0 25% 0 0; box-shadow:0 0 40px rgba(0,0,0,.25); }
  .ia.histo-ouvert .ia-histo { display:flex; }
  .ia-menu { display:inline-flex; }
}
@media (max-width: 575.98px) {
  .ia { border-radius:12px; }
  .ia-saisie { padding-right:72px; }   /* place des boutons flottants globaux */
  .ia-voix-lib { display:none; }
  .ia-barre h1 { font-size:.95rem; }
}
</style>
@endpush

@section('content')
<div class="ia" id="ia">
    <aside class="ia-histo" aria-label="Conversations">
        <div class="tete"><a href="{{ route('intranet.assistant.index') }}" class="btn btn-outline-secondary w-100"><i class="fas fa-pen-to-square me-1"></i>Nouvelle conversation</a></div>
        <div class="groupe">Récentes</div>
        <ul>
            @forelse($conversations as $c)
                <li class="{{ $active && $active->id === $c->id ? 'actif' : '' }}" data-conv="{{ $c->id }}">
                    <a href="{{ route('intranet.assistant.index', ['c' => $c->id]) }}" title="{{ $c->titre }}">{{ $c->titre ?: 'Conversation' }}</a>
                    <button type="button" data-supprimer="{{ $c->id }}" aria-label="Supprimer la conversation {{ $c->titre }}"><i class="fas fa-trash"></i></button>
                </li>
            @empty
                <li class="px-2 text-muted" style="font-size:.8rem;">Aucune conversation pour l'instant.</li>
            @endforelse
        </ul>
    </aside>

    <section class="ia-main">
        <div class="ia-barre">
            <button type="button" class="btn btn-sm btn-light ia-menu" id="iaMenu" aria-label="Conversations"><i class="fas fa-bars"></i></button>
            <span class="ia-logo"><i class="fas fa-wand-magic-sparkles" style="font-size:.8rem;"></i></span>
            <h1>Assistant OptimiZe</h1>
            <div class="form-check form-switch ms-auto mb-0" style="font-size:.8rem;" title="Lire les réponses à voix haute">
                <input class="form-check-input" type="checkbox" id="iaVoix">
                <label class="form-check-label" for="iaVoix"><i class="fas fa-volume-high me-1"></i><span class="ia-voix-lib">Réponse vocale</span></label>
            </div>
        </div>

        <div class="ia-fil" id="iaFil">
            <div class="ia-colonne" id="iaColonne">
                <div class="ia-accueil {{ $messages->isNotEmpty() ? 'd-none' : '' }}" id="iaAccueil">
                    <div class="ia-logo"><i class="fas fa-wand-magic-sparkles"></i></div>
                    <h2>Bonjour {{ auth()->user()->prenoms ?: auth()->user()->name }}</h2>
                    <p>Que voulez-vous savoir ? Écrivez ou dictez votre question.</p>
                    <div class="ia-suggestions">
                        @foreach($suggestions as $s)
                            <button type="button" class="ia-sugg" data-question="{{ $s }}"><i class="fas fa-arrow-right"></i>{{ $s }}</button>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>

        <div class="ia-saisie">
            <div class="ia-etat-voix" id="iaEtatVoix" role="status" aria-live="polite"></div>
            <form class="ia-zone" id="iaForm" autocomplete="off">
                <textarea id="iaQuestion" rows="1" maxlength="1000" placeholder="Posez votre question à OptimiZe…" aria-label="Votre question"></textarea>
                <button type="button" class="ia-rond ia-micro" id="iaMicro" title="Dicter la question (cliquez pour commencer, puis pour terminer)" aria-label="Dicter la question"><i class="fas fa-microphone"></i></button>
                <button type="submit" class="ia-rond ia-envoi" id="iaEnvoi" disabled aria-label="Envoyer"><i class="fas fa-arrow-up"></i></button>
            </form>
            <div class="ia-note">L'assistant ne consulte que les données auxquelles vous avez accès. Le moteur local répond sans rien envoyer à l'extérieur{{ $claude ? ' ; « Demander à Claude » transmet la question et les résultats nécessaires à Anthropic' : '' }}.</div>
        </div>
    </section>
</div>
@endsection

@push('scripts')
<script>
(function () {
    const CSRF = document.querySelector('meta[name="csrf-token"]').content;
    const URLS = {
        envoyer: @json(route('intranet.assistant.envoyer')),
        base: @json(url('intranet/assistant')),
        worker: @json(asset('js/transcription-worker.js')) + '?v=' + @json(@filemtime(public_path('js/transcription-worker.js'))),
    };
    const CLAUDE = @json($claude);
    const SUGGESTIONS = @json($suggestions);
    let conversationId = @json($active?->id);
    const $ = id => document.getElementById(id);
    const fil = $('iaFil'), colonne = $('iaColonne'), champ = $('iaQuestion'), envoi = $('iaEnvoi');
    let parVoix = false;

    // ── Rendu ──
    const echapper = t => String(t ?? '').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
    function texteRiche(t) {
        // Mise en forme légère (gras, listes, paragraphes) d'un texte échappé
        const lignes = echapper(t).replace(/\*\*(.+?)\*\*/g, '<strong>$1</strong>').split('\n');
        let html = '', liste = false;
        lignes.forEach(function (l) {
            const p = l.match(/^\s*(?:[-*•]|\d+[.)])\s+(.*)$/);
            if (p) { if (!liste) { html += '<ul>'; liste = true; } html += '<li>' + p[1] + '</li>'; return; }
            if (liste) { html += '</ul>'; liste = false; }
            if (l.trim()) html += '<p>' + l + '</p>';
        });
        return html + (liste ? '</ul>' : '');
    }
    function carte(r) {
        const c = document.createElement('div'); c.className = 'ia-carte';
        const t = document.createElement('div'); t.className = 'titre';
        const s = document.createElement('span'); s.textContent = r.titre; t.appendChild(s);
        if (r.lien_tout) { const a = document.createElement('a'); a.href = r.lien_tout; a.textContent = 'Tout voir →'; t.appendChild(a); }
        c.appendChild(t);
        (r.elements || []).forEach(function (e) {
            const l = document.createElement(e.url ? 'a' : 'div'); l.className = 'ia-el'; if (e.url) l.href = e.url;
            const ic = document.createElement('span'); ic.className = 'ic'; ic.innerHTML = '<i class="fas ' + echapper(e.icone || 'fa-circle') + '"></i>';
            const b = document.createElement('div'); b.style.minWidth = '0';
            const tt = document.createElement('div'); tt.className = 't'; tt.textContent = e.titre; b.appendChild(tt);
            if (e.sous_titre) { const x = document.createElement('div'); x.className = 's'; x.textContent = e.sous_titre; b.appendChild(x); }
            if (e.meta) { const x = document.createElement('div'); x.className = 'm'; x.textContent = e.meta; b.appendChild(x); }
            l.append(ic, b);
            if (e.badge) { const g = document.createElement('span'); g.className = 'badge text-bg-' + (e.couleur || 'secondary'); g.textContent = e.badge; l.appendChild(g); }
            c.appendChild(l);
        });
        return c;
    }
    function msgUtilisateur(texte) {
        const m = document.createElement('div'); m.className = 'ia-msg u';
        const b = document.createElement('div'); b.className = 'bulle'; b.textContent = texte; m.appendChild(b);
        colonne.appendChild(m); defiler();
    }
    function msgAssistant(d) {
        const m = document.createElement('div'); m.className = 'ia-msg a'; m.dataset.id = d.id;
        const logo = document.createElement('span'); logo.className = 'ia-logo'; logo.innerHTML = '<i class="fas fa-wand-magic-sparkles" style="font-size:.75rem;"></i>';
        const corps = document.createElement('div'); corps.className = 'corps';
        const t = document.createElement('div'); t.className = 'texte'; t.innerHTML = texteRiche(d.contenu); corps.appendChild(t);
        (d.donnees || []).forEach(r => { if ((r.elements || []).length) corps.appendChild(carte(r)); });

        if (d.moteur === 'aucun') {
            const act = document.createElement('div'); act.className = 'ia-actions';
            if (CLAUDE) act.appendChild(boutonClaude(d.id, 'btn-primary'));
            SUGGESTIONS.slice(0, 4).forEach(s => { const b = document.createElement('button'); b.type = 'button'; b.className = 'btn btn-sm btn-outline-secondary'; b.textContent = s; b.addEventListener('click', () => poser(s)); act.appendChild(b); });
            corps.appendChild(act);
        } else if (d.moteur !== 'erreur') {
            const pied = document.createElement('div'); pied.className = 'ia-pied';
            const mo = document.createElement('span'); mo.className = 'moteur';
            mo.innerHTML = d.moteur === 'claude' ? '<i class="fas fa-asterisk me-1"></i>Claude' : '<i class="fas fa-bolt me-1"></i>Moteur local';
            if (d.outil_libelle) mo.title = 'Source : ' + d.outil_libelle;
            pied.appendChild(mo);
            [['1', 'fa-thumbs-up', 'Réponse utile'], ['-1', 'fa-thumbs-down', 'Réponse incorrecte']].forEach(function ([v, ic, lib]) {
                const b = document.createElement('button'); b.type = 'button'; b.innerHTML = '<i class="far ' + ic + '"></i>'; b.title = lib; b.setAttribute('aria-label', lib);
                if (String(d.avis) === v) b.classList.add('choisi');
                b.addEventListener('click', function () {
                    pied.querySelectorAll('button[data-avis]').forEach(x => x.classList.remove('choisi')); b.classList.add('choisi');
                    fetch(URLS.base + '/messages/' + d.id + '/avis', { method: 'POST', headers: { 'X-CSRF-TOKEN': CSRF, 'Content-Type': 'application/json', Accept: 'application/json' }, body: JSON.stringify({ avis: +v }) });
                    if (v === '-1' && d.moteur === 'local' && CLAUDE && !pied.querySelector('.ia-reposer')) { const r = boutonClaude(d.id, 'btn-outline-primary'); r.classList.add('ia-reposer', 'ms-2'); r.innerHTML = '<i class="fas fa-asterisk me-1"></i>Demander à Claude'; pied.appendChild(r); }
                });
                b.dataset.avis = v; pied.appendChild(b);
            });
            const lire = document.createElement('button'); lire.type = 'button'; lire.innerHTML = '<i class="fas fa-volume-high"></i>'; lire.title = 'Lire à voix haute'; lire.setAttribute('aria-label', 'Lire la réponse à voix haute');
            lire.addEventListener('click', () => parler(d.contenu)); pied.appendChild(lire);
            corps.appendChild(pied);
        }
        m.append(logo, corps); colonne.appendChild(m); defiler();
        return m;
    }
    function boutonClaude(id, classe) {
        const b = document.createElement('button'); b.type = 'button'; b.className = 'btn btn-sm ' + classe; b.innerHTML = '<i class="fas fa-asterisk me-1"></i>Demander à Claude';
        b.addEventListener('click', function () { b.disabled = true; demanderClaude(id); });
        return b;
    }
    function attente() {
        const m = document.createElement('div'); m.className = 'ia-msg a'; m.id = 'iaAttente';
        m.innerHTML = '<span class="ia-logo"><i class="fas fa-wand-magic-sparkles" style="font-size:.75rem;"></i></span><div class="ia-attente pt-2" aria-label="Réponse en cours"><span></span><span></span><span></span></div>';
        colonne.appendChild(m); defiler();
    }
    const finAttente = () => $('iaAttente')?.remove();
    function defiler() { fil.scrollTop = fil.scrollHeight; }
    function erreur(t) { msgAssistant({ id: 0, contenu: t, moteur: 'erreur', donnees: [] }); }

    // ── Envoi ──
    function poser(question) {
        question = (question || '').trim(); if (!question) return;
        $('iaAccueil').classList.add('d-none');
        msgUtilisateur(question); champ.value = ''; ajuster(); attente();
        fetch(URLS.envoyer, { method: 'POST', headers: { 'X-CSRF-TOKEN': CSRF, 'Content-Type': 'application/json', Accept: 'application/json' }, body: JSON.stringify({ question, conversation_id: conversationId }) })
            .then(r => r.ok ? r.json() : Promise.reject(r))
            .then(function (d) {
                finAttente();
                if (!conversationId) { conversationId = d.conversation.id; history.replaceState(null, '', '?c=' + conversationId); ajouterHistorique(d.conversation); }
                msgAssistant(d.message);
                if (parVoix || $('iaVoix').checked) parler(d.message.contenu);
                parVoix = false;
            })
            .catch(() => { finAttente(); erreur("La question n'a pas pu être envoyée. Vérifiez la connexion."); });
    }
    function demanderClaude(id) {
        attente();
        fetch(URLS.base + '/messages/' + id + '/claude', { method: 'POST', headers: { 'X-CSRF-TOKEN': CSRF, Accept: 'application/json' } })
            .then(r => r.json().then(j => r.ok ? j : Promise.reject(j)))
            .then(d => { finAttente(); msgAssistant(d.message); if ($('iaVoix').checked) parler(d.message.contenu); })
            .catch(e => { finAttente(); erreur((e && e.message) || 'Claude est indisponible pour le moment.'); });
    }
    function ajouterHistorique(c) {
        const ul = document.querySelector('.ia-histo ul'); const li = document.createElement('li'); li.className = 'actif';
        const a = document.createElement('a'); a.href = '?c=' + c.id; a.textContent = c.titre; li.appendChild(a);
        ul.querySelectorAll('li').forEach(x => x.classList.remove('actif')); ul.querySelector('.text-muted')?.remove(); ul.prepend(li);
    }
    function ajuster() { champ.style.height = 'auto'; champ.style.height = Math.min(champ.scrollHeight, 180) + 'px'; envoi.disabled = !champ.value.trim(); }
    champ.addEventListener('input', ajuster);
    champ.addEventListener('keydown', e => { if (e.key === 'Enter' && !e.shiftKey && !e.isComposing) { e.preventDefault(); poser(champ.value); } });
    $('iaForm').addEventListener('submit', e => { e.preventDefault(); poser(champ.value); });
    document.querySelectorAll('[data-question]').forEach(b => b.addEventListener('click', () => poser(b.dataset.question)));
    document.querySelectorAll('[data-supprimer]').forEach(b => b.addEventListener('click', function () {
        if (!confirm('Supprimer cette conversation ?')) return;
        fetch(URLS.base + '/conversations/' + b.dataset.supprimer, { method: 'DELETE', headers: { 'X-CSRF-TOKEN': CSRF, Accept: 'application/json' } })
            .then(() => { if (String(conversationId) === b.dataset.supprimer) location.href = URLS.base; else b.closest('li').remove(); });
    }));
    $('iaMenu').addEventListener('click', e => { e.stopPropagation(); $('ia').classList.toggle('histo-ouvert'); });
    document.querySelector('.ia-main').addEventListener('click', () => $('ia').classList.remove('histo-ouvert'));

    // Conversation existante
    @json($messages).forEach(m => m.role === 'utilisateur' ? msgUtilisateur(m.contenu) : msgAssistant(m));

    // ── Réponse vocale (synthèse du navigateur, disponible aussi sous Firefox) ──
    try { $('iaVoix').checked = localStorage.getItem('assistant.voix') === '1'; } catch (e) {}
    $('iaVoix').addEventListener('change', function () { try { localStorage.setItem('assistant.voix', this.checked ? '1' : '0'); } catch (e) {} if (!this.checked) speechSynthesis.cancel(); });
    function parler(t) {
        if (!('speechSynthesis' in window)) return;
        speechSynthesis.cancel();
        const u = new SpeechSynthesisUtterance(String(t).replace(/\*\*/g, '').replace(/[—•]/g, ',').slice(0, 600));
        u.lang = 'fr-FR'; const v = speechSynthesis.getVoices().find(x => x.lang && x.lang.startsWith('fr')); if (v) u.voice = v;
        speechSynthesis.speak(u);
    }

    // ── Question dictée : enregistrement puis transcription locale (Whisper, open source) ──
    const micro = $('iaMicro'), etatVoix = $('iaEtatVoix');
    let enreg = null, flux = null, morceaux = [], travailleur = null, num = 0;
    function voix(t) { etatVoix.textContent = t; etatVoix.classList.toggle('visible', !!t); }
    micro.addEventListener('click', async function () {
        if (enreg && enreg.state === 'recording') { enreg.stop(); return; }
        if (!navigator.mediaDevices || !window.MediaRecorder) { alert("Votre navigateur ne permet pas d'enregistrer le son."); return; }
        try { flux = await navigator.mediaDevices.getUserMedia({ audio: { echoCancellation: true, noiseSuppression: true } }); }
        catch (e) { alert('Accès au micro refusé ou indisponible.'); return; }
        const mime = ['audio/webm;codecs=opus', 'audio/ogg;codecs=opus', 'audio/mp4'].find(t => MediaRecorder.isTypeSupported(t)) || '';
        enreg = new MediaRecorder(flux, mime ? { mimeType: mime } : {}); morceaux = [];
        enreg.ondataavailable = e => e.data.size && morceaux.push(e.data);
        enreg.onstop = transcrire;
        enreg.start(); micro.classList.add('actif'); micro.innerHTML = '<i class="fas fa-stop"></i>';
        voix('Je vous écoute… cliquez de nouveau sur le micro quand vous avez terminé.');
        setTimeout(() => { if (enreg && enreg.state === 'recording') enreg.stop(); }, 60000);
    });
    async function transcrire() {
        flux.getTracks().forEach(t => t.stop());
        micro.classList.remove('actif'); micro.innerHTML = '<i class="fas fa-microphone"></i>'; micro.disabled = true;
        voix('Transcription de votre question sur votre ordinateur…');
        try {
            const blob = new Blob(morceaux, { type: (enreg.mimeType || 'audio/webm').split(';')[0] });
            const Ctx = window.AudioContext || window.webkitAudioContext, ctx = new Ctx({ sampleRate: 16000 });
            const tampon = await ctx.decodeAudioData(await blob.arrayBuffer()); ctx.close();
            const audio = tampon.getChannelData(0).slice();
            if (!travailleur) travailleur = new Worker(URLS.worker, { type: 'module' });
            const id = ++num; let texte = '';
            const fini = new Promise(function (ok, ko) {
                const ecoute = function (ev) {
                    const d = ev.data; if (d.id !== id) return;
                    if (d.type === 'modele') voix(d.progression >= 100 ? 'Préparation de la reconnaissance vocale (première utilisation : jusqu\'à une minute)…' : 'Téléchargement de la reconnaissance vocale Whisper (environ 77 Mo, une seule fois)… ' + d.progression + ' %');
                    else if (d.type === 'segment') texte += ' ' + d.texte;
                    else if (d.type === 'fini') { travailleur.removeEventListener('message', ecoute); ok(); }
                    else if (d.type === 'erreur') { travailleur.removeEventListener('message', ecoute); ko(new Error(d.message)); }
                };
                travailleur.addEventListener('message', ecoute);
            });
            travailleur.postMessage({ id, audio, modele: 'onnx-community/whisper-base', langue: 'french' }, [audio.buffer]);
            await fini;
            texte = texte.trim();
            voix('');
            if (!texte) { voix("Je n'ai rien entendu. Réessayez en parlant plus près du micro."); setTimeout(() => voix(''), 5000); return; }
            parVoix = true; poser(texte);
        } catch (e) {
            voix('La dictée a échoué : ' + (e.message || 'erreur inconnue') + '. Vous pouvez écrire votre question.');
            setTimeout(() => voix(''), 8000);
        } finally { micro.disabled = false; }
    }

    defiler(); champ.focus();
})();
</script>
@endpush
