@extends('layouts.app')

@section('title', 'Mon pointage')

@section('breadcrumb')
    <ol class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Dashboard</a></li>
        <li class="breadcrumb-item active">Mon pointage</li>
    </ol>
@endsection

@section('content')
<div class="row justify-content-center">
    <div class="col-lg-7">
        <div class="page-header mb-3">
            <h1 class="h3 mb-1"><i class="fas fa-clock me-2 text-muted"></i>Mon pointage</h1>
            <p class="text-muted mb-0">{{ \App\Models\Pointage::maintenant()->translatedFormat('l d F Y · H:i') }}</p>
            @if($aUneEquipe)
                <a href="{{ route('pointage.validation-n1') }}" class="btn btn-sm btn-outline-primary mt-2"><i class="fas fa-user-check me-1"></i>Pointages de mon équipe à valider <span class="badge bg-{{ $aValider ? 'danger' : 'secondary' }}">{{ $aValider }}</span></a>
            @endif
        </div>

        {{-- Statut du jour --}}
        <div class="card data-card mb-3">
            <div class="card-body">
                @if($pointageDuJour)
                    <h6 class="text-muted mb-3">Pointage du jour</h6>
                    <div class="row g-3 text-center">
                        <div class="col-6">
                            <div class="text-muted small">Arrivée</div>
                            <strong class="fs-4 text-success">
                                {{ $pointageDuJour->heure_entree ? substr($pointageDuJour->heure_entree, 0, 5) : '—' }}
                            </strong>
                            @if($l = $pointageDuJour->lieu('entree'))<div class="small text-muted">{{ $l }}</div>@endif
                        </div>
                        <div class="col-6">
                            <div class="text-muted small">Départ</div>
                            <strong class="fs-4 {{ $pointageDuJour->heure_sortie ? 'text-info' : 'text-muted' }}">
                                {{ $pointageDuJour->heure_sortie ? substr($pointageDuJour->heure_sortie, 0, 5) : 'en cours' }}
                            </strong>
                            @if($l = $pointageDuJour->lieu('sortie'))<div class="small text-muted">{{ $l }}</div>@endif
                        </div>
                    </div>
                    <hr>
                    <div class="d-flex justify-content-between align-items-center small">
                        <div>
                            <i class="fas fa-{{ in_array($pointageDuJour->mode_pointage, ['qr_code', 'qr_generique'], true) ? 'qrcode' : ($pointageDuJour->mode_pointage === 'intranet' ? 'network-wired' : 'house-laptop') }} me-1 text-muted"></i>
                            Mode : <strong>{{ $pointageDuJour->mode_libelle }}</strong>
                        </div>
                        <div>
                            <span class="badge bg-{{ $pointageDuJour->statut_couleur }}">{{ $pointageDuJour->statut_libelle }}</span>
                            @if($pointageDuJour->requires_validation_n1)
                                <span class="badge bg-warning text-dark"><i class="fas fa-hourglass-half me-1"></i>À valider par votre supérieur</span>
                            @endif
                        </div>
                    </div>
                @else
                    <div class="text-center py-4">
                        <i class="fas fa-clock fs-1 text-muted opacity-50 d-block mb-2"></i>
                        <p class="text-muted mb-0">Aucun pointage enregistré aujourd'hui.</p>
                    </div>
                @endif
            </div>
        </div>

        {{-- Boutton de pointage --}}
        <form action="{{ route('pointage.self.pointer') }}" method="POST">
            @csrf
            <div class="card data-card border-{{ $modePrevu === 'intranet' ? 'success' : 'warning' }}">
                <div class="card-body text-center">
                    @php
                        $estIntranet = $modePrevu === 'intranet';
                        $bg   = $estIntranet ? 'bg-success' : 'bg-warning';
                        $icon = $estIntranet ? 'fa-network-wired' : 'fa-house-laptop';
                        $libelle = $estIntranet ? 'Réseau de l\'entreprise détecté' : 'Connexion hors réseau (télétravail)';
                    @endphp
                    <div class="mb-3">
                        <span class="rounded-circle d-inline-flex align-items-center justify-content-center {{ $bg }} text-white"
                              style="width:64px;height:64px;font-size:1.6rem;">
                            <i class="fas {{ $icon }}"></i>
                        </span>
                    </div>
                    <p class="mb-1"><strong>{{ $libelle }}</strong></p>
                    <p class="text-muted small mb-3">IP détectée : <code>{{ $ip }}</code></p>
                    @if(!$estIntranet)
                        <div class="alert alert-warning small text-start">
                            <i class="fas fa-info-circle me-1"></i>
                            Vous n'êtes pas sur le réseau de l'entreprise : votre pointage devra être <strong>validé par votre supérieur</strong>.
                        </div>
                    @endif

                    <div class="row g-2">
                        <div class="col-6"><button class="btn btn-success btn-lg w-100" name="type" value="entree" @disabled($pointageDuJour?->heure_entree)><i class="fas fa-sign-in-alt me-1"></i> Arrivée</button></div>
                        <div class="col-6"><button class="btn btn-warning btn-lg w-100" name="type" value="sortie"><i class="fas fa-sign-out-alt me-1"></i> Départ</button></div>
                    </div>
                </div>
            </div>
        </form>

        <div class="card data-card mt-3"><div class="card-body d-flex gap-3 align-items-center">
            <i class="fas fa-qrcode fa-2x text-primary"></i>
            <div><strong>Au bureau, scannez le QR code du lieu</strong> avec l'appareil photo de votre téléphone : sur place, votre pointage est validé tout de suite.
                <div class="small"><a href="{{ route('mon-profil.index') }}#pin">{{ $employee->pointage_pin ? 'Changer mon PIN' : 'Choisir mon PIN' }}</a> pour pointer sans être connecté.</div></div>
        </div></div>
    </div>
</div>
@endsection
