@extends('layouts.app')
@section('title', 'Notifications')

@section('content')
<div class="page-header d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div>
        <h1 class="h4 mb-1"><i class="fas fa-bell me-2 text-muted"></i>Notifications</h1>
        <p class="text-muted mb-0" style="font-size:.85rem;">Ce qui vous a été assigné ou destiné : tâches, événements, courriers, contenus partagés, validations.</p>
    </div>
    <div class="d-flex gap-2">
        <div class="btn-group">
            <a href="{{ route('notifications.index') }}" class="btn btn-sm {{ $filtre === 'toutes' ? 'btn-primary' : 'btn-outline-secondary' }}">Toutes</a>
            <a href="{{ route('notifications.index', ['filtre' => 'non-lues']) }}" class="btn btn-sm {{ $filtre === 'non-lues' ? 'btn-primary' : 'btn-outline-secondary' }}">Non lues</a>
        </div>
        <form action="{{ route('notifications.tout-lu') }}" method="POST">@csrf
            <button class="btn btn-sm btn-outline-secondary"><i class="fas fa-check-double me-1"></i>Tout marquer comme lu</button>
        </form>
        <a href="{{ route('mon-profil.index') }}#application" class="btn btn-sm btn-outline-secondary" title="Choisir les notifications reçues par mail et sur le téléphone"><i class="fas fa-sliders me-1"></i>Préférences</a>
    </div>
</div>

<div class="card data-card">
    @forelse($notifications as $n)
        @php $nd = \App\Http\Controllers\NotificationController::donnees($n); @endphp
        <a href="{{ route('notifications.ouvrir', $n->id) }}" class="nt-ligne {{ $n->read_at ? '' : 'non-lue' }}">
            <span class="nt-icone"><i class="fas {{ $nd['icone'] }}"></i></span>
            <span class="nt-corps">
                <strong>{{ $nd['titre'] }}</strong>
                @if($nd['corps'])<span class="nt-texte">{{ $nd['corps'] }}</span>@endif
                <span class="nt-meta">{{ $n->created_at->translatedFormat('j M Y à H\hi') }} · {{ $n->created_at->diffForHumans() }}@if($nd['auteur']) · par {{ $nd['auteur'] }}@endif</span>
            </span>
            @unless($n->read_at)<span class="nt-point" title="Non lue"></span>@endunless
        </a>
    @empty
        <div class="text-center text-muted py-5"><i class="fas fa-bell-slash fa-2x mb-2 d-block"></i>{{ $filtre === 'non-lues' ? 'Aucune notification non lue.' : 'Aucune notification pour le moment.' }}</div>
    @endforelse
</div>
<div class="mt-3">{{ $notifications->links() }}</div>
@endsection

@push('styles')
<style>
.nt-ligne { display:flex; gap:.8rem; align-items:flex-start; padding:.85rem 1.1rem; border-bottom:1px solid #F1F5F9; color:#334155; text-decoration:none; }
.nt-ligne:hover { background:#F8FAFC; }
.nt-ligne.non-lue { background:#F0FDFA; }
.nt-icone { width:36px; height:36px; border-radius:50%; background:#CCFBF1; color:#0F766E; display:flex; align-items:center; justify-content:center; flex-shrink:0; }
.nt-corps { flex:1; min-width:0; display:flex; flex-direction:column; gap:.15rem; }
.nt-corps strong { color:#0F172A; font-size:.9rem; }
.nt-texte { font-size:.83rem; color:#475569; }
.nt-meta { font-size:.74rem; color:#94A3B8; }
.nt-point { width:9px; height:9px; border-radius:50%; background:#0D9488; margin-top:.4rem; flex-shrink:0; }
</style>
@endpush
