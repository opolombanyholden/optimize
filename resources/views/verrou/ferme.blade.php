{{-- Anciennes adresses verrouillées : « Accès refusé. » uniquement.
     Le formulaire du code n'apparaît que sur /acces-verrouille (motif « formulaire »). --}}
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>Accès refusé</title>
    <style>
        body { margin: 0; min-height: 100vh; display: grid; place-items: center; padding: 24px 16px; box-sizing: border-box;
               font-family: system-ui, -apple-system, 'Segoe UI', sans-serif; color: #0f172a; background: #fff; }
        p { margin: 0; font-size: 1.1rem; }
        form { display: flex; gap: 8px; margin-top: 16px; }
        input { padding: 9px 11px; border: 1px solid #cbd5e1; border-radius: 8px; font: inherit; }
        button { padding: 9px 14px; border: 0; border-radius: 8px; background: #0f172a; color: #fff; font: inherit; cursor: pointer; }
        .erreur { color: #b91c1c; font-size: .85rem; margin-top: 8px; }
    </style>
</head>
<body>
<main>
    <p>Accès refusé.</p>
    @if(($motif ?? null) === 'formulaire')
        <form method="POST" action="{{ route('verrou.deverrouiller') }}">
            @csrf
            <input type="password" name="code" aria-label="Code d'accès" required autocomplete="off" maxlength="200" autofocus>
            <button type="submit">Entrer</button>
        </form>
        @error('code')<div class="erreur">{{ $message }}</div>@enderror
    @endif
</main>
</body>
</html>
