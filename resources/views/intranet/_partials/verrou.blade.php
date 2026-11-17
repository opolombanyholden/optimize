{{-- Enregistrement verrouillé pour son auteur (validé ou pris en main par un autre) : @include('intranet._partials.verrou', ['modele' => $x]) --}}
@if($raisonVerrou = \App\Support\Verrou::raison(auth()->user(), $modele))
<span class="badge rounded-pill text-bg-light border align-self-center" style="font-weight:500;padding:.5em .9em;" title="{{ ucfirst($raisonVerrou) }} : vous ne pouvez plus le modifier ni le supprimer.">
    <i class="fas fa-lock me-1 text-warning"></i> {{ ucfirst($raisonVerrou) }}
</span>
@endif
