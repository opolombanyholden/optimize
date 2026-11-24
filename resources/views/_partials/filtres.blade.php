{{-- Filtres avancés et tri d'une liste : @include('_partials.filtres', ['liste' => 'tache_intranet'])  — voir config/filtres.php --}}
@php
    $fl = \App\Support\FiltresListe::pourVue($liste);
    $nb = count($fl['demandes']);
    $L = fn($f, $tri = null, $sens = 'asc') => \App\Support\FiltresListe::lien($f, $tri, $sens, $fl['reste']);
@endphp
<div class="fl mb-3" data-filtres>
    <div class="fl-barre">
        <button type="button" class="btn btn-sm {{ $nb ? 'btn-primary' : 'btn-outline-secondary' }}" data-fl-ouvrir aria-expanded="false" aria-controls="flPanneau">
            <i class="fas fa-filter me-1"></i>Filtres avancés @if($nb)<span class="badge text-bg-light ms-1">{{ $nb }}</span>@endif
        </button>
        <div class="dropdown">
            <button type="button" class="btn btn-sm btn-outline-secondary dropdown-toggle" data-bs-toggle="dropdown"><i class="fas fa-bolt me-1"></i>Filtres rapides</button>
            <ul class="dropdown-menu">
                @foreach($fl['rapides'] as [$ic, $lib, $f])
                <li><a class="dropdown-item" href="{{ $L($f, $fl['tri'], $fl['sens']) }}"><i class="fas fa-{{ $ic }} fa-fw me-2 text-muted"></i>{{ $lib }}</a></li>
                @endforeach
                @if($fl['enregistres']->count())
                <li><hr class="dropdown-divider"></li>
                <li><h6 class="dropdown-header">Mes filtres</h6></li>
                @foreach($fl['enregistres'] as $e)
                <li class="d-flex align-items-center">
                    <a class="dropdown-item" href="{{ $L($e->parametres['f'] ?? [], $e->parametres['tri'] ?? null, $e->parametres['sens'] ?? 'asc') }}"><i class="fas fa-star fa-fw me-2 text-warning"></i>{{ $e->nom }}</a>
                    <form method="POST" action="{{ route('filtres.destroy', $e->id) }}" class="pe-2" onsubmit="return confirm('Supprimer ce filtre enregistré ?');">@csrf @method('DELETE')
                        <button class="btn btn-sm btn-link text-danger p-1" aria-label="Supprimer le filtre {{ $e->nom }}"><i class="fas fa-xmark"></i></button>
                    </form>
                </li>
                @endforeach
                @endif
            </ul>
        </div>
        @if($fl['tris'])
        <form method="GET" class="fl-tri" data-fl-form>
            @foreach(\Illuminate\Support\Arr::dot($fl['reste'] + ['f' => $fl['demandes']]) as $k => $v)
                @if(is_scalar($v))<input type="hidden" name="{{ preg_replace('/\.([^.]+)/', '[$1]', $k) }}" value="{{ $v }}">@endif
            @endforeach
            <label for="flTri" class="visually-hidden">Trier par</label>
            <select name="ftri" id="flTri" class="form-select form-select-sm" data-natif onchange="this.form.submit()">
                <option value="">Tri habituel</option>
                @foreach($fl['tris'] as $k => $lib)<option value="{{ $k }}" @selected($fl['tri'] === $k)>Trier : {{ $lib }}</option>@endforeach
            </select>
            <input type="hidden" name="fsens" value="{{ $fl['sens'] }}">
            @if($fl['tri'])
            <button type="submit" name="fsens" value="{{ $fl['sens'] === 'asc' ? 'desc' : 'asc' }}" class="btn btn-sm btn-outline-secondary" title="Inverser l'ordre"><i class="fas fa-arrow-{{ $fl['sens'] === 'asc' ? 'up-short-wide' : 'down-wide-short' }}"></i></button>
            @endif
        </form>
        @endif
        @foreach($fl['resume'] as $cle => $texte)
        <a class="fl-puce" href="{{ $L(\Illuminate\Support\Arr::except($fl['demandes'], [$cle]), $fl['tri'], $fl['sens']) }}" title="Retirer ce filtre">{{ $texte }} <i class="fas fa-xmark"></i></a>
        @endforeach
        @if($nb)<a class="fl-tout" href="{{ $L([]) }}">Tout effacer</a>@endif
    </div>

    <div id="flPanneau" class="fl-panneau" hidden>
        <form method="GET" data-fl-form data-fl-saisie>
            @foreach(\Illuminate\Support\Arr::dot($fl['reste']) as $k => $v)
                @if(is_scalar($v))<input type="hidden" name="{{ preg_replace('/\.([^.]+)/', '[$1]', $k) }}" value="{{ $v }}">@endif
            @endforeach
            @if($fl['tri'])<input type="hidden" name="ftri" value="{{ $fl['tri'] }}"><input type="hidden" name="fsens" value="{{ $fl['sens'] }}">@endif
            <div class="fl-lignes"></div>
            <div class="d-flex flex-wrap gap-2 align-items-center">
                <select class="form-select form-select-sm fl-ajout" data-natif aria-label="Ajouter un filtre"><option value="">+ Ajouter un filtre…</option></select>
                <button class="btn btn-sm btn-primary ms-auto"><i class="fas fa-check me-1"></i>Appliquer</button>
            </div>
        </form>
        @if($nb || $fl['tri'])
        <form method="POST" action="{{ route('filtres.store') }}" class="fl-enregistrer">@csrf
            <input type="hidden" name="liste" value="{{ $liste }}">
            @foreach(\Illuminate\Support\Arr::dot(['f' => $fl['demandes']]) as $k => $v)
                @if(is_scalar($v))<input type="hidden" name="{{ preg_replace('/\.([^.]+)/', '[$1]', $k) }}" value="{{ $v }}">@endif
            @endforeach
            @if($fl['tri'])<input type="hidden" name="ftri" value="{{ $fl['tri'] }}"><input type="hidden" name="fsens" value="{{ $fl['sens'] }}">@endif
            <input type="text" name="nom" maxlength="60" required class="form-control form-control-sm" placeholder="Nom du filtre" aria-label="Nom du filtre à enregistrer">
            <button class="btn btn-sm btn-outline-secondary text-nowrap"><i class="fas fa-star me-1"></i>Enregistrer ce filtre</button>
        </form>
        @endif
    </div>
    <script type="application/json" data-fl-config>{!! json_encode(['champs' => $fl['champs'], 'sources' => $fl['sources'], 'demandes' => (object) $fl['demandes'], 'sansValeur' => \App\Support\FiltresListe::SANS_VALEUR], JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE) !!}</script>
</div>
@once
@push('styles')
<style>
.fl-barre { display:flex; flex-wrap:wrap; gap:.45rem; align-items:center; }
.fl-tri { display:flex; gap:.3rem; }
.fl-tri .form-select { width:auto; min-width:150px; }
.fl-puce { font-size:.76rem; background:#EEF2FF; color:#4338CA; border-radius:20px; padding:.25rem .7rem; text-decoration:none; max-width:100%; overflow-wrap:anywhere; }
.fl-puce:hover { background:#E0E7FF; color:#3730A3; }
.fl-tout { font-size:.76rem; color:#DC2626; }
.fl-panneau { background:#fff; border:1px solid #E2E8F0; border-radius:12px; padding:.8rem .9rem; margin-top:.5rem; }
.fl-ligne { display:grid; grid-template-columns:170px 180px minmax(0,1fr) 32px; gap:.5rem; align-items:start; margin-bottom:.5rem; }
.fl-ligne-lib { font-size:.8rem; font-weight:600; color:#475569; padding-top:.35rem; }
.fl-dates { display:flex; gap:.4rem; align-items:center; font-size:.8rem; color:#64748B; }
.fl-ajout { width:auto; min-width:200px; }
.fl-enregistrer { display:flex; gap:.45rem; border-top:1px solid #F1F5F9; padding-top:.7rem; margin-top:.7rem; max-width:460px; }
@media (max-width: 767.98px) {
    .fl-ligne { grid-template-columns:minmax(0,1fr) 32px; }
    .fl-ligne-lib, .fl-op, .fl-val { grid-column:1; }
    .fl-ligne .fl-oter { grid-column:2; grid-row:1; }
    .fl-dates { flex-wrap:wrap; }
}
</style>
@endpush
@push('scripts')
<script src="{{ asset('js/filtres-liste.js') }}?v={{ @filemtime(public_path('js/filtres-liste.js')) }}"></script>
@endpush
@endonce
