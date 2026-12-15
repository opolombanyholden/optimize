{{-- Fichiers de l'éditeur, chargés une seule fois par page --}}
@once
@push('styles')
<link href="{{ asset('js/vendor/jodit/jodit.min.css') }}?v=4.22.1" rel="stylesheet">
@endpush
@push('scripts')
<script src="{{ asset('js/vendor/jodit/jodit.min.js') }}?v=4.22.1"></script>
<script src="{{ asset('js/editeur.js') }}?v={{ @filemtime(public_path('js/editeur.js')) }}"></script>
@endpush
@endonce
