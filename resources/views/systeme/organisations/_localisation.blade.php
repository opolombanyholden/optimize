{{-- Géolocalisation (carte OpenStreetMap) et croquis d'accès d'une organisation. Variable facultative : $organisation --}}
@php
    $org = $organisation ?? null;
    $lat = old('latitude', $org?->latitude);
    $lng = old('longitude', $org?->longitude);
@endphp
<div class="col-12"><hr class="my-2"><h5 class="mb-0" style="font-size:1rem;"><i class="fas fa-map-location-dot me-2 text-primary"></i>Géolocalisation et plan d'accès</h5></div>

<div class="col-12 col-lg-7">
    <label class="form-label" for="geoRecherche">Position sur la carte</label>
    <div class="input-group input-group-sm mb-2">
        <input type="search" id="geoRecherche" class="form-control" placeholder="Rechercher une adresse, un quartier, une ville…" aria-label="Rechercher une adresse">
        <button type="button" class="btn btn-outline-secondary" id="geoChercher"><i class="fas fa-magnifying-glass"></i></button>
        <button type="button" class="btn btn-outline-secondary" id="geoMoi" title="Utiliser ma position actuelle"><i class="fas fa-location-crosshairs me-1"></i>Ma position</button>
    </div>
    <div id="geoResultats" class="list-group mb-2" style="font-size:.82rem;"></div>
    <div id="geoCarte" style="height:320px; border-radius:10px; border:1px solid #E2E8F0;" role="application" aria-label="Carte : cliquez pour placer le repère de l'entité"></div>
    <div class="row g-2 mt-1 align-items-end">
        <div class="col-5">
            <label for="latitude" class="form-label mb-1" style="font-size:.8rem;">Latitude</label>
            <input type="number" step="0.0000001" min="-90" max="90" name="latitude" id="latitude" class="form-control form-control-sm @error('latitude') is-invalid @enderror" value="{{ $lat }}">
        </div>
        <div class="col-5">
            <label for="longitude" class="form-label mb-1" style="font-size:.8rem;">Longitude</label>
            <input type="number" step="0.0000001" min="-180" max="180" name="longitude" id="longitude" class="form-control form-control-sm @error('longitude') is-invalid @enderror" value="{{ $lng }}">
        </div>
        <div class="col-2"><button type="button" class="btn btn-sm btn-outline-danger w-100" id="geoEffacer" title="Retirer la position"><i class="fas fa-xmark"></i></button></div>
    </div>
    @error('latitude')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
    <div class="form-text">Cliquez sur la carte pour placer le repère, puis faites-le glisser pour l'ajuster.</div>
</div>

<div class="col-12 col-lg-5">
    <label for="croquis" class="form-label">Croquis / plan d'accès</label>
    <input type="file" name="croquis" id="croquis" accept="image/jpeg,image/png,image/webp,application/pdf" class="form-control @error('croquis') is-invalid @enderror">
    @error('croquis')<div class="invalid-feedback">{{ $message }}</div>@enderror
    <div class="form-text">Image (JPG, PNG, WebP) ou PDF, 10 Mo au maximum. Par exemple un plan dessiné pour trouver le bâtiment.</div>
    <div id="croquisApercu" class="mt-2" hidden><img alt="Aperçu du nouveau croquis" style="max-width:100%; max-height:220px; border-radius:8px; border:1px solid #E2E8F0;"></div>
    @if($org?->croquis)
        <div class="mt-2 p-2 border rounded-3" id="croquisActuel">
            <div style="font-size:.78rem;" class="text-muted mb-1">Croquis actuel : {{ $org->croquis_nom ?: basename($org->croquis) }}</div>
            @if($org->croquisEstImage())
                <img src="{{ $org->croquisUrl() }}" alt="Croquis actuel" style="max-width:100%; max-height:200px; border-radius:6px;">
            @else
                <a href="{{ $org->croquisUrl() }}" target="_blank" rel="noopener"><i class="fas fa-file-pdf me-1"></i>Ouvrir le PDF</a>
            @endif
            <div class="form-check mt-2">
                <input class="form-check-input" type="checkbox" name="supprimer_croquis" value="1" id="supprimerCroquis">
                <label class="form-check-label" for="supprimerCroquis" style="font-size:.82rem;">Supprimer ce croquis</label>
            </div>
        </div>
    @endif
</div>

@push('styles')
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin="">
@endpush
@push('scripts')
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=" crossorigin=""></script>
<script>
(function () {
    if (!window.L) return;
    const LIBREVILLE = [0.4162, 9.4673];
    const champLat = document.getElementById('latitude'), champLng = document.getElementById('longitude');
    const depart = champLat.value && champLng.value ? [parseFloat(champLat.value), parseFloat(champLng.value)] : null;
    const carte = L.map('geoCarte').setView(depart || LIBREVILLE, depart ? 16 : 12);
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', { maxZoom: 19, attribution: '&copy; contributeurs OpenStreetMap' }).addTo(carte);
    let repere = null;
    const arrondi = v => Math.round(v * 1e7) / 1e7;
    function placer(lat, lng, centrer) {
        if (!repere) {
            repere = L.marker([lat, lng], { draggable: true }).addTo(carte);
            repere.on('dragend', () => { const p = repere.getLatLng(); champLat.value = arrondi(p.lat); champLng.value = arrondi(p.lng); });
        } else repere.setLatLng([lat, lng]);
        champLat.value = arrondi(lat); champLng.value = arrondi(lng);
        if (centrer) carte.setView([lat, lng], Math.max(carte.getZoom(), 16));
    }
    if (depart) placer(depart[0], depart[1], false);
    carte.on('click', e => placer(e.latlng.lat, e.latlng.lng, false));
    [champLat, champLng].forEach(c => c.addEventListener('change', function () {
        const a = parseFloat(champLat.value), b = parseFloat(champLng.value);
        if (!isNaN(a) && !isNaN(b) && Math.abs(a) <= 90 && Math.abs(b) <= 180) placer(a, b, true);
    }));
    document.getElementById('geoEffacer').addEventListener('click', function () {
        if (repere) { carte.removeLayer(repere); repere = null; }
        champLat.value = ''; champLng.value = '';
    });
    document.getElementById('geoMoi').addEventListener('click', function () {
        if (!navigator.geolocation) return alert("La géolocalisation n'est pas disponible dans ce navigateur.");
        navigator.geolocation.getCurrentPosition(p => placer(p.coords.latitude, p.coords.longitude, true),
            () => alert("Position indisponible : autorisez la localisation dans le navigateur."), { enableHighAccuracy: true, timeout: 10000 });
    });
    // Recherche d'adresse (OpenStreetMap Nominatim)
    const resultats = document.getElementById('geoResultats'), recherche = document.getElementById('geoRecherche');
    function chercher() {
        const q = recherche.value.trim(); if (q.length < 3) return;
        resultats.innerHTML = '<div class="list-group-item text-muted">Recherche…</div>';
        fetch('https://nominatim.openstreetmap.org/search?format=json&limit=5&accept-language=fr&q=' + encodeURIComponent(q))
            .then(r => r.json())
            .then(function (liste) {
                resultats.innerHTML = '';
                if (!liste.length) { resultats.innerHTML = '<div class="list-group-item text-muted">Aucun lieu trouvé.</div>'; return; }
                liste.forEach(function (l) {
                    const b = document.createElement('button'); b.type = 'button'; b.className = 'list-group-item list-group-item-action'; b.textContent = l.display_name;
                    b.addEventListener('click', () => { placer(parseFloat(l.lat), parseFloat(l.lon), true); resultats.innerHTML = ''; });
                    resultats.appendChild(b);
                });
            })
            .catch(() => { resultats.innerHTML = '<div class="list-group-item text-danger">La recherche a échoué.</div>'; });
    }
    document.getElementById('geoChercher').addEventListener('click', chercher);
    recherche.addEventListener('keydown', e => { if (e.key === 'Enter') { e.preventDefault(); chercher(); } });
    // Aperçu du croquis choisi
    document.getElementById('croquis').addEventListener('change', function () {
        const f = this.files[0], ap = document.getElementById('croquisApercu');
        if (f && f.type.startsWith('image/')) { ap.querySelector('img').src = URL.createObjectURL(f); ap.hidden = false; } else ap.hidden = true;
    });
})();
</script>
@endpush
