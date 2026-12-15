@extends('layouts.app')
@section('title', $sondage->titre)
@section('breadcrumb')
<ol class="breadcrumb mb-0"><li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Intranet</a></li><li class="breadcrumb-item"><a href="{{ route('intranet.sondages.index') }}">Sondages et quiz</a></li><li class="breadcrumb-item active">{{ \Illuminate\Support\Str::limit($sondage->titre, 40) }}</li></ol>
@endsection

@php
    use App\Models\Intranet\Sondage;
    [$lib, $ic, $coul] = Sondage::TYPES[$sondage->type];
    [$etat, $coulEtat] = $sondage->etat;
    $peutRepondre = !$reponse && $sondage->estOuvert();
    $choisis = $reponse ? $reponse->details->pluck('option_id')->filter()->flip() : collect();
    $quiz = $sondage->type === 'quiz';
@endphp

@section('content')
<div class="row g-3 justify-content-center">
<div class="col-12 col-xl-8">
    <div class="card data-card mb-3"><div class="card-body">
        <div class="d-flex flex-wrap align-items-center gap-2 mb-2">
            <span class="small fw-semibold" style="color:{{ $coul }};"><i class="fas {{ $ic }} me-1"></i>{{ $lib }}</span>
            <span class="small fw-semibold" style="color:{{ $coulEtat }};">● {{ $etat }}</span>
            @if($sondage->anonyme)<span class="badge bg-light text-muted"><i class="fas fa-user-secret me-1"></i>Anonyme</span>@endif
            @if($sondage->gere(auth()->user()))
                <div class="ms-auto d-flex gap-1">
                    <a href="{{ route('intranet.sondages.edit', $sondage) }}" class="btn btn-sm btn-outline-secondary"><i class="fas fa-pen"></i></a>
                    <a href="{{ route('intranet.sondages.export', $sondage) }}" class="btn btn-sm btn-outline-secondary" title="Exporter les réponses"><i class="fas fa-file-csv"></i></a>
                    <form method="POST" action="{{ route('intranet.sondages.destroy', $sondage) }}" onsubmit="return confirm('Supprimer ?')">@csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger"><i class="fas fa-trash"></i></button></form>
                </div>
            @endif
        </div>
        <h1 class="h4 fw-bold mb-1">{{ $sondage->titre }}</h1>
        @if($sondage->description)<div class="text-muted mb-2 texte-riche">{!! \App\Support\TexteRiche::html($sondage->description) !!}</div>@endif
        <div class="small text-muted">Par {{ trim(($sondage->auteur->prenoms ?? '').' '.($sondage->auteur->name ?? '')) }}@if($sondage->ouvert_au) · {{ $sondage->estClos() ? 'clos le' : 'jusqu\'au' }} {{ $sondage->ouvert_au->translatedFormat('j F à H\hi') }}@endif</div>
    </div></div>

    @if($reponse && $quiz)
        <div class="alert d-flex align-items-center gap-3" style="background:linear-gradient(135deg,#F5F3FF,#FDF2F8);border:1px solid #EDE9FE;">
            <i class="fas fa-medal fa-2x" style="color:#7C3AED;"></i>
            <div><div class="fw-bold fs-5">{{ $reponse->score }} / {{ $reponse->total }} bonne{{ $reponse->score > 1 ? 's' : '' }} réponse{{ $reponse->score > 1 ? 's' : '' }}</div><div class="small text-muted">Merci ! Votre participation compte pour le challenge « Les plus actifs ».</div></div>
        </div>
    @elseif($reponse)
        <div class="alert alert-success small"><i class="fas fa-check me-1"></i>Vous avez répondu le {{ $reponse->created_at->translatedFormat('j F à H\hi') }}. Merci !</div>
    @elseif(!$sondage->estOuvert())
        <div class="alert alert-secondary small">{{ $sondage->estClos() ? 'Ce '.mb_strtolower($lib).' est clos.' : 'Ouverture le '.$sondage->ouvert_du?->translatedFormat('j F à H\hi').'.' }}</div>
    @endif

    <form method="POST" action="{{ route('intranet.sondages.repondre', $sondage) }}">@csrf
    @foreach($sondage->questions as $i => $q)
        @php $res = $resultats ? $resultats['options'] : collect(); $totalQ = $q->options->sum(fn($o) => $res[$o->id] ?? 0); @endphp
        <div class="card data-card mb-3"><div class="card-body">
            <div class="fw-semibold mb-2">{{ $i + 1 }}. {{ $q->libelle }} @if($q->obligatoire && $peutRepondre)<span class="text-danger">*</span>@endif
                @if($q->type === 'multiple')<span class="small text-muted fw-normal">(plusieurs réponses possibles)</span>@endif</div>
            @if($q->type === 'texte')
                @if($peutRepondre)
                    <textarea name="q[{{ $q->id }}]" class="form-control" rows="3" maxlength="5000">{{ old("q.{$q->id}") }}</textarea>
                @elseif($reponse)
                    <div class="p-2 rounded small" style="background:#F8FAFC;">{{ $reponse->details->firstWhere('question_id', $q->id)?->texte ?? '—' }}</div>
                @endif
                @if($resultats && ($resultats['textes'][$q->id] ?? null) && $sondage->gere(auth()->user()))
                    <details class="mt-2"><summary class="small fw-semibold">Réponses libres ({{ count($resultats['textes'][$q->id]) }})</summary>
                        <ul class="small mt-2 mb-0">@foreach($resultats['textes'][$q->id] as $t)<li>{{ $t->texte }}</li>@endforeach</ul></details>
                @endif
            @else
                <div class="d-grid gap-2">
                @foreach($q->options as $o)
                    @php $n = $res[$o->id] ?? 0; $pct = $totalQ ? round($n / $totalQ * 100) : 0; $mien = isset($choisis[$o->id]); @endphp
                    @if($peutRepondre)
                        <label class="d-flex align-items-center gap-2 p-2 border rounded-3" style="cursor:pointer;">
                            <input class="form-check-input mt-0" type="{{ $q->type === 'multiple' ? 'checkbox' : 'radio' }}" name="q[{{ $q->id }}]{{ $q->type === 'multiple' ? '[]' : '' }}" value="{{ $o->id }}" @checked(in_array($o->id, (array) old("q.{$q->id}", [])))>
                            <span>{{ $o->libelle }}</span>
                        </label>
                    @else
                        <div class="position-relative p-2 border rounded-3 overflow-hidden" style="{{ $mien ? 'border-color:#7C3AED !important;' : '' }}">
                            @if($resultats)<div class="position-absolute top-0 start-0 h-100" style="width:{{ $pct }}%;background:{{ $quiz && $o->correcte ? '#DCFCE7' : '#EEF2FF' }};"></div>@endif
                            <div class="position-relative d-flex align-items-center gap-2">
                                @if($quiz && $reponse)<i class="fas {{ $o->correcte ? 'fa-circle-check text-success' : ($mien ? 'fa-circle-xmark text-danger' : 'fa-circle text-light') }}"></i>@elseif($mien)<i class="fas fa-circle-dot" style="color:#7C3AED;"></i>@endif
                                <span class="flex-grow-1">{{ $o->libelle }}</span>
                                @if($resultats)<span class="small fw-semibold">{{ $pct }} %</span>@endif
                            </div>
                        </div>
                    @endif
                @endforeach
                </div>
            @endif
            @error("q.{$q->id}")<div class="text-danger small mt-1">{{ $message }}</div>@enderror
        </div></div>
    @endforeach
    @if($peutRepondre)
        <div class="d-flex justify-content-end mb-3"><button class="btn btn-primary"><i class="fas fa-paper-plane me-1"></i>Envoyer mes réponses</button></div>
    @endif
    </form>

    @if($resultats)
        <div class="small text-muted mb-4"><i class="fas fa-users me-1"></i>{{ $resultats['participants'] }} participation{{ $resultats['participants'] > 1 ? 's' : '' }}@if($resultats['moyenne'] !== null) · score moyen {{ $resultats['moyenne'] }} %@endif</div>
    @elseif($reponse)
        <div class="small text-muted mb-4">Les résultats seront {{ $sondage->resultats === 'apres_cloture' ? 'visibles après la clôture' : 'communiqués par l\'organisateur' }}.</div>
    @endif
    @include('_partials.commentaires', ['modele' => $sondage])
</div>
</div>
@endsection
