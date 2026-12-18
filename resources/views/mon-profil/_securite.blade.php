{{-- Onglet « Sécurité » de Mon compte : changement du mot de passe --}}
<section class="mp-carte mp-ancre" id="securite" style="max-width:640px;">
    <h2><i class="fas fa-key text-primary"></i> Mot de passe</h2>
    <p class="aide">
        @if($u->password_changed_at)Dernière modification {{ $u->password_changed_at->diffForHumans() }} ({{ $u->password_changed_at->format('d/m/Y') }}).
        @else Choisissez un mot de passe que vous n'utilisez sur aucun autre site.@endif
    </p>
    <form method="POST" action="{{ route('mon-profil.mot-de-passe') }}" id="formMdp" novalidate>
        @csrf @method('PUT')
        <div class="mb-2">
            <label class="form-label" for="mdpActuel">Mot de passe actuel</label>
            <div class="input-group">
                <input type="password" class="form-control @error('current_password') is-invalid @enderror" id="mdpActuel" name="current_password" autocomplete="current-password" required>
                <button type="button" class="btn btn-outline-secondary" data-voir="mdpActuel" aria-label="Afficher le mot de passe"><i class="fas fa-eye"></i></button>
                @error('current_password')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
        </div>
        <div class="mb-2">
            <label class="form-label" for="mdpNouveau">Nouveau mot de passe</label>
            <div class="input-group">
                <input type="password" class="form-control @error('password') is-invalid @enderror" id="mdpNouveau" name="password" autocomplete="new-password" required aria-describedby="mdpRegles">
                <button type="button" class="btn btn-outline-secondary" data-voir="mdpNouveau" aria-label="Afficher le mot de passe"><i class="fas fa-eye"></i></button>
                @error('password')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <ul class="list-unstyled mt-2 mb-0" id="mdpRegles" style="font-size:.8rem;">
                <li data-regle="longueur"><i class="fas fa-circle me-1"></i>8 caractères au minimum</li>
                <li data-regle="casse"><i class="fas fa-circle me-1"></i>une majuscule et une minuscule</li>
                <li data-regle="chiffre"><i class="fas fa-circle me-1"></i>au moins un chiffre</li>
            </ul>
        </div>
        <div class="mb-3">
            <label class="form-label" for="mdpConfirmation">Confirmer le nouveau mot de passe</label>
            <input type="password" class="form-control" id="mdpConfirmation" name="password_confirmation" autocomplete="new-password" required>
            <div class="form-text" id="mdpEgal" role="status" aria-live="polite"></div>
        </div>
        <div class="form-check mb-3">
            <input class="form-check-input" type="checkbox" id="mdpAutres" name="deconnecter_autres" value="1" checked>
            <label class="form-check-label" for="mdpAutres">Déconnecter mes autres appareils (téléphone, autre ordinateur…)</label>
        </div>
        <button class="btn btn-primary" id="mdpEnvoyer" disabled><i class="fas fa-check me-1"></i>Changer le mot de passe</button>
    </form>
</section>
<section class="mp-carte" style="max-width:640px;">
    <h2><i class="fas fa-circle-question text-primary"></i> Mot de passe oublié ?</h2>
    <p class="aide mb-0">Si vous ne connaissez plus votre mot de passe actuel, demandez aux RH ou à l'administrateur de le réinitialiser : vous recevrez un mot de passe temporaire à changer dès la connexion.</p>
</section>

<section class="mp-carte mp-ancre" id="pin" style="max-width:640px;">
    <h2><i class="fas fa-qrcode text-primary"></i> PIN de pointage</h2>
    @if($pe = $u->employee)
        <p class="aide">
            Il sert à pointer en scannant le QR code d'un lieu quand vous n'êtes pas connecté sur votre téléphone.
            Votre matricule : <strong>{{ $pe->matricule ?: 'non renseigné, demandez-le à la RH' }}</strong>.
            @if($pe->pointage_pin) PIN défini le {{ $pe->pointage_pin_changed_at?->format('d/m/Y') ?? '—' }}. @else <strong>Aucun PIN pour l'instant.</strong> @endif
        </p>
        <form method="POST" action="{{ route('mon-profil.pin') }}" class="row g-2 align-items-start" autocomplete="off">
            @csrf @method('PUT')
            <div class="col-sm-4"><label class="form-label" for="pinNouveau">{{ $pe->pointage_pin ? 'Nouveau PIN' : 'PIN' }} (4 à 6 chiffres)</label>
                <input type="password" inputmode="numeric" pattern="[0-9]{4,6}" maxlength="6" class="form-control @error('pin') is-invalid @enderror" id="pinNouveau" name="pin" autocomplete="off" required>
                @error('pin')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
            <div class="col-sm-4"><label class="form-label" for="pinConfirmation">Confirmer le PIN</label>
                <input type="password" inputmode="numeric" pattern="[0-9]{4,6}" maxlength="6" class="form-control" id="pinConfirmation" name="pin_confirmation" autocomplete="off" required></div>
            <div class="col-12"><button class="btn btn-primary"><i class="fas fa-check me-1"></i>Enregistrer le PIN</button></div>
        </form>
    @else
        <p class="aide mb-0">Votre compte n'est pas lié à une fiche employé : adressez-vous à la RH pour pouvoir pointer.</p>
    @endif
</section>
