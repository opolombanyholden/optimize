{{-- Commission en charge : @include('projet._partials.commission', ['commission' => $c]) --}}
<a href="{{ route('projet.commissions.index', $commission->projet_id) }}#commission-{{ $commission->id }}" style="text-decoration:none;font-weight:600;">{{ $commission->nom }}</a>
<div class="form-hint">
    @if($commission->responsable)Responsable : {{ trim($commission->responsable->prenoms.' '.$commission->responsable->name) }}<br>@endif
    @if($commission->adjoint)Adjoint : {{ trim($commission->adjoint->prenoms.' '.$commission->adjoint->name) }}<br>@endif
    {{ $commission->membres->count() }} membre(s)
</div>
