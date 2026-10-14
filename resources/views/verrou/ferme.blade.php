@php
    $brand = config('branding.name');
    $couleur = config('branding.color');
    $hotePrincipal = parse_url($principale, PHP_URL_HOST) ?: $principale;
@endphp
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>Accès fermé — {{ $brand }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --c: {{ $couleur }};
            --c-fonce: color-mix(in srgb, var(--c) 35%, #0b1220);
            --c-teinte: color-mix(in srgb, var(--c) 9%, #fff);
            --encre: #0f172a; --gris: #64748b; --trait: #e2e8f0;
        }
        * { box-sizing: border-box; }
        body {
            margin: 0; min-height: 100vh; display: grid; place-items: center; padding: 24px 16px;
            font-family: 'Inter', system-ui, sans-serif; color: var(--encre);
            background: radial-gradient(1200px 600px at 50% -10%, var(--c-teinte), #f8fafc 60%);
        }
        .carte {
            width: 100%; max-width: 420px; background: #fff; border: 1px solid var(--trait); border-radius: 18px;
            padding: 36px 32px 28px; box-shadow: 0 24px 60px -30px rgba(15, 23, 42, .35); text-align: center;
        }
        .cadenas {
            width: 64px; height: 64px; margin: 0 auto 18px; border-radius: 18px; display: grid; place-items: center;
            background: var(--c-teinte); color: var(--c);
        }
        h1 { font-size: 1.35rem; margin: 0 0 8px; letter-spacing: -.01em; }
        p { color: var(--gris); font-size: .93rem; line-height: 1.55; margin: 0 0 22px; }
        .principal {
            display: flex; align-items: center; justify-content: center; gap: 8px; width: 100%;
            padding: 13px 16px; border-radius: 12px; background: var(--c); color: #fff; font-weight: 600;
            text-decoration: none; font-size: .95rem; transition: background .15s;
        }
        .principal:hover { background: var(--c-fonce); }
        .sep { display: flex; align-items: center; gap: 12px; margin: 26px 0 16px; color: #94a3b8; font-size: .75rem; text-transform: uppercase; letter-spacing: .08em; }
        .sep::before, .sep::after { content: ''; flex: 1; height: 1px; background: var(--trait); }
        form { text-align: left; }
        label { display: block; font-size: .8rem; font-weight: 600; margin-bottom: 6px; }
        .ligne { display: flex; gap: 8px; }
        input[type=password] {
            flex: 1; min-width: 0; padding: 11px 12px; border: 1px solid var(--trait); border-radius: 10px; font: inherit; font-size: .93rem;
        }
        input[type=password]:focus { outline: none; border-color: var(--c); box-shadow: 0 0 0 3px color-mix(in srgb, var(--c) 20%, transparent); }
        button {
            padding: 11px 16px; border: 1px solid var(--encre); background: var(--encre); color: #fff; border-radius: 10px;
            font: inherit; font-weight: 600; font-size: .9rem; cursor: pointer;
        }
        button.discret { background: #fff; color: var(--encre); border-color: var(--trait); width: 100%; margin-top: 10px; }
        .principal:focus-visible, button:focus-visible { outline: 3px solid color-mix(in srgb, var(--c) 45%, transparent); outline-offset: 2px; }
        .erreur { color: #b91c1c; font-size: .82rem; margin-top: 8px; }
        .pied { margin-top: 22px; font-size: .75rem; color: #94a3b8; }
    </style>
</head>
<body>
<main class="carte">
    <div class="cadenas" aria-hidden="true">
        <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="4" y="11" width="16" height="10" rx="2"/><path d="M8 11V7a4 4 0 0 1 8 0v4"/></svg>
    </div>

    @if($motif === 'role')
        <h1>Cette adresse est réservée à l'administration</h1>
        <p>{{ $brand }} est désormais accessible à l'adresse <strong>{{ $hotePrincipal }}</strong>.</p>
        <a class="principal" href="{{ $principale }}">Aller sur {{ $hotePrincipal }} →</a>
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="discret">Se déconnecter de cette adresse</button>
        </form>
    @else
        <h1>Accès fermé</h1>
        <p>{{ $brand }} a changé d'adresse. Utilisez désormais <strong>{{ $hotePrincipal }}</strong>.</p>
        <a class="principal" href="{{ $principale }}">Aller sur {{ $hotePrincipal }} →</a>

        <div class="sep">Accès autorisé</div>
        <form method="POST" action="{{ route('verrou.deverrouiller') }}">
            @csrf
            <label for="code">Code d'accès</label>
            <div class="ligne">
                <input type="password" id="code" name="code" required autocomplete="off" maxlength="200">
                <button type="submit">Entrer</button>
            </div>
            @error('code')<div class="erreur">{{ $message }}</div>@enderror
        </form>
    @endif

    <div class="pied">{{ $brand }}</div>
</main>
</body>
</html>
