@extends('layouts.app')

@section('title', $newsletter->titre.' — Newsletter')

@section('breadcrumb')
<ol class="breadcrumb mb-0">
    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Intranet</a></li>
    <li class="breadcrumb-item"><a href="{{ route('intranet.newsletters.index') }}">Newsletters</a></li>
    <li class="breadcrumb-item active">{{ \Illuminate\Support\Str::limit($newsletter->titre, 40) }}</li>
</ol>
@endsection

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div>
        <h1 class="h5 mb-1">{{ $newsletter->titre }}</h1>
        <div class="text-muted" style="font-size:.8rem;">
            @if($newsletter->numero)N° {{ $newsletter->numero }} · @endif
            @if($newsletter->statut === 'envoyee')
                Envoyée le {{ $newsletter->envoyee_le->translatedFormat('j F Y') }} à {{ $newsletter->nb_destinataires }} destinataire(s)
            @elseif($newsletter->statut === 'publiee')
                Publiée le {{ $newsletter->publiee_le->translatedFormat('j F Y') }}
            @else
                <span class="badge text-bg-secondary">Brouillon</span> — visible seulement des rédacteurs
            @endif
        </div>
    </div>
    <div class="d-flex gap-2">
        <a href="{{ route('intranet.newsletters.index') }}" class="btn btn-outline-secondary"><i class="fas fa-arrow-left me-1"></i>Toutes les newsletters</a>
        @if($peutModifier && $newsletter->statut !== 'envoyee')
            <a href="{{ route('intranet.newsletters.edit', $newsletter) }}" class="btn btn-primary"><i class="fas fa-pen me-1"></i>Modifier</a>
        @endif
        @can('create:newsletter')
            <form method="POST" action="{{ route('intranet.newsletters.dupliquer', $newsletter) }}">@csrf<button class="btn btn-outline-primary"><i class="fas fa-copy me-1"></i>Dupliquer</button></form>
        @endcan
    </div>
</div>
{{-- Rendu isolé : aucun script, liens ouverts dans un nouvel onglet --}}
<iframe title="{{ $newsletter->titre }}" sandbox="allow-popups allow-popups-to-escape-sandbox" style="width:100%;height:calc(100vh - 190px);min-height:520px;border:0;border-radius:12px;background:#EEF2F6;"
        srcdoc="{{ str_replace('<head>', '<head><base target="_blank">', $html) }}"></iframe>
    @include('_partials.commentaires', ['modele' => $newsletter])
@endsection
