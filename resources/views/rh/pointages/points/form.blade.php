@extends('layouts.app')
@php $nouveau = !$point->exists; $coche = fn($c) => old('_token') ? (bool) old($c) : (bool) $point->$c; @endphp
@section('title', $nouveau ? 'Nouveau point de pointage' : $point->nom)
@section('breadcrumb')
    <ol class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Accueil</a></li>
        <li class="breadcrumb-item"><a href="{{ route('rh.pointages.points.index') }}">Points de pointage</a></li>
        <li class="breadcrumb-item active">{{ $nouveau ? 'Nouveau' : $point->nom }}</li>
    </ol>
@endsection
@push('styles')
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin="">
@endpush
@section('content')
<h1 class="h3 mb-3"><i class="fas fa-qrcode me-2 text-muted"></i>{{ $nouveau ? 'Nouveau point de pointage' : 'Modifier '.$point->nom }}</h1>
<form method="POST" action="{{ $nouveau ? route('rh.pointages.points.store') : route('rh.pointages.points.update', $point) }}">
    @csrf @unless($nouveau) @method('PUT') @endunless
    <div class="row g-3">
        <div class="col-lg-5">
            <div class="card data-card"><div class="card-body">
                <div class="mb-3">
                    <label class="form-label" for="nom">Nom du lieu <span class="text-danger">*</span></label>
                    <input class="form-control @error('nom') is-invalid @enderror" id="nom" name="nom" maxlength="120" required value="{{ old('nom', $point->nom) }}" placeholder="Siège, hall d'entrée">
                    @error('nom')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="mb-3">
                    <label class="form-label" for="emplacement">Emplacement précis</label>
                    <input class="form-control @error('emplacement') is-invalid @enderror" id="emplacement" name="emplacement" maxlength="180" value="{{ old('emplacement', $point->emplacement) }}" placeholder="À côté de l'accueil">
                    <div class="form-text">Affiché sous le nom, sur l'affiche et à l'écran.</div>
                </div>
                <div class="mb-3">
                    <label class="form-label" for="organisation_id">Entité</label>
                    <select class="form-select" id="organisation_id" name="organisation_id">
                        <option value="">Toutes</option>
                        @foreach($entites as $o)<option value="{{ $o->id }}" data-lat="{{ $o->latitude }}" data-lng="{{ $o->longitude }}" @selected(old('organisation_id', $point->organisation_id) == $o->id)>{{ $o->label }}</option>@endforeach
                    </select>
                    <div class="form-text">Pour information : tout agent peut pointer à ce lieu.</div>
                </div>
                <div class="form-check form-switch mb-2"><input class="form-check-input" type="checkbox" role="switch" id="actif" name="actif" value="1" @checked($coche('actif'))><label class="form-check-label" for="actif">Point ouvert</label></div>
                <div class="form-check form-switch"><input class="form-check-input" type="checkbox" role="switch" id="qr_imprime_actif" name="qr_imprime_actif" value="1" @checked($coche('qr_imprime_actif'))><label class="form-check-label" for="qr_imprime_actif">Autoriser le QR imprimé</label>
                    <div class="form-text">Décoché : seul le QR affiché à l'écran, qui change toutes les 30 secondes, permet de pointer.</div></div>
            </div></div>
        </div>
        <div class="col-lg-7">
            <div class="card data-card"><div class="card-body">
                <div class="form-check form-switch mb-3"><input class="form-check-input" type="checkbox" role="switch" id="controle_position" name="controle_position" value="1" @checked($coche('controle_position'))><label class="form-check-label fw-semibold" for="controle_position">Vérifier la position du téléphone</label>
                    <div class="form-text">Loin du lieu, ou sans position, le pointage est enregistré mais reste à valider par le supérieur.</div></div>
                <div id="zonePosition">
                    <div class="d-flex flex-wrap gap-2 mb-2">
                        <button type="button" class="btn btn-sm btn-primary" id="maPosition"><i class="fas fa-location-crosshairs me-1"></i>Prendre ma position actuelle</button>
                        <button type="button" class="btn btn-sm btn-outline-secondary" id="positionEntite" hidden><i class="fas fa-sitemap me-1"></i>Position de l'entité</button>
                    </div>
                    <div id="etatPosition" class="small mb-2" role="status" aria-live="polite" hidden></div>
                    <div id="carte" style="height:330px;border-radius:10px;border:1px solid #E2E8F0;z-index:0;" role="application" aria-label="Carte : cliquez pour placer le lieu"></div>
                    <div class="form-text mb-2">Cliquez sur la carte pour placer le lieu. Le cercle montre la zone où le pointage est validé.</div>
                    <div class="row g-2">
                        <div class="col-4"><label class="form-label" for="latitude">Latitude</label><input class="form-control @error('latitude') is-invalid @enderror" type="number" step="any" min="-90" max="90" id="latitude" name="latitude" value="{{ old('latitude', $point->latitude) }}"></div>
                        <div class="col-4"><label class="form-label" for="longitude">Longitude</label><input class="form-control @error('longitude') is-invalid @enderror" type="number" step="any" min="-180" max="180" id="longitude" name="longitude" value="{{ old('longitude', $point->longitude) }}"></div>
                        <div class="col-4"><label class="form-label" for="rayon">Distance (m)</label><input class="form-control @error('rayon') is-invalid @enderror" type="number" min="30" max="5000" id="rayon" name="rayon" required value="{{ old('rayon', $point->rayon) }}"></div>
                    </div>
                    @error('latitude')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                    @error('rayon')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                </div>
            </div></div>
        </div>
    </div>
    <div class="d-flex gap-2 mt-3"><button class="btn btn-primary"><i class="fas fa-check me-1"></i>Enregistrer</button><a href="{{ route('rh.pointages.points.index') }}" class="btn btn-light">Annuler</a></div>
</form>
@endsection
@push('scripts')
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=" crossorigin=""></script>
<script>
(function () {
    const $ = id => document.getElementById(id), lat = $('latitude'), lng = $('longitude'), rayon = $('rayon'), entite = $('organisation_id');
    const controle = $('controle_position'), zone = $('zonePosition');
    let carte = null, repere = null, cercle = null;
    const pos = () => lat.value !== '' && lng.value !== '' ? [parseFloat(lat.value), parseFloat(lng.value)] : null;
    function dessiner(centrer) {
        if (!carte) return;
        const p = pos();
        if (!p) { if (repere) { repere.remove(); cercle.remove(); repere = cercle = null; } return; }
        if (!repere) {
            repere = L.marker(p, { draggable: true }).addTo(carte); cercle = L.circle(p, { radius: +rayon.value || 200, color: '#4F46E5' }).addTo(carte);
            repere.on('dragend', () => { const q = repere.getLatLng(); placer(q.lat, q.lng, false); });
        } else { repere.setLatLng(p); cercle.setLatLng(p); }
        cercle.setRadius(+rayon.value || 200);
        if (centrer) carte.setView(p, 16);
    }
    function placer(a, b, centrer) { lat.value = a.toFixed(7); lng.value = b.toFixed(7); dessiner(centrer); }
    if (window.L) {
        carte = L.map('carte').setView(pos() || [0.4162, 9.4673], pos() ? 16 : 12);
        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', { maxZoom: 19, attribution: '&copy; contributeurs OpenStreetMap' }).addTo(carte);
        carte.on('click', e => placer(e.latlng.lat, e.latlng.lng, false)); dessiner(false);
    } else $('carte').textContent = 'Carte indisponible : saisissez la latitude et la longitude.';
    [lat, lng].forEach(c => c.addEventListener('change', () => dessiner(true))); rayon.addEventListener('input', () => dessiner(false));
    function basculer() { zone.hidden = !controle.checked; if (controle.checked && carte) setTimeout(() => carte.invalidateSize(), 50); }
    controle.addEventListener('change', basculer); basculer();
    // Position actuelle de l'appareil : sur place, de préférence depuis un téléphone (GPS)
    const bouton = $('maPosition'), etat = $('etatPosition'), libelle = bouton.innerHTML;
    function afficher(texte, classe) { etat.hidden = false; etat.className = 'small mb-2 ' + classe; etat.textContent = texte; }
    bouton.addEventListener('click', () => {
        if (!window.isSecureContext) return afficher('Le navigateur ne donne la position que sur une adresse en https (ou localhost). Placez le lieu sur la carte.', 'text-danger');
        if (!navigator.geolocation) return afficher('Ce navigateur ne donne pas la position. Placez le lieu sur la carte.', 'text-danger');
        bouton.disabled = true; bouton.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span>Recherche de la position…';
        afficher('Autorisez la localisation si le navigateur la demande.', 'text-muted');
        navigator.geolocation.getCurrentPosition(p => {
            bouton.disabled = false; bouton.innerHTML = libelle;
            placer(p.coords.latitude, p.coords.longitude, true);
            const m = Math.round(p.coords.accuracy);
            if (m > 100) afficher('Position prise, mais approximative (à ' + m + ' m près) : un ordinateur se situe souvent mal. Vérifiez le repère sur la carte et déplacez-le au besoin, ou reprenez la position depuis un téléphone sur place.', 'text-warning-emphasis');
            else afficher('Position prise, à ' + m + ' m près. Vérifiez le repère sur la carte, puis enregistrez.', 'text-success');
        }, e => {
            bouton.disabled = false; bouton.innerHTML = libelle;
            afficher(e.code === 1 ? 'Localisation refusée : autorisez-la pour ce site dans les réglages du navigateur, puis réessayez.'
                : e.code === 3 ? 'La position tarde à venir : réessayez, de préférence à l\'extérieur ou près d\'une fenêtre.'
                : 'Position indisponible sur cet appareil. Placez le lieu sur la carte.', 'text-danger');
        }, { enableHighAccuracy: true, timeout: 20000, maximumAge: 0 });
    });
    // Position déjà connue de l'entité choisie
    const opt = () => entite.selectedOptions[0];
    function proposer() { const o = opt(); $('positionEntite').hidden = !(o && o.dataset.lat && o.dataset.lng); }
    entite.addEventListener('change', () => { proposer(); if (!$('positionEntite').hidden && !pos()) $('positionEntite').click(); }); proposer();
    $('positionEntite').addEventListener('click', () => placer(+opt().dataset.lat, +opt().dataset.lng, true));
})();
</script>
@endpush
