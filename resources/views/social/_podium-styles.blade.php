{{-- Styles du podium (accueil, « Les plus actifs ») --}}
@once
<style>
.cl-av { border-radius:50%; background:linear-gradient(135deg,#4F46E5,#7C3AED); color:#fff; font-weight:700; display:inline-flex; align-items:center; justify-content:center; overflow:hidden; flex-shrink:0; }
.cl-av img { width:100%; height:100%; object-fit:cover; }
.pd-mois { font-size:.7rem; font-weight:500; color:#94A3B8; white-space:nowrap; }
.pd-podium { display:grid; grid-template-columns:repeat(3, minmax(0, 1fr)); align-items:end; gap:.6rem; padding:1.1rem 1.25rem 0; }
.pd-marche { display:flex; flex-direction:column; align-items:center; gap:.3rem; text-align:center; text-decoration:none; color:inherit; min-width:0; }
.pd-marche:hover .pd-nom { color:#4F46E5; }
.pd-nom { font-size:.78rem; font-weight:700; color:#0F172A; line-height:1.2; max-width:100%; overflow:hidden; text-overflow:ellipsis; display:-webkit-box; -webkit-line-clamp:2; -webkit-box-orient:vertical; }
.pd-pts { font-variant-numeric:tabular-nums; font-weight:800; color:#4F46E5; font-size:.8rem; }
.pd-socle { width:100%; border-radius:10px 10px 0 0; display:flex; justify-content:center; padding-top:.45rem; font-weight:800; font-size:1.25rem; color:#fff; margin-top:.2rem; }
.pd-m1 .pd-socle { height:80px; background:linear-gradient(180deg,#F59E0B,#D97706); }
.pd-m2 .pd-socle { height:58px; background:linear-gradient(180deg,#94A3B8,#64748B); }
.pd-m3 .pd-socle { height:44px; background:linear-gradient(180deg,#D6A06B,#B45309); }
.pd-m1 .cl-av { box-shadow:0 0 0 3px #FDE68A; }
.pd-couronne { color:#D97706; font-size:.85rem; line-height:1; }
.pd-suite { border-top:1px solid #F1F5F9; padding:.35rem 1.25rem; }
.pd-ligne { display:flex; align-items:center; gap:.6rem; padding:.4rem 0; font-size:.82rem; color:#1E293B; text-decoration:none; }
.pd-ligne:hover .pd-n { color:#4F46E5; }
.pd-rg { width:18px; text-align:center; font-weight:800; color:#94A3B8; }
.pd-n { flex:1; min-width:0; overflow:hidden; text-overflow:ellipsis; white-space:nowrap; }
.pd-moi { margin:0 1.25rem 1rem; padding:.6rem .75rem; border-radius:12px; background:#F5F3FF; font-size:.78rem; color:#4C1D95; display:flex; justify-content:space-between; gap:.5rem; flex-wrap:wrap; }
.pd-challenge { margin:0 1.25rem 1rem; padding:.75rem .85rem; border-radius:12px; border:1px dashed #C7D2FE; background:#FAFAFF; }
.pd-ch-titre { font-size:.78rem; font-weight:800; color:#4338CA; text-transform:uppercase; letter-spacing:.04em; }
.pd-mission { display:flex; align-items:center; gap:.5rem; font-size:.8rem; color:#1E293B; text-decoration:none; padding:.3rem 0; min-width:0; }
.pd-mission:hover span { color:#4F46E5; }
</style>
@endonce
