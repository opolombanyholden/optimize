{{-- Preuves d'un élément de parcours (expérience, qualification, compétence) : réservées aux RH (update:employee) --}}
@can('update:employee')
    @if($x->preuve_contact)
        <div style="font-size:.78rem;"><i class="fas fa-user-check me-1 text-muted"></i>{{ $x->preuve_nom }}@if($x->preuve_fonction), {{ $x->preuve_fonction }}@endif · {{ $x->preuve_contact }}</div>
    @endif
    @foreach($x->piecesJointes as $pj)
        <div style="font-size:.78rem;"><a href="{{ $pj->url }}" target="_blank" rel="noopener"><i class="fas fa-paperclip me-1"></i>{{ \Illuminate\Support\Str::limit($pj->nom_original, 40) }}</a> <span class="text-muted">{{ $pj->taille_humaine }}</span></div>
    @endforeach
    @if(!$x->aDesPreuves())<span class="text-muted">—</span>@endif
@else
    @if($x->aDesPreuves())<span class="badge text-bg-success-subtle text-success-emphasis"><i class="fas fa-shield-halved me-1"></i>Justifié</span>@else<span class="text-muted">—</span>@endif
@endcan
