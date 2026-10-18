{{-- Modales et scripts de l'onglet « Messagerie » (hors des onglets : une modale dans un onglet masqué ne s'affiche pas) --}}
@php
    // Préréglages des fournisseurs courants (remplissent les champs serveur du formulaire)
    $presets = [
        'gmail'   => ['label' => 'Gmail / Google Workspace', 'imap' => 'imap.gmail.com', 'imap_port' => 993, 'imap_ssl' => 1, 'smtp' => 'smtp.gmail.com', 'smtp_port' => 465, 'smtp_ssl' => 1,
                      'aide' => "Activez la validation en 2 étapes puis créez un « mot de passe d'application » (Compte Google › Sécurité) : c'est lui qu'il faut saisir ici."],
        'outlook' => ['label' => 'Outlook / Microsoft 365', 'imap' => 'outlook.office365.com', 'imap_port' => 993, 'imap_ssl' => 1, 'smtp' => 'smtp.office365.com', 'smtp_port' => 587, 'smtp_ssl' => 0,
                      'aide' => "L'accès IMAP/SMTP doit être autorisé par l'administrateur Microsoft 365 ; avec la double authentification, utilisez un mot de passe d'application."],
        'ovh'     => ['label' => 'OVH (MX Plan / Email Pro)', 'imap' => 'ssl0.ovh.net', 'imap_port' => 993, 'imap_ssl' => 1, 'smtp' => 'ssl0.ovh.net', 'smtp_port' => 465, 'smtp_ssl' => 1, 'aide' => ''],
        'zoho'    => ['label' => 'Zoho Mail', 'imap' => 'imap.zoho.com', 'imap_port' => 993, 'imap_ssl' => 1, 'smtp' => 'smtp.zoho.com', 'smtp_port' => 465, 'smtp_ssl' => 1, 'aide' => "L'accès IMAP doit être activé dans les paramètres Zoho Mail."],
        'yahoo'   => ['label' => 'Yahoo Mail', 'imap' => 'imap.mail.yahoo.com', 'imap_port' => 993, 'imap_ssl' => 1, 'smtp' => 'smtp.mail.yahoo.com', 'smtp_port' => 465, 'smtp_ssl' => 1, 'aide' => "Créez un mot de passe d'application dans la sécurité du compte Yahoo."],
        'autre'   => ['label' => 'Autre / serveur de l\'entreprise', 'imap' => '', 'imap_port' => 993, 'imap_ssl' => 1, 'smtp' => '', 'smtp_port' => 587, 'smtp_ssl' => 0, 'aide' => 'Demandez les paramètres IMAP et SMTP à votre service informatique.'],
    ];
@endphp

{{-- ══ Modales ajout / modification ══ --}}
@include('mon-compte._mail-modal', ['compte' => null, 'presets' => $presets])
@foreach($comptes as $c)
    @include('mon-compte._mail-modal', ['compte' => $c, 'presets' => $presets])
@endforeach
@include('mon-compte._signature-modal', ['signature' => null])
@foreach($signatures->whereNull('modele_id') as $sig)
    @include('mon-compte._signature-modal', ['signature' => $sig])
@endforeach

@push('scripts')
<link href="https://cdn.jsdelivr.net/npm/quill@2.0.2/dist/quill.snow.css" rel="stylesheet" integrity="sha384-VvSC4PGxeMkOaAmyuDGZECjY2dkqdO/IdBYBUK+BCYNc3WIvRxHLUzQ5OSgUaMA7" crossorigin="anonymous">
<script src="https://cdn.jsdelivr.net/npm/quill@2.0.2/dist/quill.js" integrity="sha384-hcxmSutM10NL6iGBAA0LStIhy+kWJxfrhqWVMRuABZH5Vqztexq2nBz/Xnfllly9" crossorigin="anonymous"></script>
<script>
// Éditeur de signature initialisé à l'ouverture de la modale (dimensions correctes pour Quill)
document.querySelectorAll('[data-sig-form]').forEach(function (form) {
    form.closest('.modal').addEventListener('shown.bs.modal', function () {
        window.initEditeurSignature(form.querySelector('[data-sig-editeur]'));
    });
});
</script>
<script>
(function () {
    const PRESETS = @json($presets);
    document.querySelectorAll('[data-mail-form]').forEach(function (form) {
        const champ = n => form.querySelector('[name="' + n + '"]');
        const aide = form.querySelector('[data-preset-aide]');
        form.querySelectorAll('.mc-preset').forEach(function (btn) {
            btn.addEventListener('click', function () {
                const p = PRESETS[this.dataset.preset];
                form.querySelectorAll('.mc-preset').forEach(b => b.classList.toggle('active', b === this));
                champ('serveur_entrant').value = p.imap; champ('port_entrant').value = p.imap_port; champ('ssl_entrant').value = p.imap_ssl;
                champ('serveur_sortant').value = p.smtp; champ('port_sortant').value = p.smtp_port; champ('ssl_sortant').value = p.smtp_ssl;
                aide.textContent = p.aide; aide.classList.toggle('d-none', !p.aide);
                form.querySelector('[data-serveurs]').open = this.dataset.preset === 'autre';
            });
        });
        // L'identifiant reprend l'email tant qu'il n'a pas été modifié à la main
        const email = champ('email'), ident = champ('identifiant');
        email?.addEventListener('input', function () { if (!ident.dataset.touche) ident.value = this.value; });
        ident?.addEventListener('input', function () { this.dataset.touche = '1'; });
        // Ports usuels selon le chiffrement
        champ('ssl_entrant')?.addEventListener('change', function () { champ('port_entrant').value = this.value === '1' ? 993 : 143; });
        champ('ssl_sortant')?.addEventListener('change', function () { champ('port_sortant').value = this.value === '1' ? 465 : 587; });
        form.addEventListener('submit', function () {
            const b = form.querySelector('[type=submit]');
            b.disabled = true; b.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span>Test de connexion…';
        });
    });

    // Rouvre la modale concernée après une erreur de validation / de connexion
    const aRouvrir = @json(session('mail_modal') ?? ($errors->any() ? (old('_compte_id') ? 'edit-'.old('_compte_id') : 'create') : null));
    if (aRouvrir) {
        const m = document.getElementById('mailModal-' + aRouvrir);
        if (m) bootstrap.Modal.getOrCreateInstance(m).show();
    }
    const sigARouvrir = @json(old('_signature_form'));
    if (sigARouvrir && @json($errors->any())) {
        const m = document.getElementById('sigModal-' + sigARouvrir);
        if (m) bootstrap.Modal.getOrCreateInstance(m).show();
    }
    if (location.hash === '#comptes-mail' && !@json($comptes->isNotEmpty()) && !aRouvrir) {
        bootstrap.Modal.getOrCreateInstance(document.getElementById('mailModal-create')).show();
    }
})();
</script>
@endpush
