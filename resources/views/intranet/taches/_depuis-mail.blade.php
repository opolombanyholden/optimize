{{-- Tâche créée à partir d'un mail : origine, avertissements et pièces jointes à copier.
     Paramètres : $conversion (App\Services\Mail\MailVersTache), $mailCompteId --}}
@php
    $mail = $conversion->mail;
    $pieces = $conversion->pieces();
    $dejaLiees = $conversion->tachesLiees();
    // Après une erreur de saisie, on garde les cases telles que la personne les a laissées
    $cochees = session()->hasOldInput('mail_compte') ? (array) old('mail_pieces', []) : array_column($pieces, 'partie');
    $poids = fn(int $o) => $o >= 1048576 ? number_format($o / 1048576, 1, ',', ' ').' Mo' : max(1, (int) round($o / 1024)).' Ko';
@endphp
<input type="hidden" name="mail_compte" value="{{ $mailCompteId }}">
<input type="hidden" name="mail_uid" value="{{ $mail['uid'] }}">
<input type="hidden" name="mail_dossier" value="{{ $mail['dossier'] }}">

<div class="form-card mb-3">
    <div class="form-card-header"><i class="fas fa-envelope-open-text"></i> À partir du mail</div>
    <div class="form-card-body">
        <div style="font-size:.88rem;">
            <a href="{{ route('intranet.mails.show', ['compte' => $mailCompteId, 'uid' => $mail['uid'], 'dossier' => $mail['dossier']]) }}" class="fw-semibold text-decoration-none">{{ $mail['sujet'] }}</a>
            <span class="text-muted">— {{ ($mail['de'][0]['nom'] ?? '') ?: ($mail['de'][0]['email'] ?? '') }}, {{ $mail['date']?->translatedFormat('j M Y, H:i') }}</span>
        </div>

        @if($dejaLiees->isNotEmpty())
            <div class="alert alert-warning py-2 px-3 mt-2 mb-0" style="font-size:.84rem;">
                <i class="fas fa-triangle-exclamation me-1"></i>Ce mail est déjà lié à
                @foreach($dejaLiees as $t)
                    <a href="{{ route('intranet.taches.show', $t) }}" class="alert-link">{{ $t->titre }}</a>{{ $loop->last ? '.' : ', ' }}
                @endforeach
                Vous pouvez quand même créer une autre tâche.
            </div>
        @endif

        <div class="alert {{ $conversion->suivi?->confidentiel ? 'alert-danger' : 'alert-light border' }} py-2 px-3 mt-2 mb-0" style="font-size:.84rem;">
            <i class="fas fa-user-lock me-1"></i>
            @if($conversion->suivi?->confidentiel)
                <strong>Ce mail est classé confidentiel.</strong>
            @endif
            Le texte et les pièces copiés dans la tâche seront lisibles par toutes les personnes qui y ont accès. Retirez ce qui ne doit pas être partagé.
        </div>

        @if($pieces)
            <div class="form-label mt-3 mb-1">Pièces jointes à copier dans la tâche</div>
            @foreach($pieces as $i => $p)
                <div class="form-check">
                    <input class="form-check-input" type="checkbox" name="mail_pieces[]" value="{{ $p['partie'] }}" id="mail-piece-{{ $i }}" @checked($p['acceptee'] && in_array($p['partie'], $cochees, true)) @disabled(!$p['acceptee'])>
                    <label class="form-check-label" for="mail-piece-{{ $i }}" style="word-break:break-word;">{{ $p['nom'] }}
                        <span class="text-muted small">({{ $poids($p['taille']) }}{{ $p['acceptee'] ? '' : ' · type de fichier non accepté' }})</span></label>
                </div>
            @endforeach
        @endif
    </div>
</div>
