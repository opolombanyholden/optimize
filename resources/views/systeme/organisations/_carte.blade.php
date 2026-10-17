{{-- Affichage de la position (carte) et du croquis d'accès d'une organisation. Variable : $org --}}
@if($org->aPosition() || $org->croquis)
<div class="contact-detail-card mt-3">
    <h4 class="contact-detail-card-title"><i class="fas fa-map-location-dot"></i> Accès</h4>
    @if($org->aPosition())
        <div id="carteEntite" style="height:260px; border-radius:10px; border:1px solid #E2E8F0;" role="img"
             aria-label="Carte : position de {{ $org->label }}" data-lat="{{ $org->latitude }}" data-lng="{{ $org->longitude }}" data-nom="{{ $org->label }}"></div>
        <div class="d-flex flex-wrap gap-2 mt-2" style="font-size:.8rem;">
            <a href="https://www.google.com/maps/dir/?api=1&destination={{ $org->latitude }},{{ $org->longitude }}" target="_blank" rel="noopener" class="btn btn-sm btn-outline-primary"><i class="fas fa-route me-1"></i>Itinéraire</a>
            <a href="https://www.openstreetmap.org/?mlat={{ $org->latitude }}&mlon={{ $org->longitude }}#map=17/{{ $org->latitude }}/{{ $org->longitude }}" target="_blank" rel="noopener" class="btn btn-sm btn-light"><i class="fas fa-up-right-from-square me-1"></i>Ouvrir la carte</a>
            <span class="text-muted align-self-center">{{ number_format($org->latitude, 6, '.', '') }}, {{ number_format($org->longitude, 6, '.', '') }}</span>
        </div>
    @endif
    @if($org->croquis)
        <div class="{{ $org->aPosition() ? 'mt-3' : '' }}">
            <div class="text-muted mb-1" style="font-size:.78rem;"><i class="fas fa-pencil-ruler me-1"></i>Croquis d'accès</div>
            @if($org->croquisEstImage())
                <img src="{{ $org->croquisUrl() }}" alt="Croquis d'accès — {{ $org->label }}" class="lightbox-trigger" data-src="{{ $org->croquisUrl() }}" data-name="Croquis d'accès — {{ $org->label }}"
                     style="max-width:100%; max-height:320px; border-radius:10px; border:1px solid #E2E8F0; cursor:zoom-in;">
            @else
                <a href="{{ $org->croquisUrl() }}" target="_blank" rel="noopener" class="btn btn-sm btn-light"><i class="fas fa-file-pdf me-1 text-danger"></i>{{ $org->croquis_nom ?: 'Ouvrir le croquis (PDF)' }}</a>
            @endif
        </div>
    @endif
</div>

@if($org->croquis && $org->croquisEstImage())
    @include('intranet._partials.lightbox')
@endif
@if($org->aPosition())
    @push('styles')
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin="">
    @endpush
    @push('scripts')
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=" crossorigin=""></script>
    <script>
    (function () {
        const el = document.getElementById('carteEntite'); if (!el || !window.L) return;
        const pos = [parseFloat(el.dataset.lat), parseFloat(el.dataset.lng)];
        const carte = L.map(el, { scrollWheelZoom: false }).setView(pos, 16);
        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', { maxZoom: 19, attribution: '&copy; contributeurs OpenStreetMap' }).addTo(carte);
        L.marker(pos).addTo(carte).bindPopup(document.createTextNode(el.dataset.nom));
    })();
    </script>
    @endpush
@endif
@endif
