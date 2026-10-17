{{-- Organisation parente et responsable : listes avec recherche (Tom Select). Variables : $parents, $users, $valParent, $valChef --}}
<div class="col-12 col-md-6">
    <label for="peres" class="form-label">Organisation parente</label>
    <select name="peres" id="peres" class="@error('peres') is-invalid @enderror" placeholder="Rechercher une entité… (vide = racine)" autocomplete="off">
        <option value="">Aucune (racine de l'organigramme)</option>
        @foreach($parents as $p)
            <option value="{{ $p->id }}" @selected((string) $valParent === (string) $p->id)
                data-type="{{ $p->type ? \Illuminate\Support\Str::ucfirst(mb_strtolower($p->type->label)) : '' }}" data-parent="{{ $p->parent?->label }}" data-code="{{ $p->code }}">{{ $p->label }}</option>
        @endforeach
    </select>
    @error('peres')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
    <div class="form-text">L'entité sous laquelle celle-ci apparaît dans l'organigramme.</div>
</div>

<div class="col-12 col-md-6">
    <label for="chefs" class="form-label">Responsable</label>
    <select name="chefs" id="chefs" class="@error('chefs') is-invalid @enderror" placeholder="Rechercher un collaborateur…" autocomplete="off">
        <option value="">Non défini</option>
        @foreach($users as $u)
            <option value="{{ $u->id }}" @selected((string) $valChef === (string) $u->id)
                data-poste="{{ $u->poste }}" data-email="{{ $u->email }}" data-initiales="{{ mb_strtoupper(mb_substr($u->prenoms ?: $u->name, 0, 1).mb_substr($u->name, 0, 1)) }}">{{ trim($u->prenoms.' '.$u->name) }}</option>
        @endforeach
    </select>
    @error('chefs')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
    <div class="form-text">Le collaborateur qui dirige l'entité.</div>
</div>

@once
@push('styles')
<link href="https://cdn.jsdelivr.net/npm/tom-select@2.3.1/dist/css/tom-select.bootstrap5.min.css" rel="stylesheet" integrity="sha384-piG3EtH1fBnPi68q4spy+Qgpb0dHK1D1dwk0GaHwFkvmUxYi526bBlk3xJcjEBsD" crossorigin="anonymous">
<style>
.ts-wrapper.single .ts-control { min-height:42px; border-radius:10px; padding-left:.75rem; }
.ts-wrapper.is-invalid .ts-control { border-color:#DC3545; }
.ts-dropdown { z-index:10060; border-radius:12px; box-shadow:0 18px 40px -18px rgba(15,23,42,.35); padding:.25rem; }
.ts-dropdown .option { border-radius:8px; padding:.45rem .6rem; }
.ts-dropdown .active { background:#F5F3FF; color:inherit; }
.org-opt { display:flex; align-items:center; gap:.6rem; min-width:0; }
.org-opt .ic { width:30px; height:30px; border-radius:8px; display:grid; place-items:center; flex-shrink:0; font-size:.72rem; font-weight:700; color:#fff; }
.org-opt .t { font-weight:600; font-size:.86rem; color:#0F172A; line-height:1.2; }
.org-opt .s { font-size:.72rem; color:#64748B; white-space:nowrap; overflow:hidden; text-overflow:ellipsis; }
.ts-control .org-opt .ic { width:24px; height:24px; font-size:.62rem; }
.ts-control .org-opt .s { display:none; }
.ts-dropdown .highlight { background:#EDE9FE; border-radius:3px; }
.ts-dropdown .dropdown-input-wrap { padding:.35rem .35rem .4rem; }
.ts-dropdown .dropdown-input { border:1px solid #E2E8F0; border-radius:9px; padding:.45rem .7rem; width:100%; }
.ts-dropdown .dropdown-input:focus { outline:none; border-color:#A78BFA; box-shadow:0 0 0 3px rgba(167,139,250,.25); }
</style>
@endpush
@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/tom-select@2.3.1/dist/js/tom-select.complete.min.js" integrity="sha384-cnROoUgVILyibe3J0zhzWoJ9p2WmdnK7j/BOTSWqVDbC1pVw2d+i6Q/1ESKJKCYf" crossorigin="anonymous"></script>
<script>
(function () {
    if (typeof TomSelect === 'undefined') return;
    const e = s => String(s ?? '').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
    const PALETTE = ['#7C3AED', '#059669', '#D97706', '#0891B2', '#0D9488', '#4F46E5', '#DC2626', '#16A34A'];
    const commun = { allowEmptyOption: true, maxOptions: null, dropdownParent: 'body', plugins: ['clear_button', 'dropdown_input'], diacritics: true };

    // Organisation parente : nom, type et position dans l'organigramme
    new TomSelect('#peres', Object.assign({}, commun, {
        searchField: ['text', 'type', 'parent', 'code'],
        render: {
            option: (d, esc) => d.value === ''
                ? '<div class="org-opt"><span class="ic" style="background:#94A3B8"><i class="fas fa-sitemap"></i></span><div><div class="t">' + esc(d.text) + '</div><div class="s">Tout en haut de l\'organigramme</div></div></div>'
                : '<div class="org-opt"><span class="ic" style="background:#0D9488"><i class="fas fa-sitemap"></i></span><div style="min-width:0"><div class="t">' + esc(d.text) + (d.code ? ' <span class="s" style="display:inline">· ' + esc(d.code) + '</span>' : '') + '</div><div class="s">' + [d.type, d.parent ? 'sous ' + d.parent : null].filter(Boolean).map(esc).join(' · ') + '</div></div></div>',
            item: (d, esc) => '<div class="org-opt"><span class="ic" style="background:' + (d.value === '' ? '#94A3B8' : '#0D9488') + '"><i class="fas fa-sitemap"></i></span><span class="t">' + esc(d.text) + '</span></div>',
            no_results: () => '<div class="no-results p-2 text-muted">Aucune entité ne correspond.</div>',
        },
    }));

    // Responsable : initiales, nom, poste et email
    new TomSelect('#chefs', Object.assign({}, commun, {
        searchField: ['text', 'poste', 'email'],
        render: {
            option: (d, esc) => d.value === ''
                ? '<div class="org-opt"><span class="ic" style="background:#CBD5E1"><i class="fas fa-user"></i></span><div class="t">' + esc(d.text) + '</div></div>'
                : '<div class="org-opt"><span class="ic" style="background:' + PALETTE[d.value % 8] + '">' + esc(d.initiales) + '</span><div style="min-width:0"><div class="t">' + esc(d.text) + '</div><div class="s">' + [d.poste, d.email].filter(Boolean).map(esc).join(' · ') + '</div></div></div>',
            item: (d, esc) => '<div class="org-opt"><span class="ic" style="background:' + (d.value === '' ? '#CBD5E1' : PALETTE[d.value % 8]) + '">' + (d.value === '' ? '<i class="fas fa-user"></i>' : esc(d.initiales)) + '</span><span class="t">' + esc(d.text) + '</span></div>',
            no_results: () => '<div class="no-results p-2 text-muted">Aucun collaborateur ne correspond.</div>',
        },
    }));
    document.querySelectorAll('#peres, #chefs').forEach(s => { if (s.classList.contains('is-invalid')) s.tomselect?.wrapper.classList.add('is-invalid'); });
})();
</script>
@endpush
@endonce
