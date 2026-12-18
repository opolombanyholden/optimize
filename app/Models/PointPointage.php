<?php

namespace App\Models;

use Endroid\QrCode\Builder\Builder;
use Endroid\QrCode\Encoding\Encoding;
use Endroid\QrCode\ErrorCorrectionLevel;
use Endroid\QrCode\Writer\PngWriter;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

/**
 * Lieu où l'on pointe. Deux QR :
 *  - imprimé (fixe) : /p/q/{token}, valable tant qu'il n'est pas remplacé ou désactivé ;
 *  - écran : /p/s/{id}/{créneau}/{signature}, renouvelé toutes les 30 secondes.
 */
class PointPointage extends Model
{
    use SoftDeletes, LogsActivity;

    /** Durée d'un QR d'écran, et nombre de créneaux passés encore acceptés (le temps d'ouvrir la page). */
    public const CRENEAU = 30;
    public const TOLERANCE = 2;

    protected $table = 'points_pointage';

    protected $fillable = ['nom', 'emplacement', 'organisation_id', 'qr_imprime_actif', 'controle_position', 'latitude', 'longitude', 'rayon', 'actif', 'created_by'];

    protected $hidden = ['token', 'ecran_token', 'secret'];

    protected function casts(): array
    {
        return ['qr_imprime_actif' => 'boolean', 'controle_position' => 'boolean', 'actif' => 'boolean',
            'latitude' => 'float', 'longitude' => 'float', 'rayon' => 'integer', 'secret' => 'encrypted:string'];
    }

    protected static function booted(): void
    {
        static::creating(function (self $p) {
            $p->token ??= bin2hex(random_bytes(20));
            $p->ecran_token ??= bin2hex(random_bytes(20));
            $p->secret ??= bin2hex(random_bytes(16));
        });
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()->logOnly(['nom', 'organisation_id', 'qr_imprime_actif', 'controle_position', 'latitude', 'longitude', 'rayon', 'actif'])
            ->logOnlyDirty()->dontSubmitEmptyLogs()->useLogName('point_pointage');
    }

    public function organisation() { return $this->belongsTo(Organisation::class); }

    public function scopeActif($q) { return $q->where('actif', true); }

    // ── Adresses ──
    /** En production, toujours l'adresse officielle (APP_URL), même si la page est ouverte depuis une autre adresse. */
    private static function adresse(string $route, array $params): string
    {
        return app()->isProduction() && config('app.url') ? rtrim(config('app.url'), '/').route($route, $params, false) : route($route, $params);
    }

    public function urlImprime(): string { return self::adresse('pointage.point.fixe', [$this->token]); }

    public function urlEcran(): string { return self::adresse('pointage.point.ecran', [$this->ecran_token]); }

    public static function creneauActuel(): int { return intdiv(now()->getTimestamp(), self::CRENEAU); }

    public function signature(int $creneau): string
    {
        return substr(hash_hmac('sha256', $this->id.'|'.$creneau, $this->secret), 0, 24);
    }

    public function urlMomentanee(): string
    {
        $c = self::creneauActuel();
        return self::adresse('pointage.point.momentane', [$this->id, $c, $this->signature($c)]);
    }

    public function signatureValide(int $creneau, string $signature): bool
    {
        $age = self::creneauActuel() - $creneau;
        return $age >= 0 && $age <= self::TOLERANCE && hash_equals($this->signature($creneau), $signature);
    }

    /** Remplace le QR imprimé : les affiches déjà posées ne fonctionnent plus. */
    public function remplacerQr(): void { $this->forceFill(['token' => bin2hex(random_bytes(20))])->save(); }

    /** Change l'adresse de l'écran (et le secret qui signe ses QR). */
    public function remplacerEcran(): void
    {
        $this->forceFill(['ecran_token' => bin2hex(random_bytes(20)), 'secret' => bin2hex(random_bytes(16))])->save();
    }

    // ── Image ──
    public static function png(string $adresse, int $taille = 600): string
    {
        return (new Builder(writer: new PngWriter(), encoding: new Encoding('UTF-8'), errorCorrectionLevel: ErrorCorrectionLevel::Medium, size: $taille, margin: (int) round($taille / 20)))
            ->build(data: $adresse)->getString();
    }

    public static function imageIntegree(string $adresse, int $taille = 600): string
    {
        return 'data:image/png;base64,'.base64_encode(self::png($adresse, $taille));
    }

    // ── Contrôle de la position ──
    /**
     * Compare la position du téléphone au lieu. La marge d'erreur annoncée par le téléphone joue en faveur de
     * l'agent (100 m au plus) ; une position trop imprécise (plus de 1 km) vaut une position absente.
     * @return array{etat:string, distance:?int}  etat : ok | loin | absente | sans (pas de contrôle)
     */
    public function controler(?float $lat, ?float $lng, ?float $precision): array
    {
        if (!$this->controle_position || $this->latitude === null || $this->longitude === null) return ['etat' => 'sans', 'distance' => null];
        if ($lat === null || $lng === null || ($precision ?? 0) > 1000) return ['etat' => 'absente', 'distance' => null];
        $d = self::distance($this->latitude, $this->longitude, $lat, $lng);
        return ['etat' => $d - min($precision ?? 0, 100) <= $this->rayon ? 'ok' : 'loin', 'distance' => (int) round($d)];
    }

    /** Distance en mètres entre deux positions (formule de haversine). */
    public static function distance(float $lat1, float $lng1, float $lat2, float $lng2): float
    {
        [$a1, $a2] = [deg2rad($lat1), deg2rad($lat2)];
        $h = sin(($a2 - $a1) / 2) ** 2 + cos($a1) * cos($a2) * sin(deg2rad($lng2 - $lng1) / 2) ** 2;
        return 2 * 6371000 * asin(min(1, sqrt($h)));
    }
}
