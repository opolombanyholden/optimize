@extends('layouts.app')

@section('title', 'OKULA — Mode IA')

@section('breadcrumb')
<ol class="breadcrumb mb-0">
    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Portail</a></li>
    <li class="breadcrumb-item active">Mode IA</li>
</ol>
@endsection

@push('styles')
<style>
/* Mode IA : pas de boutons flottants (tâches, réseau social, messagerie instantanée) */
#chatWidget, .rs-fab { display:none !important; }
/* Mode IA : la zone de contenu occupe tout l'espace, sans marge */
.main-content { padding:0 !important; }
.ia { --fond:#0A0E1F; --surface:rgba(255,255,255,.05); --surface-2:rgba(255,255,255,.08); --trait:rgba(255,255,255,.1);
      --texte:#E6E8F2; --doux:#9AA3BD; --accent:#B79CFF; --rose:#FF5DAE;
      position:relative; display:flex; flex-direction:column; height:calc(100dvh - var(--navbar-height, 60px)); min-height:480px; overflow:hidden;
      border-radius:0; color:var(--texte);
      background:radial-gradient(1100px 520px at 50% -8%, #221A4E 0%, rgba(34,26,78,0) 62%), radial-gradient(700px 400px at 90% 110%, rgba(34,211,238,.10), transparent 70%), var(--fond); }
.ia a { color:var(--accent); }

/* En-tête */
.ia-flottants { position:absolute; top:1rem; right:1rem; z-index:20; display:flex; gap:.5rem; }
.ia-config-btn { text-decoration:none; width:44px; height:44px; border-radius:50%; border:1px solid var(--trait); background:rgba(15,18,40,.75); backdrop-filter:blur(8px); color:#E9E5FF; font-size:1.05rem; display:grid; place-items:center; box-shadow:0 6px 20px rgba(0,0,0,.35); transition:transform .3s ease, background .2s; }
.ia-config-btn:hover, .ia-config-btn[aria-expanded="true"] { background:#7C3AED; color:#fff; }
.ia-config-btn[aria-expanded="true"] .fa-gear { transform:rotate(60deg); }
.ia-config-btn i { transition:transform .3s ease; }
.ia-config-menu { min-width:270px; padding:.4rem; border-radius:14px; background:#141833; border:1px solid rgba(255,255,255,.12); box-shadow:0 18px 40px rgba(0,0,0,.45); }
.ia-config-ligne { display:flex; align-items:center; gap:.65rem; width:100%; padding:.55rem .7rem; border:0; background:none; border-radius:10px; color:#E2E8F0; font-size:.85rem; text-align:left; text-decoration:none; cursor:pointer; margin:0; }
.ia-config-ligne > i { width:18px; text-align:center; color:#A5B4FC; }
.ia-config-ligne:hover, .ia-config-ligne:focus-visible { background:rgba(255,255,255,.07); color:#fff; }
.ia-config-ligne.danger, .ia-config-ligne.danger > i { color:#FCA5A5; }
.ia-config-ligne .form-check-input { cursor:pointer; margin:0; }
.ia-config-sep { height:1px; background:rgba(255,255,255,.1); margin:.3rem .2rem; }
.ia-mini { width:32px; height:32px; }
@keyframes ia-lueur { 50% { box-shadow:0 0 0 2px #C4B5FD, 0 0 20px rgba(167,139,250,.9); } }
.ia .form-check-input { background-color:rgba(255,255,255,.15); border-color:var(--trait); }
.ia .form-check-input:checked { background-color:#7C3AED; border-color:#7C3AED; }

/* Fil + scène de l'orbe */
.ia-fil { flex:1; overflow:auto; }
.ia-colonne { max-width:800px; margin:0 auto; padding:0 1.1rem 1.2rem; }
.ia-scene { display:flex; flex-direction:column; align-items:center; text-align:center; padding:3vh 0 1.5rem; }
.ia-orbe { width:min(260px, 56vw, 34vh); aspect-ratio:1; display:block; cursor:pointer; border:0; padding:0; background:none; border-radius:50%; flex-shrink:0; transition:width .45s cubic-bezier(.2,.8,.2,1); }
.ia-orbe { position:relative; }
.ia-orbe canvas { position:absolute; inset:0; width:100%; height:100%; display:block; }
.ia-okula { position:absolute; inset:2%; display:block; }
.ia-salut { font-size:clamp(1.4rem, 2.6vw, 2rem); font-weight:700; letter-spacing:-.01em; margin:.2rem 0 .25rem;
            background:linear-gradient(90deg, #fff 0%, #E9DDFF 45%, #C4B5FD 100%); -webkit-background-clip:text; background-clip:text; color:transparent; }
.ia-etat { min-height:1.4em; color:var(--doux); font-size:.95rem; margin:0 0 1.6rem; }
.ia-etat.vivant { color:#D8C8FF; }
.ia-suggestions { display:grid; grid-template-columns:repeat(auto-fill, minmax(210px, 1fr)); gap:.55rem; width:100%; text-align:left; }
.ia-sugg { border:1px solid var(--trait); background:var(--surface); color:var(--texte); border-radius:14px; padding:.7rem .85rem; font-size:.86rem; transition:background .15s, border-color .15s, transform .15s; }
.ia-sugg:hover { background:var(--surface-2); border-color:rgba(183,156,255,.45); transform:translateY(-1px); }
.ia-sugg i { color:var(--accent); margin-right:.45rem; }
/* Une fois la conversation lancée, l'orbe se range en haut et reste visible */
.ia.en-conversation .ia-scene { position:sticky; top:0; z-index:5; flex-direction:row; justify-content:center; gap:.7rem; padding:.6rem 0 1rem;
     background:linear-gradient(to bottom, rgba(10,14,31,1) 0%, rgba(10,14,31,1) 88%, rgba(10,14,31,0) 100%); }   /* toute la largeur : les messages ne transparaissent plus */
.ia.en-conversation .ia-orbe { width:58px; }
.ia.en-conversation .ia-salut, .ia.en-conversation .ia-suggestions { display:none; }
.ia.en-conversation .ia-etat { margin:0; font-size:.85rem; text-align:left; }

/* Messages */
.ia-msg { display:flex; gap:.7rem; margin-bottom:1.35rem; animation:ia-entree .3s ease both; }
@keyframes ia-entree { from { opacity:0; transform:translateY(6px); } }
.ia-msg.u { justify-content:flex-end; }
.ia-msg.u .bulle { background:linear-gradient(135deg, #4F46E5, #7C3AED); color:#fff; border-radius:18px 18px 5px 18px; padding:.6rem .95rem; max-width:80%; white-space:pre-wrap; box-shadow:0 10px 24px -14px rgba(124,58,237,.9); }
.ia-msg.a .corps { flex:1; min-width:0; }
.ia-msg.a .qui { font-size:.72rem; font-weight:700; letter-spacing:.08em; text-transform:uppercase; color:var(--accent); margin:.35rem 0 .2rem; }
.ia-msg.a .texte { line-height:1.6; }
.ia-msg.a .texte p { margin:0 0 .5rem; }
.ia-msg.a .texte ul { margin:0 0 .5rem; padding-left:1.2rem; }
.ia-carte { border:1px solid var(--trait); background:var(--surface); border-radius:14px; margin-top:.6rem; overflow:hidden; }
.ia-carte .titre { display:flex; justify-content:space-between; align-items:center; gap:.5rem; padding:.55rem .85rem; font-weight:600; font-size:.85rem; border-bottom:1px solid var(--trait); }
.ia-carte .titre a { font-weight:500; font-size:.8rem; text-decoration:none; }
.ia-el { display:flex; gap:.7rem; align-items:flex-start; padding:.55rem .85rem; border-bottom:1px solid rgba(255,255,255,.05); text-decoration:none; color:inherit !important; }
.ia-el:last-child { border-bottom:0; }
a.ia-el:hover { background:rgba(255,255,255,.05); }
.ia-el .ic { width:30px; height:30px; border-radius:9px; background:rgba(183,156,255,.14); color:var(--accent); display:grid; place-items:center; flex-shrink:0; font-size:.8rem; }
.ia-el .t { font-weight:600; font-size:.88rem; color:#fff; }
.ia-el .s, .ia-el .m { font-size:.77rem; color:var(--doux); }
.ia-el .badge { margin-left:auto; flex-shrink:0; }
.ia-pied { display:flex; align-items:center; gap:.25rem; margin-top:.45rem; color:var(--doux); font-size:.74rem; }
.ia-pied .moteur { border:1px solid var(--trait); border-radius:999px; padding:.05rem .55rem; margin-right:.3rem; }
.ia-pied button { border:0; background:none; color:var(--doux); padding:.2rem .4rem; border-radius:7px; }
.ia-pied button:hover { color:#fff; background:var(--surface-2); }
.ia-pied button.choisi { color:var(--rose); }
.ia-actions { display:flex; flex-wrap:wrap; gap:.4rem; margin-top:.6rem; }
.ia-action { border:1px solid rgba(183,156,255,.35); background:rgba(124,58,237,.08); border-radius:14px; margin-top:.6rem; padding:.75rem .9rem; }
.ia-action .ent { display:flex; align-items:center; gap:.5rem; font-weight:600; font-size:.86rem; color:#E9DDFF; margin-bottom:.5rem; }
.ia-action dl { display:grid; grid-template-columns:auto 1fr; gap:.25rem .9rem; margin:0; font-size:.86rem; }
.ia-action dt { color:var(--doux); font-weight:500; }
.ia-action dd { margin:0; color:#fff; }
.ia-action .note { font-size:.78rem; color:#FCD34D; margin-top:.5rem; }
.ia-action .boutons { display:flex; gap:.5rem; margin-top:.7rem; }
.ia-action .etat { margin-top:.6rem; font-size:.8rem; font-weight:600; }
.ia-action.faite { border-color:rgba(52,211,153,.4); background:rgba(16,185,129,.07); }
.ia-action.annulee, .ia-action.remplacee { opacity:.6; }
.ia-lien { margin-top:.55rem; }
.ia-registre { display:inline-flex; border:1px solid var(--trait); border-radius:999px; padding:2px; }
.ia-registre button { border:0; background:none; color:var(--doux); font-size:.72rem; font-weight:600; padding:.15rem .6rem; border-radius:999px; }
.ia-registre button[aria-pressed="true"] { background:#7C3AED; color:#fff; }
.ia-actions .btn-outline-secondary { color:var(--texte); border-color:var(--trait); }
.ia-actions .btn-outline-secondary:hover { background:var(--surface-2); color:#fff; }

/* Saisie */
.ia-saisie { padding:.5rem 1.1rem 1rem; }
.ia-zone { max-width:800px; margin:0 auto; border:1px solid rgba(255,255,255,.14); border-radius:24px; padding:.45rem .5rem .45rem 1rem; display:flex; align-items:flex-end; gap:.4rem;
           background:rgba(255,255,255,.06); box-shadow:0 18px 40px -24px rgba(0,0,0,.8); }
.ia-zone:focus-within { border-color:rgba(183,156,255,.6); box-shadow:0 0 0 4px rgba(124,58,237,.18); }
.ia-zone textarea { flex:1; border:0; resize:none; outline:none; max-height:180px; padding:.42rem 0; font-size:.95rem; line-height:1.45; background:transparent; color:#fff; }
.ia-zone textarea::placeholder { color:#7D86A3; }
.ia-rond { width:40px; height:40px; border-radius:50%; border:0; display:grid; place-items:center; flex-shrink:0; }
.ia-micro { background:rgba(255,255,255,.1); color:#fff; }
.ia-micro:hover { background:rgba(255,255,255,.16); }
.ia-micro.actif { background:#E11D48; animation:ia-pouls 1.4s infinite; }
@keyframes ia-pouls { 0%,100% { box-shadow:0 0 0 0 rgba(225,29,72,.5); } 50% { box-shadow:0 0 0 9px rgba(225,29,72,0); } }
.ia-envoi { background:linear-gradient(135deg, #4F46E5, #7C3AED); color:#fff; }
.ia-envoi:disabled { background:rgba(255,255,255,.12); color:#7D86A3; }
.ia-note { max-width:800px; margin:.45rem auto 0; text-align:center; font-size:.72rem; color:#6E7794; }
.ia :focus-visible { outline:3px solid rgba(183,156,255,.55); outline-offset:2px; }
.ia-zone textarea:focus-visible { outline:0; }
.ok-choix { display:flex; gap:.7rem; align-items:flex-start; border:2px solid #E2E8F0; border-radius:14px; padding:.75rem .85rem; cursor:pointer; height:100%; }
.ok-choix i { font-size:1.05rem; color:#94A3B8; margin-top:.15rem; width:20px; text-align:center; }
.ok-choix strong { display:block; font-size:.9rem; color:#0F172A; }
.ok-choix small { display:block; font-size:.74rem; color:#64748B; }
.ok-choix em { display:block; font-style:normal; font-size:.72rem; color:#059669; font-weight:600; margin-top:.2rem; }
.btn-check:checked + .ok-choix { border-color:#7C3AED; background:#FAF5FF; }
.btn-check:checked + .ok-choix i { color:#7C3AED; }
.btn-check:focus-visible + .ok-choix { outline:3px solid rgba(124,58,237,.35); outline-offset:2px; }
.ok-carte { border:1px solid #E2E8F0; border-radius:12px; padding:.85rem .95rem; }
.ok-confidentialite { display:flex; background:#F8FAFC; border-radius:12px; padding:.75rem .9rem; font-size:.8rem; color:#475569; }
.ok-confidentialite i { color:#7C3AED; margin-top:.15rem; }
@media (prefers-reduced-motion: reduce) { .ia-msg, .ia-micro.actif { animation:none !important; } .ia-orbe { transition:none; } }
@media (max-width: 575.98px) {
  .ia-sugg:nth-child(n+5) { display:none; }
}
</style>
@endpush

@section('content')
<div class="ia {{ $messages->isNotEmpty() ? 'en-conversation' : '' }}" id="ia">
    {{-- Boutons flottants : nouvelle conversation, et options regroupées dans « Configuration » --}}
    <div class="ia-flottants">
    <a href="{{ route('intranet.assistant.index') }}" class="ia-config-btn" title="Nouvelle conversation" aria-label="Nouvelle conversation"><i class="fas fa-pen-to-square"></i></a>
    <div class="dropdown">
        <button type="button" class="ia-config-btn" data-bs-toggle="dropdown" data-bs-auto-close="outside" aria-expanded="false" title="Configuration" aria-label="Configuration d'OKULA"><i class="fas fa-gear"></i></button>
        <div class="dropdown-menu dropdown-menu-end ia-config-menu">
            <div class="ia-config-ligne">
                <i class="fas fa-comments"></i><span class="flex-grow-1">OKULA vous dit</span>
                <div class="ia-registre" role="group" aria-label="Comment OKULA s'adresse à vous">
                    <button type="button" data-registre="0" aria-pressed="{{ $tutoie ? 'false' : 'true' }}">Vous</button>
                    <button type="button" data-registre="1" aria-pressed="{{ $tutoie ? 'true' : 'false' }}">Tu</button>
                </div>
            </div>
            <label class="ia-config-ligne" for="iaVoix">
                <i class="fas fa-volume-high"></i><span class="flex-grow-1">Réponse vocale</span>
                <span class="form-check form-switch mb-0"><input class="form-check-input" type="checkbox" id="iaVoix"></span>
            </label>
            <button type="button" class="ia-config-ligne" id="iaParametres"><i class="fas fa-sliders"></i>Paramètres d'OKULA</button>
            @if($active)
                <div class="ia-config-sep"></div>
                <button type="button" class="ia-config-ligne danger" id="iaSupprimer"><i class="fas fa-trash"></i>Supprimer cette conversation</button>
            @endif
        </div>
    </div>
    </div>

    <div class="ia-fil" id="iaFil">
        <div class="ia-colonne" id="iaColonne">
            <div class="ia-scene" id="iaScene">
                <button type="button" class="ia-orbe" id="iaOrbe" title="Parler à OKULA" aria-label="Parler à OKULA (dicter une question)"><canvas id="iaCanvas"></canvas><span class="ia-okula" id="iaOkula"></span></button>
                <div>
                    <h2 class="ia-salut">Bonjour {{ auth()->user()->prenoms ?: auth()->user()->name }}, je suis OKULA.</h2>
                    <p class="ia-etat" id="iaEtat" role="status" aria-live="polite">{{ $accueil ?: "Votre assistant IA d'OptimiZe. Posez-moi une question, ou touchez mon visage pour me parler." }}</p>
                </div>
                <div class="ia-suggestions">
                    @foreach($suggestions as $s)
                        <button type="button" class="ia-sugg" data-question="{{ $s }}"><i class="fas fa-wand-magic-sparkles"></i>{{ $s }}</button>
                    @endforeach
                </div>
            </div>
        </div>
    </div>

    <div class="ia-saisie">
        <form class="ia-zone" id="iaForm" autocomplete="off">
            <textarea id="iaQuestion" rows="1" maxlength="1000" placeholder="Demandez à OKULA…" aria-label="Votre question"></textarea>
            <button type="button" class="ia-rond ia-micro" id="iaMicro" title="Dicter (cliquez pour commencer, puis pour terminer)" aria-label="Dicter la question"><i class="fas fa-microphone"></i></button>
            <button type="submit" class="ia-rond ia-envoi" id="iaEnvoi" disabled aria-label="Envoyer"><i class="fas fa-arrow-up"></i></button>
        </form>
        <div class="ia-note" id="iaNote">OKULA ne consulte que les données auxquelles vous avez accès. Le moteur local répond sans rien envoyer à l'extérieur{{ $iaNom ? ' ; quand '.$iaNom.' intervient, la question et les résultats nécessaires lui sont transmis' : '' }}.</div>
    </div>
</div>
{{-- Paramètres d'OKULA : connexion personnelle à Claude ou ChatGPT --}}
<div class="modal fade" id="modalOkula" tabindex="-1" aria-labelledby="modalOkulaTitre">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <img src="{{ asset('img/okula/okula-128.png') }}" class="okula-pastille me-2" width="34" height="34" alt="">
                <h5 class="modal-title" id="modalOkulaTitre">Paramètres d'OKULA</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fermer"></button>
            </div>
            <div class="modal-body">
                <h6 class="fw-bold mb-1">Intelligence connectée</h6>
                <p class="text-muted" style="font-size:.84rem;">OKULA répond d'abord avec son moteur local (rien ne sort d'OptimiZe). Connectez votre propre compte <strong>Claude</strong> ou <strong>ChatGPT</strong> pour qu'il puisse aussi tenir une discussion libre, rédiger et analyser.</p>
                <div id="okIndispo" class="alert alert-secondary py-2" hidden style="font-size:.85rem;">La connexion d'un compte personnel est désactivée par l'administrateur.</div>
                <div class="row g-2 mb-3" role="radiogroup" aria-label="Intelligence utilisée par OKULA" id="okChoix">
                    @foreach(['local' => ['fa-bolt', 'Moteur local seul', 'Gratuit, aucune donnée transmise à l\'extérieur'], 'anthropic' => ['fa-asterisk', 'Claude', 'Anthropic · votre clé API'], 'openai' => ['fa-comment-dots', 'ChatGPT', 'OpenAI · votre clé API']] as $val => [$ic, $lib, $aide])
                        <div class="col-md-4">
                            <input type="radio" class="btn-check" name="okFournisseur" id="okF_{{ $val }}" value="{{ $val }}">
                            <label class="ok-choix" for="okF_{{ $val }}"><i class="fas {{ $ic }}"></i><span><strong>{{ $lib }}</strong><small>{{ $aide }}</small><em class="ok-etat" data-etat-de="{{ $val }}"></em></span></label>
                        </div>
                    @endforeach
                </div>

                <div id="okPanneau" hidden>
                    <div id="okConnecte" class="ok-carte" hidden>
                        <div class="d-flex flex-wrap align-items-center gap-2 mb-2">
                            <span class="badge text-bg-success"><i class="fas fa-circle-check me-1"></i>Connecté</span>
                            <span class="text-muted" style="font-size:.82rem;">Clé <code id="okCleMasque"></code> · vérifiée le <span id="okVerifie"></span></span>
                            <button type="button" class="btn btn-sm btn-link text-danger ms-auto p-0" id="okDeconnecter"><i class="fas fa-link-slash me-1"></i>Déconnecter</button>
                        </div>
                        <div class="row g-2 align-items-end">
                            <div class="col-md-7">
                                <label class="form-label mb-1" for="okModele" style="font-size:.82rem;">Modèle</label>
                                <select class="form-select form-select-sm" id="okModele"></select>
                            </div>
                            <div class="col-md-5">
                                <div class="form-check form-switch mb-1">
                                    <input class="form-check-input" type="checkbox" id="okAuto">
                                    <label class="form-check-label" for="okAuto" style="font-size:.82rem;">Répondre automatiquement quand le moteur local ne comprend pas</label>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div id="okFormulaire" class="ok-carte" hidden>
                        <label class="form-label" for="okCle">Clé API <span id="okNomFournisseur"></span></label>
                        <div class="input-group">
                            <input type="password" class="form-control" id="okCle" autocomplete="off" spellcheck="false" placeholder="Collez votre clé (sk-…)">
                            <button type="button" class="btn btn-outline-secondary" id="okVoirCle" aria-label="Afficher la clé"><i class="fas fa-eye"></i></button>
                            <button type="button" class="btn btn-primary" id="okConnecter"><i class="fas fa-plug me-1"></i>Tester et connecter</button>
                        </div>
                        <div class="form-text">Créez une clé dans votre espace : <a href="#" target="_blank" rel="noopener" id="okConsole"></a>. Un abonnement grand public (Claude Pro, ChatGPT Plus) ne suffit pas : l'API est facturée à l'usage, sur votre compte.</div>
                    </div>
                    <div id="okMessage" class="mt-2" style="font-size:.85rem;" role="status" aria-live="polite"></div>
                </div>

                <div class="ok-confidentialite mt-3">
                    <i class="fas fa-shield-halved me-2"></i><div><strong>Confidentialité.</strong> Votre clé est chiffrée sur le serveur et n'est jamais réaffichée ; elle ne sert qu'à vos propres questions. Quand l'IA connectée intervient, seuls votre question et les résultats auxquels vous avez droit lui sont transmis (sans liens). OKULA vous demande toujours confirmation avant de créer ou modifier quoi que ce soit.</div>
                </div>
            </div>
            <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Fermer</button></div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
{{-- Avatar animé d'OKULA : uniquement pour l'image principale de cette page --}}
<script src="{{ asset('js/okula.js') }}?v={{ @filemtime(public_path('js/okula.js')) }}"></script>
<script src="{{ asset('js/optimize-orbe.js') }}?v={{ @filemtime(public_path('js/optimize-orbe.js')) }}"></script>
<script>
(function () {
    const CSRF = document.querySelector('meta[name="csrf-token"]').content;
    const URLS = {
        envoyer: @json(route('intranet.assistant.envoyer')),
        base: @json(url('intranet/assistant')),
        worker: @json(asset('js/transcription-worker.js')) + '?v=' + @json(@filemtime(public_path('js/transcription-worker.js'))),
    };
    let CLAUDE = @json($claude), IA_NOM = @json($iaNom ?? 'Claude');
    const NOMS_MOTEUR = { claude: 'Claude', chatgpt: 'ChatGPT' };
    const SUGGESTIONS = @json($suggestions);
    const ETAT_REPOS = "Votre assistant IA d'OptimiZe. Posez-moi une question, ou touchez mon visage pour me parler.";
    let conversationId = @json($active?->id);
    const $ = id => document.getElementById(id);
    const ia = $('ia'), fil = $('iaFil'), colonne = $('iaColonne'), champ = $('iaQuestion'), envoi = $('iaEnvoi');
    const orbe = OptimizeOrbe($('iaCanvas'));
    const okula = Okula.creer($('iaOkula'));
    let parVoix = false;

    function etat(e, texte) {
        orbe.etat(e); okula.etat(e);
        $('iaEtat').textContent = texte || ETAT_REPOS;
        $('iaEtat').classList.toggle('vivant', e !== 'repos');
    }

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
            const ic = document.createElement('span'); ic.className = 'ic';
            const ii = document.createElement('i'); ii.className = 'fas ' + (e.icone || 'fa-circle'); ic.appendChild(ii);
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
    function enConversation() { ia.classList.add('en-conversation'); }
    function msgUtilisateur(texte) {
        enConversation();
        const m = document.createElement('div'); m.className = 'ia-msg u';
        const b = document.createElement('div'); b.className = 'bulle'; b.textContent = texte; m.appendChild(b);
        colonne.appendChild(m); defiler();
    }
    // Miniature fixe (image) : seule l'image principale du Mode IA est animée
    function avatar() { const a = document.createElement('img'); a.className = 'ia-mini okula-pastille'; a.src = @json(asset('img/okula/okula-128.png')); a.alt = ''; a.width = a.height = 32; return a; }
    function msgAssistant(d) {
        enConversation();
        const m = document.createElement('div'); m.className = 'ia-msg a'; m.dataset.id = d.id;
        const corps = document.createElement('div'); corps.className = 'corps';
        const qui = document.createElement('div'); qui.className = 'qui'; qui.textContent = NOMS_MOTEUR[d.moteur] ? 'OKULA · avec ' + NOMS_MOTEUR[d.moteur] : 'OKULA'; corps.appendChild(qui);
        const t = document.createElement('div'); t.className = 'texte'; t.innerHTML = texteRiche(d.contenu); corps.appendChild(t);
        (d.donnees || []).forEach(r => { if ((r.elements || []).length) corps.appendChild(carte(r)); });
        if (d.action && !d.action.manque) corps.appendChild(carteAction(d));
        if (d.lien) { const a = document.createElement('a'); a.className = 'btn btn-sm btn-outline-light ia-lien'; a.href = d.lien.url; a.innerHTML = '<i class="fas fa-arrow-up-right-from-square me-1"></i>'; a.append(d.lien.libelle); corps.appendChild(a); }

        if (d.moteur === 'aucun') {
            const act = document.createElement('div'); act.className = 'ia-actions';
            if (CLAUDE) act.appendChild(boutonClaude(d.id, 'btn-primary'));
            SUGGESTIONS.slice(0, 4).forEach(s => { const b = document.createElement('button'); b.type = 'button'; b.className = 'btn btn-sm btn-outline-secondary'; b.textContent = s; b.addEventListener('click', () => suggerer(s)); act.appendChild(b); });
            corps.appendChild(act);
        } else if (d.moteur !== 'erreur') {
            const pied = document.createElement('div'); pied.className = 'ia-pied';
            const mo = document.createElement('span'); mo.className = 'moteur';
            mo.innerHTML = NOMS_MOTEUR[d.moteur] ? '<i class="fas fa-asterisk me-1"></i>' + NOMS_MOTEUR[d.moteur] : '<i class="fas fa-bolt me-1"></i>Moteur local';
            if (d.outil_libelle) mo.title = 'Source : ' + d.outil_libelle;
            pied.appendChild(mo);
            [['1', 'fa-thumbs-up', 'Réponse utile'], ['-1', 'fa-thumbs-down', 'Réponse incorrecte']].forEach(function ([v, ic, lib]) {
                const b = document.createElement('button'); b.type = 'button'; b.innerHTML = '<i class="far ' + ic + '"></i>'; b.title = lib; b.setAttribute('aria-label', lib);
                if (String(d.avis) === v) b.classList.add('choisi');
                b.addEventListener('click', function () {
                    pied.querySelectorAll('button[data-avis]').forEach(x => x.classList.remove('choisi')); b.classList.add('choisi');
                    fetch(URLS.base + '/messages/' + d.id + '/avis', { method: 'POST', headers: { 'X-CSRF-TOKEN': CSRF, 'Content-Type': 'application/json', Accept: 'application/json' }, body: JSON.stringify({ avis: +v }) });
                    if (v === '-1' && d.moteur === 'local' && CLAUDE && !pied.querySelector('.ia-reposer')) { const r = boutonClaude(d.id, 'btn-outline-light'); r.classList.add('ia-reposer', 'ms-2'); pied.appendChild(r); }
                });
                b.dataset.avis = v; pied.appendChild(b);
            });
            const lire = document.createElement('button'); lire.type = 'button'; lire.innerHTML = '<i class="fas fa-volume-high"></i>'; lire.title = 'Lire à voix haute'; lire.setAttribute('aria-label', 'Lire la réponse à voix haute');
            lire.addEventListener('click', () => parler(d.contenu)); pied.appendChild(lire);
            corps.appendChild(pied);
        }
        m.append(avatar(), corps); colonne.appendChild(m); defiler();
        return m;
    }
    // Récapitulatif d'une action proposée, avec Confirmer / Annuler tant qu'elle est en attente
    const ICONES_ACTION = { tache: 'fa-list-check', reunion: 'fa-calendar-plus', note: 'fa-note-sticky', mail: 'fa-envelope' };
    const TITRES_ACTION = { tache: 'Nouvelle tâche', reunion: 'Nouvelle réunion', note: 'Nouvelle note', mail: 'Brouillon de mail' };
    const ETATS_ACTION = { faite: '✓ Fait', annulee: 'Annulé', remplacee: 'Remplacé par la proposition suivante', refusee: 'Non autorisé', echec: 'Échec' };
    function carteAction(d) {
        const a = d.action, c = document.createElement('div'); c.className = 'ia-action ' + (a.statut || '');
        const ent = document.createElement('div'); ent.className = 'ent'; ent.innerHTML = '<i class="fas ' + (ICONES_ACTION[a.type] || 'fa-bolt') + '"></i>'; ent.append(TITRES_ACTION[a.type] || 'Action'); c.appendChild(ent);
        const dl = document.createElement('dl');
        Object.entries(a.recap || {}).forEach(([k, v]) => { const dt = document.createElement('dt'); dt.textContent = k; const dd = document.createElement('dd'); dd.textContent = v; dl.append(dt, dd); });
        c.appendChild(dl);
        if (a.note) { const n = document.createElement('div'); n.className = 'note'; n.innerHTML = '<i class="fas fa-circle-info me-1"></i>'; n.append(a.note); c.appendChild(n); }
        if (a.statut === 'en_attente') {
            const bt = document.createElement('div'); bt.className = 'boutons';
            const ok = document.createElement('button'); ok.type = 'button'; ok.className = 'btn btn-sm btn-primary'; ok.innerHTML = '<i class="fas fa-check me-1"></i>' + (a.type === 'mail' ? 'Préparer le brouillon' : 'Confirmer');
            const non = document.createElement('button'); non.type = 'button'; non.className = 'btn btn-sm btn-outline-light'; non.textContent = 'Annuler';
            ok.addEventListener('click', () => decider(d.id, 'confirmer', c)); non.addEventListener('click', () => decider(d.id, 'annuler', c));
            bt.append(ok, non); c.appendChild(bt);
        } else if (ETATS_ACTION[a.statut]) {
            const e = document.createElement('div'); e.className = 'etat'; e.textContent = ETATS_ACTION[a.statut]; c.appendChild(e);
        }
        return c;
    }
    function decider(id, decision, carteEl) {
        carteEl.querySelectorAll('button').forEach(b => b.disabled = true);
        attente();
        fetch(URLS.base + '/messages/' + id + '/action', { method: 'POST', headers: { 'X-CSRF-TOKEN': CSRF, 'Content-Type': 'application/json', Accept: 'application/json' }, body: JSON.stringify({ decision }) })
            .then(r => r.json().then(j => r.ok ? j : Promise.reject(j)))
            .then(function (j) {
                finAttente();
                carteEl.replaceWith(carteAction(j.action));
                msgAssistant(j.message); if (decision === 'confirmer') okula.joie();
                if ($('iaVoix').checked) parler(j.message.contenu);
            })
            .catch(e => { finAttente(); carteEl.querySelectorAll('button').forEach(b => b.disabled = false); erreur((e && e.message) || "L'action n'a pas pu être traitée."); });
    }
    function boutonClaude(id, classe) {
        const b = document.createElement('button'); b.type = 'button'; b.className = 'btn btn-sm ' + classe; b.innerHTML = '<i class="fas fa-asterisk me-1"></i>'; b.append('Demander à ' + IA_NOM);
        b.addEventListener('click', function () { b.disabled = true; demanderClaude(id); });
        return b;
    }
    function attente() {
        const m = document.createElement('div'); m.className = 'ia-msg a'; m.id = 'iaAttente';
        const a = avatar(); a.classList.add('tourne');
        const c = document.createElement('div'); c.className = 'corps';
        c.innerHTML = '<div class="qui">OKULA</div><div class="texte" style="color:var(--doux)">Je réfléchis…</div>';
        m.append(a, c); colonne.appendChild(m); defiler();
        etat('reflexion', 'OKULA réfléchit…');
    }
    const finAttente = () => { $('iaAttente')?.remove(); etat('repos'); };
    function defiler() { fil.scrollTop = fil.scrollHeight; }
    function erreur(t) { msgAssistant({ id: 0, contenu: t, moteur: 'erreur', donnees: [] }); }

    // ── Envoi ──
    function poser(question) {
        question = (question || '').trim(); if (!question) return;
        msgUtilisateur(question); champ.value = ''; ajuster(); attente();
        fetch(URLS.envoyer, { method: 'POST', headers: { 'X-CSRF-TOKEN': CSRF, 'Content-Type': 'application/json', Accept: 'application/json' }, body: JSON.stringify({ question, conversation_id: conversationId }) })
            .then(r => r.ok ? r.json() : Promise.reject(r))
            .then(function (d) {
                finAttente();
                if (!conversationId) { conversationId = d.conversation.id; history.replaceState(null, '', '?c=' + conversationId); ajouterHistorique(d.conversation); }
                if (d.action_precedente) { const el = colonne.querySelector('.ia-msg.a[data-id="' + d.action_precedente.id + '"] .ia-action'); if (el) el.replaceWith(carteAction(d.action_precedente)); }
                msgAssistant(d.message); if (d.message.moteur !== 'aucun') okula.joie();
                if (parVoix || $('iaVoix').checked) parler(d.message.contenu);
                parVoix = false;
            })
            .catch(() => { finAttente(); erreur("La question n'a pas pu être envoyée. Vérifiez la connexion."); });
    }
    function demanderClaude(id) {
        attente();
        fetch(URLS.base + '/messages/' + id + '/claude', { method: 'POST', headers: { 'X-CSRF-TOKEN': CSRF, Accept: 'application/json' } })
            .then(r => r.json().then(j => r.ok ? j : Promise.reject(j)))
            .then(d => { finAttente(); msgAssistant(d.message); okula.joie(); if ($('iaVoix').checked) parler(d.message.contenu); })
            .catch(e => { finAttente(); erreur((e && e.message) || IA_NOM + ' est indisponible pour le moment.'); });
    }
    // La nouvelle conversation apparaît dans la barre latérale du mode IA
    function ajouterHistorique(c) {
        const ul = document.getElementById('iaConversations'); if (!ul) return;
        ul.querySelector('[data-vide]')?.remove();
        ul.querySelectorAll('.sb-link.active').forEach(x => x.classList.remove('active'));
        const li = document.createElement('li'), a = document.createElement('a');
        a.href = URLS.base + '?c=' + c.id; a.className = 'sb-link active'; a.title = c.titre;
        const ic = document.createElement('span'); ic.className = 'sb-icon'; ic.innerHTML = '<i class="far fa-message"></i>';
        const lb = document.createElement('span'); lb.className = 'sb-label'; lb.textContent = c.titre;
        a.append(ic, lb); li.appendChild(a); ul.prepend(li);
    }
    function ajuster() { champ.style.height = 'auto'; champ.style.height = Math.min(champ.scrollHeight, 180) + 'px'; envoi.disabled = !champ.value.trim(); }
    champ.addEventListener('input', ajuster);
    champ.addEventListener('keydown', e => { if (e.key === 'Enter' && !e.shiftKey && !e.isComposing) { e.preventDefault(); poser(champ.value); } });
    $('iaForm').addEventListener('submit', e => { e.preventDefault(); poser(champ.value); });
    // Suggestion : envoyée telle quelle, ou placée dans le champ si c'est un modèle à compléter (« … »)
    function suggerer(q) {
        if (!q.includes('…')) return poser(q);
        champ.value = q; ajuster(); champ.focus(); const i = q.indexOf('…'); champ.setSelectionRange(i, i + 1);
    }
    document.querySelectorAll('[data-question]').forEach(b => b.addEventListener('click', () => suggerer(b.dataset.question)));
    // Vouvoiement / tutoiement
    document.querySelectorAll('[data-registre]').forEach(b => b.addEventListener('click', function () {
        document.querySelectorAll('[data-registre]').forEach(x => x.setAttribute('aria-pressed', x === b));
        fetch(URLS.base + '/preferences', { method: 'POST', headers: { 'X-CSRF-TOKEN': CSRF, 'Content-Type': 'application/json', Accept: 'application/json' }, body: JSON.stringify({ tutoiement: b.dataset.registre === '1' }) })
            .then(r => r.json()).then(d => etat('repos', d.message));
    }));
    $('iaSupprimer')?.addEventListener('click', function () {
        if (!confirm('Supprimer cette conversation ?')) return;
        fetch(URLS.base + '/conversations/' + conversationId, { method: 'DELETE', headers: { 'X-CSRF-TOKEN': CSRF, Accept: 'application/json' } })
            .then(() => { location.href = URLS.base; });
    });

    // Conversation existante
    @json($messages).forEach(m => m.role === 'utilisateur' ? msgUtilisateur(m.contenu) : msgAssistant(m));

    // ── Réponse vocale : OKULA parle (synthèse du navigateur) ──
    try { $('iaVoix').checked = localStorage.getItem('assistant.voix') === '1'; } catch (e) {}
    $('iaVoix').addEventListener('change', function () { try { localStorage.setItem('assistant.voix', this.checked ? '1' : '0'); } catch (e) {} if (!this.checked && 'speechSynthesis' in window) speechSynthesis.cancel(); });
    function parler(t) {
        if (!('speechSynthesis' in window)) return;
        speechSynthesis.cancel();
        const u = new SpeechSynthesisUtterance(String(t).replace(/\*\*/g, '').replace(/[—•]/g, ',').slice(0, 600));
        u.lang = 'fr-FR'; const v = speechSynthesis.getVoices().find(x => x.lang && x.lang.startsWith('fr')); if (v) u.voice = v;
        u.onstart = () => etat('parole', 'OKULA vous répond…');
        u.onboundary = () => { orbe.impulsion(); okula.impulsion(); };
        u.onend = u.onerror = () => etat('repos');
        speechSynthesis.speak(u);
    }

    // ── Question dictée : enregistrement puis transcription locale (Whisper, open source) ──
    const micro = $('iaMicro');
    let enreg = null, flux = null, morceaux = [], travailleur = null, num = 0;
    async function basculerDictee() {
        if (enreg && enreg.state === 'recording') { enreg.stop(); return; }
        if (micro.disabled) return;
        if (!navigator.mediaDevices || !window.MediaRecorder) { alert("Votre navigateur ne permet pas d'enregistrer le son."); return; }
        if ('speechSynthesis' in window) speechSynthesis.cancel();
        try { flux = await navigator.mediaDevices.getUserMedia({ audio: { echoCancellation: true, noiseSuppression: true } }); }
        catch (e) { alert('Accès au micro refusé ou indisponible.'); return; }
        const mime = ['audio/webm;codecs=opus', 'audio/ogg;codecs=opus', 'audio/mp4'].find(t => MediaRecorder.isTypeSupported(t)) || '';
        enreg = new MediaRecorder(flux, mime ? { mimeType: mime } : {}); morceaux = [];
        enreg.ondataavailable = e => e.data.size && morceaux.push(e.data);
        enreg.onstop = transcrire;
        enreg.start(); micro.classList.add('actif'); micro.innerHTML = '<i class="fas fa-stop"></i>';
        etat('ecoute', "OKULA vous écoute… touchez son visage ou le micro quand vous avez terminé.");
        ecouterVolume();
        setTimeout(() => { if (enreg && enreg.state === 'recording') enreg.stop(); }, 60000);
    }
    // L'orbe réagit à la voix
    function ecouterVolume() {
        try {
            const Ctx = window.AudioContext || window.webkitAudioContext, ac = new Ctx(), an = ac.createAnalyser();
            an.fftSize = 512; ac.createMediaStreamSource(flux).connect(an);
            const d = new Uint8Array(an.fftSize);
            (function boucle() {
                if (!enreg || enreg.state !== 'recording') { ac.close(); return; }
                an.getByteTimeDomainData(d); let s = 0; for (const v of d) s += (v - 128) * (v - 128);
                const v = Math.min(1, Math.sqrt(s / d.length) / 40); orbe.niveau(v); okula.niveau(v); requestAnimationFrame(boucle);
            })();
        } catch (e) {}
    }
    micro.addEventListener('click', basculerDictee);
    $('iaOrbe').addEventListener('click', basculerDictee);
    async function transcrire() {
        flux.getTracks().forEach(t => t.stop());
        micro.classList.remove('actif'); micro.innerHTML = '<i class="fas fa-microphone"></i>'; micro.disabled = true;
        etat('reflexion', 'OKULA transcrit votre question…');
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
                    if (d.type === 'modele') etat('reflexion', d.progression >= 100 ? 'Préparation de la reconnaissance vocale (première fois : jusqu\'à une minute)…' : 'Téléchargement de la reconnaissance vocale (environ 77 Mo, une seule fois)… ' + d.progression + ' %');
                    else if (d.type === 'segment') texte += ' ' + d.texte;
                    else if (d.type === 'fini') { travailleur.removeEventListener('message', ecoute); ok(); }
                    else if (d.type === 'erreur') { travailleur.removeEventListener('message', ecoute); ko(new Error(d.message)); }
                };
                travailleur.addEventListener('message', ecoute);
            });
            travailleur.postMessage({ id, audio, modele: 'onnx-community/whisper-base', langue: 'french' }, [audio.buffer]);
            await fini;
            texte = texte.trim();
            if (!texte) { etat('repos', "Je n'ai rien entendu. Réessayez en parlant plus près du micro."); return; }
            etat('repos'); parVoix = true; poser(texte);
        } catch (e) {
            etat('repos', 'La dictée a échoué (' + (e.message || 'erreur inconnue') + '). Vous pouvez écrire votre question.');
        } finally { micro.disabled = false; }
    }

    // ── Paramètres d'OKULA ──
    const modaleOk = new bootstrap.Modal($('modalOkula'));
    const NOMS_F = { anthropic: 'Claude', openai: 'ChatGPT' };
    let params = null;
    function appel(url, methode, corps) {
        return fetch(url, { method: methode || 'GET', headers: { 'X-CSRF-TOKEN': CSRF, 'Content-Type': 'application/json', Accept: 'application/json' }, body: corps ? JSON.stringify(corps) : undefined })
            .then(r => r.json().catch(() => ({ message: 'erreur ' + r.status })).then(j => r.ok ? j : Promise.reject(j)));
    }
    function messageOk(t, erreur) { const m = $('okMessage'); m.textContent = t || ''; m.className = 'mt-2 ' + (erreur ? 'text-danger' : 'text-success'); }
    function majEtats() {
        document.querySelectorAll('[data-etat-de]').forEach(el => {
            const c = params.connexions.find(x => x.fournisseur === el.dataset.etatDe);
            el.textContent = c ? (c.actif ? '● Utilisé par OKULA' : 'Connecté (inactif)') : (el.dataset.etatDe === 'local' && !params.connexions.some(x => x.actif) ? '● Utilisé par OKULA' : '');
        });
        const actif = params.connexions.find(x => x.actif);
        IA_NOM = actif ? actif.libelle : (params.serveur ? 'Claude' : null); CLAUDE = !!IA_NOM;
    }
    function afficher(f) {
        $('okPanneau').hidden = f === 'local'; messageOk('');
        if (f === 'local') return;
        const c = params.connexions.find(x => x.fournisseur === f);
        $('okConnecte').hidden = !c; $('okFormulaire').hidden = !!c;
        $('okNomFournisseur').textContent = NOMS_F[f]; $('okConsole').textContent = params.consoles[f].replace('https://', ''); $('okConsole').href = params.consoles[f];
        if (c) {
            $('okCleMasque').textContent = c.cle; $('okVerifie').textContent = c.verifie_le || '—'; $('okAuto').checked = c.auto;
            const sel = $('okModele'); sel.replaceChildren(new Option(c.modele, c.modele, true, true));
            appel(URLS.base + '/connexions/' + f + '/modeles').then(r => { sel.replaceChildren(...r.modeles.map(m => new Option(m, m, m === c.modele, m === c.modele))); }).catch(e => messageOk(e.message, true));
            if (!c.actif) appel(URLS.base + '/connexions/' + f, 'PATCH', { actif: true }).then(r => { Object.assign(c, r.connexion); params.connexions.forEach(x => { if (x !== c) x.actif = false; }); majEtats(); messageOk(NOMS_F[f] + ' est maintenant utilisé par OKULA.'); });
        } else { $('okCle').value = ''; setTimeout(() => $('okCle').focus(), 150); }
    }
    $('iaParametres').addEventListener('click', function () {
        appel(URLS.base + '/parametres').then(function (r) {
            params = r; $('okIndispo').hidden = r.autorisees;
            document.querySelectorAll('[name=okFournisseur]').forEach(x => x.disabled = !r.autorisees && x.value !== 'local');
            const actif = r.connexions.find(x => x.actif);
            const choix = actif ? actif.fournisseur : 'local';
            document.getElementById('okF_' + choix).checked = true; majEtats(); afficher(choix); modaleOk.show();
        }).catch(function (e) {
            // Erreur serveur : on la dit au lieu de ne rien faire
            etat('repos', "Les paramètres d'OKULA n'ont pas pu s'ouvrir" + (e && e.message ? ' : ' + e.message : '') + '. Réessayez dans un instant ou prévenez un administrateur.');
        });
    });
    document.querySelectorAll('[name=okFournisseur]').forEach(r => r.addEventListener('change', function () {
        if (this.value === 'local') {
            Promise.all(params.connexions.filter(c => c.actif).map(c => appel(URLS.base + '/connexions/' + c.fournisseur, 'PATCH', { actif: false }).then(() => { c.actif = false; })))
                .then(() => { majEtats(); messageOk(''); etat('repos', 'OKULA utilise désormais son seul moteur local.'); });
        }
        afficher(this.value);
    }));
    $('okVoirCle').addEventListener('click', () => { const c = $('okCle'); c.type = c.type === 'password' ? 'text' : 'password'; });
    $('okConnecter').addEventListener('click', function () {
        const f = document.querySelector('[name=okFournisseur]:checked').value, b = this;
        if ($('okCle').value.trim().length < 20) return messageOk('Collez la clé complète.', true);
        b.disabled = true; messageOk('Vérification de la clé auprès de ' + NOMS_F[f] + '…');
        appel(URLS.base + '/connexions', 'POST', { fournisseur: f, cle: $('okCle').value })
            .then(function (r) {
                $('okCle').value = '';
                params.connexions = params.connexions.filter(c => c.fournisseur !== f).map(c => Object.assign(c, { actif: false })).concat([r.connexion]);
                majEtats(); afficher(f); messageOk(r.message); etat('repos', r.message);
            })
            .catch(e => messageOk(e.message || 'La connexion a échoué.', true))
            .finally(() => { b.disabled = false; });
    });
    $('okModele').addEventListener('change', function () {
        const f = document.querySelector('[name=okFournisseur]:checked').value;
        appel(URLS.base + '/connexions/' + f, 'PATCH', { modele: this.value }).then(() => messageOk('Modèle enregistré : ' + this.value + '.')).catch(e => messageOk(e.message, true));
    });
    $('okAuto').addEventListener('change', function () {
        const f = document.querySelector('[name=okFournisseur]:checked').value;
        appel(URLS.base + '/connexions/' + f, 'PATCH', { auto: this.checked }).then(r => { params.connexions.find(c => c.fournisseur === f).auto = r.connexion.auto; messageOk(this.checked ? 'OKULA fera appel à ' + NOMS_F[f] + ' automatiquement.' : 'OKULA vous proposera ' + NOMS_F[f] + ' avant de lui transmettre une question.'); });
    });
    $('okDeconnecter').addEventListener('click', function () {
        const f = document.querySelector('[name=okFournisseur]:checked').value;
        if (!confirm('Déconnecter ' + NOMS_F[f] + ' ? Votre clé sera supprimée d\'OptimiZe.')) return;
        appel(URLS.base + '/connexions/' + f, 'DELETE').then(function (r) {
            params.connexions = params.connexions.filter(c => c.fournisseur !== f); majEtats(); afficher(f); messageOk(r.message);
        });
    });

    if (ia.classList.contains('en-conversation')) defiler();
    champ.focus({ preventScroll: true });
})();
</script>
@endpush
