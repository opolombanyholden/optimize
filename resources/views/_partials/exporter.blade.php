{{-- Imprimer / télécharger un tableau de bord (config/exports.php, public/js/exporter.js) --}}
@php
    $exTitre = config('exports.tableaux')[request()->route()->getName()];
    if (($exProjet = request()->route('projet')) instanceof \App\Models\Intranet\Projet) $exTitre .= ' : '.$exProjet->nom;
    $exFiltre = \App\Support\FiltreCollaborateur::cible();
    $exMoi = trim(auth()->user()->prenoms.' '.auth()->user()->name);
    $exInfos = 'Édité le '.now()->translatedFormat('j F Y à H\hi').' par '.$exMoi
        .($exFiltre ? ' · Vue filtrée : '.trim($exFiltre->prenoms.' '.$exFiltre->name) : '');
@endphp
<div class="ex-barre" id="exBarre" data-titre="{{ $exTitre }}" data-infos="{{ $exInfos }}" data-marque="{{ config('branding.name') }}" data-vendor="{{ asset('js/vendor') }}">
    <button type="button" class="btn btn-sm btn-outline-secondary" data-ex="imprimer"><i class="fas fa-print me-1"></i>Imprimer</button>
    <button type="button" class="btn btn-sm btn-outline-secondary" data-ex="pdf"><i class="fas fa-file-pdf me-1" style="color:#DC2626;"></i>PDF</button>
    <button type="button" class="btn btn-sm btn-outline-secondary" data-ex="excel"><i class="fas fa-file-excel me-1" style="color:#15803D;"></i>Excel</button>
    <span class="ex-etat" role="status" aria-live="polite"></span>
</div>
<div class="ex-entete"><strong>{{ $exTitre }}</strong><span>{{ config('branding.name') }} · {{ $exInfos }}</span></div>
{{-- En ligne : la pile « styles » de l'en-tête est déjà rendue quand la barre est incluse --}}
<style>
.ex-barre { display:flex; flex-wrap:wrap; justify-content:flex-end; align-items:center; gap:.4rem; margin-bottom:.75rem; }
.ex-barre .btn { background:#fff; }
.ex-barre .btn:hover { background:#F1F5F9; color:#0F172A; }
.ex-etat { font-size:.78rem; color:#475569; order:-1; }
.ex-entete { display:none; }
/* Rendu du document (PDF) */
body.ex-rendu { background:#fff !important; }
body.ex-rendu .main-content { margin:0 !important; padding:12px !important; width:100% !important; max-width:none !important; left:0 !important; background:#fff !important; overflow:visible !important; height:auto !important; min-height:0 !important; }
body.ex-rendu .ex-entete { display:flex; justify-content:space-between; align-items:baseline; gap:1rem; border-bottom:2px solid #4F46E5; padding-bottom:8px; margin-bottom:14px; font-size:13px; color:#475569; }
body.ex-rendu .ex-entete strong { font-size:20px; color:#0F172A; }
body.ex-rendu :is(.sidebar, #sidebar, .sidebar-overlay, .navbar, .top-navbar, .ex-barre, #chatWidget, .rs-fab, .pwa-barre, .modal, .offcanvas, .fc-bandeau, .main-content > .alert, .main-content form, .main-content button, .main-content .btn, .filters-bar, .ch-nav, .pmp-tabs-scroll, [class$="-head-actions"], .carousel-indicators, .contact-detail-actions, .ms-auto > .btn) { display:none !important; }
body.ex-rendu .main-content * { animation:none !important; transition:none !important; }
body.ex-rendu :is(.table-responsive, [class*="-card-tight"], .kanban-board, .kanban-col-body) { overflow:visible !important; max-height:none !important; }
body.ex-rendu .kanban-board { display:grid !important; grid-template-columns:repeat(auto-fit, minmax(150px, 1fr)); }
body.ex-rendu .kanban-column { width:auto !important; min-width:0 !important; }
@media print {
    @page { size:A4 landscape; margin:10mm; }
    body { background:#fff !important; -webkit-print-color-adjust:exact; print-color-adjust:exact; }
    .main-content { position:static !important; margin:0 !important; padding:0 !important; left:0 !important; width:100% !important; max-width:none !important; background:#fff !important; overflow:visible !important; height:auto !important; min-height:0 !important; }
    body > *:not(.main-content) { display:none !important; }
    .ex-entete { display:flex; justify-content:space-between; align-items:baseline; gap:1rem; border-bottom:2px solid #4F46E5; padding-bottom:6px; margin-bottom:12px; font-size:10pt; color:#475569; }
    .ex-entete strong { font-size:15pt; color:#0F172A; }
    .ex-barre, .fc-bandeau, .main-content > .alert, .main-content form, .main-content button, .main-content .btn, .filters-bar, .ch-nav, .pmp-tabs-scroll, [class$="-head-actions"], .carousel-indicators, .contact-detail-actions, .modal { display:none !important; }
    .table-responsive, [class*="-card-tight"], .kanban-board, .kanban-col-body { overflow:visible !important; max-height:none !important; }
    .kanban-board { display:grid !important; grid-template-columns:repeat(auto-fit, minmax(130px, 1fr)); }
    .kanban-column { width:auto !important; min-width:0 !important; }
    tr, [class*="-list-row"], [class*="kpi"], .kanban-card, .projet-item, .tache-item { break-inside:avoid; }
    h1, h2, h3, h4, h5, h6, [class*="-card-hd"], [class*="-header"] { break-after:avoid; }
    thead { display:table-header-group; }
    a { color:inherit !important; text-decoration:none !important; }
}
</style>
@push('scripts')
<script src="{{ asset('js/exporter.js') }}?v={{ @filemtime(public_path('js/exporter.js')) }}"></script>
@endpush
