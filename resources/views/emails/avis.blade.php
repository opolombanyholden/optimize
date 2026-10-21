@php
    $marque = config('branding.name');
    $couleur = config('branding.color');
    $url = $donnees['url'] ?? null;
    $lien = $url ? (str_starts_with($url, 'http') ? $url : url($url)) : url('/notifications');
@endphp
<!doctype html>
<html lang="fr">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width"><title>{{ $donnees['titre'] }}</title></head>
<body style="margin:0;padding:24px 12px;background:#F1F5F9;font-family:Arial,Helvetica,sans-serif;color:#1E293B;">
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:560px;margin:0 auto;background:#ffffff;border-radius:10px;border:1px solid #E2E8F0;">
        <tr><td style="padding:14px 22px;border-bottom:3px solid {{ $couleur }};font-weight:bold;font-size:15px;color:{{ $couleur }};">{{ $marque }}</td></tr>
        <tr><td style="padding:22px;">
            <p style="margin:0 0 6px;font-size:13px;color:#64748B;">Bonjour {{ $destinataire->prenoms ?: $destinataire->name }},</p>
            <h1 style="margin:0 0 10px;font-size:18px;line-height:1.35;color:#0F172A;">{{ $donnees['titre'] }}</h1>
            @if(!empty($donnees['corps']))<p style="margin:0 0 14px;font-size:14px;line-height:1.5;color:#334155;">{{ $donnees['corps'] }}</p>@endif
            @if(!empty($donnees['auteur']))<p style="margin:0 0 18px;font-size:12px;color:#94A3B8;">Par {{ $donnees['auteur'] }}</p>@endif
            <a href="{{ $lien }}" style="display:inline-block;background:{{ $couleur }};color:#ffffff;text-decoration:none;font-weight:bold;font-size:14px;padding:10px 18px;border-radius:7px;">Ouvrir dans {{ $marque }}</a>
        </td></tr>
        <tr><td style="padding:12px 22px;border-top:1px solid #F1F5F9;font-size:11px;color:#94A3B8;">
            Vous recevez ce message car ce contenu vous concerne dans {{ $marque }}. Choisissez les notifications reçues par mail dans Mon compte › Application.
        </td></tr>
    </table>
</body>
</html>
