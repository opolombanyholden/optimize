@extends('layouts.app')
@section('title', 'Modifier : '.$sondage->titre)
@section('content')
<form method="POST" action="{{ route('intranet.sondages.update', $sondage) }}">@csrf @method('PUT')
    @include('intranet.sondages._form')
</form>
@endsection
