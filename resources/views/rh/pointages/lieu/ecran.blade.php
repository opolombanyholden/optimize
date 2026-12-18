{{-- Affichage plein écran d'un point de pointage (télévision, tablette, ordinateur d'accueil) --}}
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="robots" content="noindex, nofollow">
<meta name="apple-mobile-web-app-capable" content="yes"><meta name="mobile-web-app-capable" content="yes">
<title>Pointage — {{ $point->nom }}</title>
<link rel="icon" href="{{ \App\Http\Controllers\PwaController::icone('icone-192.png') }}">
<style>
*{box-sizing:border-box}html,body{height:100%;margin:0}
body{background:#0F172A;color:#fff;font-family:Inter,-apple-system,BlinkMacSystemFont,"Segoe UI",Roboto,sans-serif;display:grid;place-items:center;padding:3vmin;overflow:hidden}
.grille{display:grid;grid-template-columns:auto minmax(0,1fr);gap:6vmin;align-items:center;max-width:1700px}
.cadre{background:#fff;border-radius:3vmin;padding:2vmin;width:min(74vh,46vw);aspect-ratio:1;display:grid;place-items:center;position:relative}
.cadre img{width:100%;height:100%;display:block;image-rendering:pixelated}
.marque{display:flex;align-items:center;gap:1.4vmin;font-size:2.6vmin;font-weight:700;color:#CBD5E1}.marque img{width:5.5vmin;height:5.5vmin;border-radius:1.2vmin}
.heure{font-size:15vmin;font-weight:800;line-height:1;margin:2.5vmin 0 .5vmin;font-variant-numeric:tabular-nums;letter-spacing:-.02em}
.date{font-size:3.2vmin;color:#CBD5E1}.date::first-letter{text-transform:uppercase}
h1{font-size:5vmin;line-height:1.15;margin:4vmin 0 .5vmin;overflow-wrap:anywhere}.ou{font-size:2.8vmin;color:#CBD5E1;margin:0}
ol{font-size:2.8vmin;line-height:1.5;padding-left:1.3em;margin:3vmin 0}
.jauge{height:1vmin;border-radius:1vmin;background:#334155;overflow:hidden}.jauge i{display:block;height:100%;background:#34D399;width:100%;transform-origin:left}
.note{font-size:2vmin;color:#94A3B8;margin:1.2vmin 0 0}
.panne{color:#0F172A;text-align:center;font-size:3vmin;font-weight:700;padding:4vmin}
#plein{position:fixed;right:16px;bottom:16px;background:#1E293B;color:#E2E8F0;border:1px solid #475569;border-radius:10px;padding:10px 16px;font-family:inherit;font-weight:600;font-size:15px;cursor:pointer}
:fullscreen #plein{display:none}[hidden]{display:none!important}
@media (orientation:portrait){.grille{grid-template-columns:1fr;gap:4vmin;text-align:center;justify-items:center}.cadre{width:min(84vw,52vh)}.marque{justify-content:center}ol{display:none}.jauge{width:60vw;margin:3vmin auto 0}h1{margin-top:2.5vmin}}
@media (prefers-reduced-motion:reduce){.jauge{display:none}}
</style>
</head>
<body>
<div class="grille">
    <div class="cadre"><img id="qr" alt="QR code de pointage" hidden><div class="panne" id="panne">Chargement du QR code…</div></div>
    <div>
        <div class="marque"><img src="{{ \App\Http\Controllers\PwaController::icone('icone-192.png') }}" alt=""><span>{{ config('branding.name') }} · Pointage</span></div>
        <div class="heure" id="heure">--:--</div>
        <div class="date" id="date"></div>
        <h1 id="nom">{{ $point->nom }}</h1>
        <p class="ou" id="ou">{{ $point->emplacement }}</p>
        <ol><li>Scannez le QR code avec l'appareil photo du téléphone.</li><li>Ouvrez le lien proposé.</li><li>Touchez « Arrivée » ou « Départ ».</li></ol>
        <div class="jauge" aria-hidden="true"><i id="jauge"></i></div>
        <p class="note">Ce QR code change toutes les {{ \App\Models\PointPointage::CRENEAU }} secondes.</p>
    </div>
</div>
<button type="button" id="plein">Plein écran</button>
<script>
(function () {
    var URL_QR = @json(route('pointage.point.ecran.qr', $point->ecran_token, false)), DUREE = @json(\App\Models\PointPointage::CRENEAU);
    var $ = function (id) { return document.getElementById(id); }, decalage = null, recu = 0, minuteur = null;
    function montrer(texte) { $('panne').textContent = texte || ''; $('panne').hidden = !texte; $('qr').hidden = !!texte; }
    function demander() {
        clearTimeout(minuteur);
        fetch(URL_QR, { cache: 'no-store', headers: { Accept: 'application/json' } }).then(function (r) {
            if (r.status === 404) { location.reload(); throw 0; }
            if (!r.ok) throw 0;
            return r.json();
        }).then(function (d) {
            recu = Date.now();
            // Heure du serveur : l'horloge de l'écran peut être déréglée
            decalage = Date.parse(d.heure + 'Z') - Date.now();
            $('nom').textContent = d.nom; $('ou').textContent = d.emplacement || '';
            if (d.image) { $('qr').src = d.image; montrer(''); } else montrer('Ce lieu de pointage est fermé.');
            var j = $('jauge'); j.style.transition = 'none'; j.style.transform = 'scaleX(' + d.reste / DUREE + ')';
            requestAnimationFrame(function () { requestAnimationFrame(function () { j.style.transition = 'transform ' + d.reste + 's linear'; j.style.transform = 'scaleX(0)'; }); });
            minuteur = setTimeout(demander, d.reste * 1000 + 300);
        }).catch(function () {
            // Un QR périmé ne doit pas rester affiché
            if (Date.now() - recu > DUREE * 2000) montrer('Connexion interrompue. Le QR code reviendra automatiquement.');
            minuteur = setTimeout(demander, 5000);
        });
    }
    function horloge() {
        if (decalage === null) return;
        var h = new Date(Date.now() + decalage);
        $('heure').textContent = h.toISOString().slice(11, 16);
        $('date').textContent = h.toLocaleDateString('fr-FR', { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric', timeZone: 'UTC' });
    }
    setInterval(horloge, 1000); demander(); setTimeout(horloge, 600);
    // Écran gardé allumé, et nouvelle demande au réveil
    function veille() { if (navigator.wakeLock) navigator.wakeLock.request('screen').catch(function () {}); }
    document.addEventListener('visibilitychange', function () { if (!document.hidden) { veille(); demander(); } });
    veille();
    $('plein').addEventListener('click', function () { var e = document.documentElement; (e.requestFullscreen || e.webkitRequestFullscreen || function () {}).call(e); veille(); });
})();
</script>
</body>
</html>
