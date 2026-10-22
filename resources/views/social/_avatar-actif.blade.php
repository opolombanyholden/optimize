{{-- Avatar d'un participant du classement : photo validée, sinon initiales --}}
@php $ph = $u?->photoUrl(); $ini = mb_strtoupper(mb_substr($u?->prenoms ?: ($u?->name ?? '?'), 0, 1).mb_substr($u?->name ?? '', 0, 1)); @endphp
<span class="cl-av" style="width:{{ $t }}px;height:{{ $t }}px;font-size:{{ round($t / 2.6) }}px;">@if($ph)<img src="{{ $ph }}" alt="">@else{{ $ini }}@endif</span>
