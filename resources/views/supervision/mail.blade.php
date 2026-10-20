@extends('layouts.app')

@section('title', $mail['sujet'].' — supervision')

@php
    $fmt = fn(array $l) => collect($l)->map(fn($a) => $a['nom'] ? $a['nom'].' <'.$a['email'].'>' : $a['email'])->implode(', ');
    $exp = $mail['de'][0] ?? ['nom' => '', 'email' => ''];
    $corps = route('supervision.mail.corps', [$cible->id, $compte->id, $mail['uid'], 'dossier' => $dossier]);
@endphp

@section('content')
@include('supervision._entete', ['titre' => 'Mails'])

<a href="{{ route('supervision.mails', [$cible->id, 'compte' => $compte->id, 'dossier' => $dossier]) }}" class="btn btn-sm btn-outline-secondary mb-2"><i class="fas fa-arrow-left me-1"></i>Retour à la boîte</a>

<div class="sv-carte">
    <div class="sv-lecture-tete">
        <h2>{{ $mail['sujet'] }}</h2>
        <div><strong>De :</strong> {{ $fmt($mail['de']) }}</div>
        <div><strong>À :</strong> {{ $fmt($mail['a']) }}</div>
        @if($mail['cc'])<div><strong>Cc :</strong> {{ $fmt($mail['cc']) }}</div>@endif
        <div class="text-muted">{{ $mail['date']?->translatedFormat('j F Y, H:i') }} · {{ $compte->email }}</div>
    </div>
    @if($nbImages)
        <div class="sv-images">
            <i class="fas fa-image me-1"></i>{{ $nbImages }} image(s) non affichée(s).
            <button type="button" class="btn btn-link btn-sm p-0 align-baseline" onclick="document.getElementById('svCorps').src = @js($corps.'&images=1'); this.parentNode.remove();">Afficher les images</button>
        </div>
    @endif
    <iframe id="svCorps" class="sv-corps" src="{{ $corps }}" sandbox="allow-same-origin allow-popups" title="Contenu du mail"
            onload="try { this.style.height = (this.contentDocument.documentElement.scrollHeight + 16) + 'px'; } catch (e) {}"></iframe>
    @if($mail['pieces'])
        <div class="sv-pj"><i class="fas fa-paperclip me-1"></i>Pièces jointes (non téléchargeables en supervision) :
            @foreach($mail['pieces'] as $p)<span class="badge text-bg-light border">{{ $p['nom'] }}</span>@endforeach
        </div>
    @endif
</div>
@endsection

@push('styles')
<style>
.sv-lecture-tete { padding:1rem 1.25rem; border-bottom:1px solid #F1F5F9; font-size:.84rem; color:#334155; word-break:break-word; }
.sv-lecture-tete h2 { font-size:1.15rem; font-weight:700; color:#0F172A; margin:0 0 .5rem; }
.sv-images { padding:.5rem 1.25rem; background:#F8FAFC; border-bottom:1px solid #F1F5F9; font-size:.8rem; color:#64748B; }
.sv-corps { width:100%; border:0; min-height:240px; display:block; padding:0 1rem; }
.sv-pj { padding:.75rem 1.25rem 1rem; font-size:.82rem; color:#475569; display:flex; flex-wrap:wrap; gap:.35rem; align-items:center; }
</style>
@endpush
