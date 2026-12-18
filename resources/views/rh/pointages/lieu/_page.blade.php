{{-- Page de pointage sur téléphone : autonome et légère (aucune bibliothèque à télécharger) --}}
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="robots" content="noindex, nofollow">
<meta name="theme-color" content="{{ config('branding.theme') }}">
<title>@yield('titre', 'Pointage') — {{ config('branding.name') }}</title>
<link rel="icon" href="{{ \App\Http\Controllers\PwaController::icone('icone-192.png') }}">
<style>
*{box-sizing:border-box}
body{margin:0;min-height:100vh;min-height:100dvh;background:#F1F5F9;color:#0F172A;font:16px/1.5 Inter,-apple-system,BlinkMacSystemFont,"Segoe UI",Roboto,sans-serif;display:flex;flex-direction:column;align-items:center;padding:calc(20px + env(safe-area-inset-top)) 16px calc(24px + env(safe-area-inset-bottom))}
.tete{display:flex;align-items:center;gap:10px;font-weight:700;margin-bottom:16px}.tete img{width:36px;height:36px;border-radius:9px}
.carte{width:100%;max-width:430px;background:#fff;border-radius:20px;padding:24px 20px;box-shadow:0 1px 3px rgba(15,23,42,.06),0 10px 30px rgba(15,23,42,.06)}
h1{font-size:1.35rem;line-height:1.25;margin:0 0 4px;text-align:center}.sous{color:#475569;text-align:center;margin:0 0 18px}
.heure{font-size:2.6rem;font-weight:800;text-align:center;line-height:1.1;font-variant-numeric:tabular-nums}
label{display:block;font-weight:600;font-size:.9rem;margin:0 0 5px}
input[type=text],input[type=password]{width:100%;min-height:50px;font-size:1.1rem;padding:10px 14px;border:1.5px solid #CBD5E1;border-radius:12px;background:#fff;color:inherit;margin-bottom:14px}
input:focus-visible,.bouton:focus-visible,a:focus-visible{outline:3px solid #818CF8;outline-offset:2px}
.deux{display:grid;grid-template-columns:1fr 1fr;gap:12px}
.bouton{display:flex;align-items:center;justify-content:center;gap:8px;width:100%;min-height:60px;border:0;border-radius:14px;font-family:inherit;font-weight:700;font-size:1.12rem;line-height:1.2;color:#fff;background:#4F46E5;cursor:pointer;text-decoration:none;text-align:center;padding:10px}
.arrivee{background:#047857}.depart{background:#B45309}.clair{background:#EEF2FF;color:#3730A3}.bouton[disabled]{opacity:.5;cursor:default}
.note{font-size:.86rem;color:#475569;margin:14px 0 0}.centre{text-align:center}
.alerte{border-radius:12px;padding:12px 14px;margin:0 0 14px;font-size:.93rem;background:#FEF2F2;color:#991B1B}.alerte.jaune{background:#FFFBEB;color:#78350F}
.horaires{display:grid;grid-template-columns:1fr 1fr;text-align:center;background:#F8FAFC;border-radius:14px;padding:12px;margin:0 0 16px}.horaires span{display:block;font-size:.8rem;color:#475569}.horaires strong{font-size:1.35rem;font-variant-numeric:tabular-nums}
.rond{width:76px;height:76px;border-radius:50%;display:grid;place-items:center;margin:0 auto 14px;font-size:2.2rem;font-weight:700;color:#fff;background:#047857}.rond.jaune{background:#B45309}.rond.gris{background:#64748B}
[hidden]{display:none!important}
</style>
</head>
<body>
<div class="tete"><img src="{{ \App\Http\Controllers\PwaController::icone('icone-192.png') }}" alt=""><span>{{ config('branding.name') }}</span></div>
<main class="carte">@yield('contenu')</main>
@yield('scripts')
</body>
</html>
