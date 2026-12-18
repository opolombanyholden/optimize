@extends('rh.pointages.lieu._page')
@section('titre', 'Pointage · '.$point->nom)
@section('contenu')
    @php $h = \App\Models\Pointage::maintenant(); @endphp
    <h1>{{ $point->nom }}</h1>
    <p class="sous">{{ $h->translatedFormat('l j F Y') }}</p>
    <div class="heure" style="margin-bottom:18px;">{{ $h->format('H:i') }}</div>

    @if($errors->any())<div class="alerte" role="alert">{{ $errors->first() }}</div>@endif
    <div class="alerte jaune" id="sansPosition" role="alert" hidden>
        <strong>Position non disponible.</strong> Autorisez la localisation pour ce site puis réessayez. Sans elle, votre pointage sera enregistré mais devra être validé par votre supérieur.
        <button type="button" class="bouton clair" id="sansPositionOk" style="margin-top:10px;min-height:48px;">Pointer sans ma position</button>
    </div>

    <form method="POST" action="{{ route('pointage.point.pointer') }}" id="pointer" autocomplete="off">
        @csrf
        <input type="hidden" name="type" id="type"><input type="hidden" name="lat" id="lat"><input type="hidden" name="lng" id="lng"><input type="hidden" name="precision" id="precision">
        @if($employee)
            <p class="centre" style="margin:0 0 14px;">Bonjour <strong>{{ $employee->prenoms }} {{ $employee->noms }}</strong></p>
            @if($jour)
                <div class="horaires">
                    <div><span>Arrivée</span><strong>{{ $jour->heure_entree ? substr($jour->heure_entree, 0, 5) : '—' }}</strong></div>
                    <div><span>Départ</span><strong>{{ $jour->heure_sortie ? substr($jour->heure_sortie, 0, 5) : '—' }}</strong></div>
                </div>
            @endif
        @else
            <label for="matricule">Votre matricule</label>
            <input type="text" id="matricule" name="matricule" value="{{ old('matricule') }}" maxlength="50" autocapitalize="characters" autocorrect="off" spellcheck="false" required>
            <label for="pin">Votre PIN</label>
            <input type="password" id="pin" name="pin" inputmode="numeric" maxlength="8" required>
        @endif
        <div class="deux">
            <button class="bouton arrivee" data-type="entree" @disabled($jour?->heure_entree)>Arrivée</button>
            <button class="bouton depart" data-type="sortie">Départ</button>
        </div>
        <p class="note centre" id="etat" role="status" aria-live="polite"></p>
    </form>

    @if($point->controle_position)
        <p class="note">Votre position sert uniquement à vérifier que vous êtes sur place. Seule la distance au lieu est conservée.</p>
    @endif
    @guest
        <p class="note centre"><a href="{{ route('pointage.point.connexion') }}">Me connecter plutôt que saisir mon PIN</a></p>
        <p class="note centre">Pas encore de PIN ? Choisissez-le dans « Mon compte › Sécurité » ou demandez-le à la RH.</p>
    @endguest
@endsection
@section('scripts')
<script>
(function () {
    var form = document.getElementById('pointer'), etat = document.getElementById('etat'), avis = document.getElementById('sansPosition');
    var controle = @json($point->controle_position), enCours = false, dernier = null;
    var boutons = [].slice.call(form.querySelectorAll('[data-type]')), bloques = boutons.map(function (b) { return b.disabled; });
    function bloquer(oui) { boutons.forEach(function (b, i) { b.disabled = oui || bloques[i]; }); }
    function envoyer() { etat.textContent = 'Enregistrement…'; form.submit(); }
    function echec() { enCours = false; bloquer(false); etat.textContent = ''; avis.hidden = false; avis.scrollIntoView({ block: 'center' }); }
    form.addEventListener('submit', function (e) {
        e.preventDefault();
        if (enCours) return;
        // Touche « Entrée » du clavier : pas de bouton choisi
        var b = e.submitter;
        dernier = b && b.dataset.type; if (!dernier) return;
        document.getElementById('type').value = dernier;
        enCours = true; bloquer(true); avis.hidden = true;
        if (!controle) return envoyer();
        if (!navigator.geolocation) return echec();
        etat.textContent = 'Vérification de votre position…';
        navigator.geolocation.getCurrentPosition(function (p) {
            document.getElementById('lat').value = p.coords.latitude; document.getElementById('lng').value = p.coords.longitude; document.getElementById('precision').value = Math.round(p.coords.accuracy);
            envoyer();
        }, echec, { enableHighAccuracy: true, timeout: 12000, maximumAge: 30000 });
    });
    document.getElementById('sansPositionOk').addEventListener('click', function () { if (!enCours && dernier) { enCours = true; bloquer(true); this.disabled = true; envoyer(); } });
    // Retour arrière du navigateur : la page redevient utilisable
    window.addEventListener('pageshow', function (e) { if (e.persisted) location.reload(); });
})();
</script>
@endsection
