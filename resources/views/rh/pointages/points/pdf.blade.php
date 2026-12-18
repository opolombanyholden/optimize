{{-- PDF des QR imprimés : affiche A4, affichette A5 ou planche de 12 étiquettes par lieu (dompdf : pas de flexbox) --}}
@php $petit = $format === 'a5'; $marque = config('branding.name'); @endphp
<!DOCTYPE html>
<html lang="fr"><head><meta charset="UTF-8"><title>QR de pointage</title>
<style>
@page { margin: {{ $format === 'etiquettes' ? '10mm 8mm' : ($petit ? '9mm' : '15mm') }}; }
body { font-family: "DejaVu Sans", sans-serif; color:#0F172A; margin:0; }
.page { text-align:center; page-break-after:always; } .page.fin { page-break-after:auto; }
.logo { width: {{ $petit ? '11mm' : '17mm' }}; } .marque { font-size: {{ $petit ? '9pt' : '12pt' }}; font-weight:bold; color:#475569; margin-top:1mm; }
h1 { font-size: {{ $petit ? '25pt' : '38pt' }}; margin: {{ $petit ? '2mm 0 0' : '4mm 0 0' }}; letter-spacing:1pt; }
.lieu { font-size: {{ $petit ? '13pt' : '19pt' }}; font-weight:bold; margin-top:1mm; } .ou { font-size: {{ $petit ? '9pt' : '12pt' }}; color:#475569; }
.qr { width: {{ $petit ? '76mm' : '118mm' }}; border: {{ $petit ? '1mm' : '1.4mm' }} solid #0F172A; margin: {{ $petit ? '3mm 0' : '6mm 0' }}; }
.aide { width: {{ $petit ? '112mm' : '160mm' }}; margin:0 auto; text-align:left; font-size: {{ $petit ? '8.5pt' : '12.5pt' }}; line-height:1.45; } .aide td { vertical-align:top; padding: {{ $petit ? '.6mm 0' : '1.2mm 0' }}; }
.n { width: {{ $petit ? '6mm' : '10mm' }}; font-weight:bold; color:#4F46E5; }
.note { font-size: {{ $petit ? '7pt' : '9.5pt' }}; color:#475569; margin-top: {{ $petit ? '2mm' : '4mm' }}; }
table.planche { width:100%; border-collapse:collapse; page-break-after:always; } table.planche.fin { page-break-after:auto; }
table.planche td { width:33.33%; height:65mm; border:.2mm dashed #94A3B8; text-align:center; vertical-align:middle; padding:1.5mm; }
.planche .t { font-size:10pt; font-weight:bold; letter-spacing:1pt; } .planche img { width:42mm; } .planche .l { font-size:8pt; font-weight:bold; } .planche .m { font-size:6.5pt; color:#475569; }
</style></head><body>
@foreach($points as $point)
    @php $image = \App\Models\PointPointage::imageIntegree($point->urlImprime(), $format === 'etiquettes' ? 420 : 900); @endphp
    @if($format === 'etiquettes')
        <table class="planche {{ $loop->last ? 'fin' : '' }}">
            @for($r = 0; $r < 4; $r++)<tr>@for($c = 0; $c < 3; $c++)<td><div class="t">POINTAGE</div><img src="{{ $image }}" alt=""><div class="l">{{ Str::limit($point->nom, 34) }}</div><div class="m">Scannez avec votre téléphone</div></td>@endfor</tr>@endfor
        </table>
    @else
        <div class="page {{ $loop->last ? 'fin' : '' }}">
            @if($logo)<img src="{{ $logo }}" class="logo" alt="">@endif
            <div class="marque">{{ $marque }}</div>
            <h1>POINTAGE</h1>
            <div class="lieu">{{ $point->nom }}</div>
            @if($point->emplacement)<div class="ou">{{ $point->emplacement }}</div>@endif
            <img src="{{ $image }}" class="qr" alt="QR code de pointage">
            <table class="aide">
                <tr><td class="n">1</td><td>Scannez ce QR code avec l'appareil photo de votre téléphone, puis ouvrez le lien proposé.</td></tr>
                <tr><td class="n">2</td><td>Si vous n'êtes pas connecté, saisissez votre matricule et votre PIN.</td></tr>
                <tr><td class="n">3</td><td>Touchez <strong>Arrivée</strong> ou <strong>Départ</strong>.</td></tr>
            </table>
            @if($point->controle_position)<div class="note">Autorisez la localisation : elle sert uniquement à vérifier que vous êtes sur place. Seule la distance au lieu est conservée.</div>@endif
        </div>
    @endif
@endforeach
</body></html>
