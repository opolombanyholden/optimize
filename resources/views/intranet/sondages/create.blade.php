@extends('layouts.app')
@section('title', $sondage->type === 'quiz' ? 'Nouveau quiz' : 'Nouveau sondage')
@section('content')
<form method="POST" action="{{ route('intranet.sondages.store') }}">@csrf
    @include('intranet.sondages._form')
</form>
@endsection
