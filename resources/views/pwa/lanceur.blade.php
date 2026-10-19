<!doctype html>
<html lang="fr">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="theme-color" content="#0F172A">
<title>{{ config('branding.name') }}</title>
<style>body{margin:0;min-height:100vh;display:grid;place-items:center;background:#0B1024;color:#94A3B8;font-family:Inter,-apple-system,"Segoe UI",Roboto,sans-serif}</style>
</head>
<body>
<p>Ouverture de {{ config('branding.name') }}…</p>
<script>
    try { @if($lanceur) localStorage.setItem('optimize.lanceur', @json($lanceur)); @endif } catch (e) {}
    location.replace(@json($suite));
</script>
</body>
</html>
