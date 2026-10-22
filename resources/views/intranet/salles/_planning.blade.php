{{-- Planning d'une journée, salle par salle (page Salles de réunion, et modale du formulaire d'événement).
     Variables : $jour, $debut, $fin (créneau recherché), $dispos (DisponibiliteSalles::pour), $occupations (par salle), $choisir (bouton « Choisir ») --}}
@php
    $SC = \App\Http\Controllers\Intranet\SalleController::class;
    $amplitude = ($SC::HEURE_FIN - $SC::HEURE_DEBUT) * 60;
    $pos = fn($d) => max(0, min(100, (($d->hour - $SC::HEURE_DEBUT) * 60 + $d->minute) / $amplitude * 100));
    $etats = ['libre' => ['Libre', '#059669'], 'provisoire' => ['Déjà demandée', '#D97706'], 'occupee' => ['Occupée', '#DC2626']];
    $choisir = $choisir ?? false;
@endphp
<div class="d-flex flex-wrap align-items-center gap-2 mb-2 small text-muted">
    <span><span class="sl-plan-cible-leg"></span>Créneau demandé : {{ $debut->format('H\hi') }} – {{ $fin->format('H\hi') }}</span>
    <span class="ms-auto"><span class="sl-leg valide"></span>Réservée <span class="sl-leg attente ms-2"></span>En attente de validation</span>
</div>
<div class="sl-plan">
    <div class="sl-plan-ligne sl-plan-heures"><div class="sl-plan-nom"></div><div class="sl-plan-piste">
        @for($h = $SC::HEURE_DEBUT; $h <= $SC::HEURE_FIN; $h += 2)<span style="left:{{ ($h - $SC::HEURE_DEBUT) * 60 / $amplitude * 100 }}%">{{ $h }}h</span>@endfor
    </div>@if($choisir)<div class="sl-plan-action"></div>@endif</div>
    @forelse($dispos as $x)
        @php [$lib, $coul] = $etats[$x['etat']]; @endphp
        <div class="sl-plan-ligne">
            <div class="sl-plan-nom" title="{{ $x['salle']->nom }}">{{ $x['salle']->nom }}
                <small>{{ $x['salle']->capacite ? $x['salle']->capacite.' pers.' : '' }} <span style="color:{{ $coul }};">● {{ $lib }}</span></small></div>
            <div class="sl-plan-piste">
                <div class="sl-plan-cible" style="left:{{ $pos($debut) }}%;width:{{ max(0.5, $pos($fin) - $pos($debut)) }}%"></div>
                @foreach($occupations->get($x['salle']->id, collect()) as $o)
                    @php $d0 = $o->debut->max($jour->copy()->setTime($SC::HEURE_DEBUT, 0)); $d1 = $o->fin->min($jour->copy()->setTime($SC::HEURE_FIN, 0)); @endphp
                    <div class="sl-plan-bloc {{ $o->statut === 'validee' ? 'valide' : 'attente' }}" style="left:{{ $pos($d0) }}%;width:{{ max(1, $pos($d1) - $pos($d0)) }}%" title="{{ $o->debut->format('H\hi') }}–{{ $o->fin->format('H\hi') }} · {{ $o->objet }} · {{ trim(($o->demandeur->prenoms ?? '').' '.($o->demandeur->name ?? '')) }}">{{ $o->objet }}</div>
                @endforeach
            </div>
            @if($choisir)
                <div class="sl-plan-action">@if($x['etat'] === 'libre')<button type="button" class="btn btn-sm btn-success py-0" data-choisir-salle="{{ $x['salle']->id }}">Choisir</button>@endif</div>
            @endif
        </div>
    @empty
        <p class="text-muted mb-0">Aucune salle n'est gérée par les Moyens généraux pour l'instant.</p>
    @endforelse
</div>
@once
<style>
.sl-plan-ligne { display:flex; align-items:center; gap:.6rem; padding:.3rem 0; border-bottom:1px dashed #F1F5F9; }
.sl-plan-nom { width:170px; flex-shrink:0; font-size:.8rem; font-weight:600; color:#334155; overflow:hidden; text-overflow:ellipsis; white-space:nowrap; }
.sl-plan-nom small { display:block; font-weight:500; color:#94A3B8; font-size:.7rem; }
.sl-plan-piste { position:relative; flex:1; height:30px; background:#F8FAFC; border-radius:6px; }
.sl-plan-heures .sl-plan-piste { background:none; height:16px; }
.sl-plan-heures span { position:absolute; transform:translateX(-50%); font-size:.68rem; color:#94A3B8; }
.sl-plan-cible { position:absolute; top:0; bottom:0; background:#4F46E512; border:1px dashed #4F46E5; border-radius:6px; }
.sl-plan-cible-leg { display:inline-block; width:14px; height:10px; border:1px dashed #4F46E5; background:#4F46E512; border-radius:3px; vertical-align:middle; margin-right:.3rem; }
.sl-plan-bloc { position:absolute; top:3px; bottom:3px; border-radius:5px; font-size:.68rem; color:#fff; padding:0 .35rem; overflow:hidden; white-space:nowrap; text-overflow:ellipsis; line-height:24px; }
.sl-plan-bloc.valide, .sl-leg.valide { background:#0D9488; }
.sl-plan-bloc.attente, .sl-leg.attente { background:repeating-linear-gradient(45deg, #D97706, #D97706 6px, #F59E0B 6px, #F59E0B 12px); }
.sl-leg { display:inline-block; width:12px; height:10px; border-radius:3px; vertical-align:middle; margin-right:.25rem; }
.sl-plan-action { width:72px; flex-shrink:0; text-align:right; }
@media (max-width: 575.98px) { .sl-plan-nom { width:95px; } }
</style>
@endonce
