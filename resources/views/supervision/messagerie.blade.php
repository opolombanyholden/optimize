@extends('layouts.app')

@section('title', 'Messagerie de '.\App\Http\Controllers\FiltreCollaborateurController::nom($cible))

@section('content')
@include('supervision._entete', ['titre' => 'Messagerie'])

<div class="sv-carte sv-msg">
    <aside class="sv-convs">
        @forelse($conversations as $c)
            @php $autre = $c->interlocuteur; @endphp
            <a href="{{ route('supervision.messagerie', [$cible->id, 'conversation' => $c->id]) }}" class="sv-conv {{ $active?->id === $c->id ? 'actif' : '' }}">
                <strong>{{ $autre ? trim(($autre->prenoms ?? '').' '.$autre->name) : 'Utilisateur supprimé' }}</strong>
                <span class="sv-apercu">{{ \Illuminate\Support\Str::limit(\App\Services\Social\Mentions::texte((string) $c->dernierMessage?->contenu), 60) }}</span>
                <span class="sv-date">{{ $c->last_message_at?->format('d/m/Y H:i') }}</span>
            </a>
        @empty
            <div class="sv-vide">Aucune conversation.</div>
        @endforelse
    </aside>
    <section class="sv-fil">
        @if($active)
            <div class="sv-fil-tete">Avec <strong>{{ $active->interlocuteur ? trim(($active->interlocuteur->prenoms ?? '').' '.$active->interlocuteur->name) : '—' }}</strong> · {{ $messages->count() }} message(s) récents</div>
            <div class="sv-bulles">
                @php $jour = null; @endphp
                @foreach($messages as $m)
                    @if($jour !== $m->created_at->toDateString())
                        @php $jour = $m->created_at->toDateString(); @endphp
                        <div class="sv-jour">{{ $m->created_at->translatedFormat('l j F Y') }}</div>
                    @endif
                    <div class="sv-bulle {{ $m->sender_id === $cible->id ? 'de-lui' : '' }}">
                        <div>{!! \App\Services\Social\Mentions::html($m->contenu) !!}</div>
                        <span>{{ $m->created_at->format('H:i') }}{{ $m->sender_id === $cible->id && $m->lu_at ? ' · lu' : '' }}</span>
                    </div>
                @endforeach
            </div>
        @else
            <div class="sv-vide"><i class="fas fa-comments fa-2x mb-2 d-block"></i>Choisissez une conversation.</div>
        @endif
    </section>
</div>
@endsection

@push('styles')
<style>
.sv-msg { display:grid; grid-template-columns:300px minmax(0, 1fr); min-height:60vh; }
.sv-convs { border-right:1px solid #F1F5F9; max-height:75vh; overflow-y:auto; }
.sv-conv { display:grid; grid-template-columns:1fr auto; gap:.1rem .5rem; padding:.7rem .9rem; border-bottom:1px solid #F1F5F9; color:#0F172A; text-decoration:none; }
.sv-conv:hover { background:#F8FAFC; }
.sv-conv.actif { background:#F0FDFA; box-shadow:inset 3px 0 0 #0D9488; }
.sv-conv strong { font-size:.88rem; }
.sv-apercu { grid-column:1 / -1; font-size:.78rem; color:#64748B; overflow:hidden; text-overflow:ellipsis; white-space:nowrap; }
.sv-date { font-size:.7rem; color:#94A3B8; grid-row:1; grid-column:2; }
.sv-fil-tete { padding:.7rem 1rem; border-bottom:1px solid #F1F5F9; font-size:.86rem; color:#475569; }
.sv-bulles { padding:1rem; display:flex; flex-direction:column; gap:.4rem; max-height:70vh; overflow-y:auto; background:#F8FAFC; }
.sv-jour { align-self:center; font-size:.72rem; color:#94A3B8; margin:.5rem 0 .2rem; }
.sv-bulle { align-self:flex-start; max-width:75%; background:#fff; border:1px solid #E2E8F0; border-radius:12px; padding:.45rem .7rem; font-size:.88rem; word-break:break-word; }
.sv-bulle.de-lui { align-self:flex-end; background:#CCFBF1; border-color:#99F6E4; }
.sv-bulle span { display:block; text-align:right; font-size:.68rem; color:#94A3B8; margin-top:.15rem; }
@media (max-width: 767.98px) { .sv-msg { grid-template-columns:1fr; } .sv-convs { max-height:35vh; border-right:0; border-bottom:1px solid #F1F5F9; } }
</style>
@endpush
