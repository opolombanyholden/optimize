<?php

namespace App\Services\Rh;

use App\Models\Employee;
use App\Models\Pointage;
use App\Models\PointPointage;
use App\Models\User;
use Carbon\Carbon;
use Endroid\QrCode\Builder\Builder;
use Endroid\QrCode\Encoding\Encoding;
use Endroid\QrCode\ErrorCorrectionLevel;
use Endroid\QrCode\Writer\PngWriter;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Service gérant les modes de pointage électronique :
 *   0. QR du lieu : l'employé scanne le QR affiché (PointPointage), imprimé ou sur écran
 *   1. QR Code   : l'employé scanne un QR personnel et unique
 *   2. Intranet  : l'employé connecté à /pointer-now depuis le réseau entreprise (IP whitelistée)
 *   3. Télétravail : l'employé hors réseau entreprise → pointage à valider par son N+1
 *
 * Gère également la génération sécurisée du QR (token aléatoire 64 chars).
 */
class PointageMethodService
{
    /**
     * Détermine le mode (intranet vs teletravail) à partir de l'IP du visiteur.
     */
    public function detecterMode(string $ip): string
    {
        if ($this->isIntranetIp($ip)) {
            return 'intranet';
        }
        return 'teletravail';
    }

    /**
     * Vérifie si l'IP correspond à un réseau officiel de l'entreprise.
     */
    public function isIntranetIp(string $ip): bool
    {
        // Tolérance locale en dev
        if (config('pointage.tolerate_local', true)) {
            if (in_array($ip, ['127.0.0.1', '::1', 'localhost'], true)) {
                return true;
            }
            if ($this->ipInCidr($ip, '10.0.0.0/8'))    return true;
            if ($this->ipInCidr($ip, '172.16.0.0/12')) return true;
            if ($this->ipInCidr($ip, '192.168.0.0/16')) return true;
        }

        foreach ((array) config('pointage.intranet_ips', []) as $allowed) {
            if (empty($allowed)) continue;
            if (str_contains($allowed, '/')) {
                if ($this->ipInCidr($ip, $allowed)) return true;
            } elseif ($ip === $allowed) {
                return true;
            }
        }
        return false;
    }

    /**
     * Test d'appartenance IP à un CIDR (IPv4 only — suffisant pour LAN entreprise).
     */
    private function ipInCidr(string $ip, string $cidr): bool
    {
        if (!str_contains($cidr, '/') || !filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)) {
            return false;
        }
        [$subnet, $bits] = explode('/', $cidr, 2);
        if (!filter_var($subnet, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)) return false;
        $ipLong     = ip2long($ip);
        $subnetLong = ip2long($subnet);
        $mask       = -1 << (32 - (int) $bits);
        return ($ipLong & $mask) === ($subnetLong & $mask);
    }

    /**
     * Vérifie qu'on est dans la plage horaire autorisée (si configurée).
     */
    public function horaireAutorise(?Carbon $when = null): bool
    {
        $min = config('pointage.horaire_min');
        $max = config('pointage.horaire_max');
        if (!$min && !$max) return true;
        $now = ($when ?? Pointage::maintenant())->format('H:i');
        if ($min && $now < $min) return false;
        if ($max && $now > $max) return false;
        return true;
    }

    /**
     * Pointage « à bascule » (QR personnel, intranet, télétravail) : arrivée, puis départ.
     */
    public function pointer(Employee $employee, string $ip, ?string $userAgent, string $mode, ?User $causedBy = null): Pointage
    {
        $existant = Pointage::where('employee_id', $employee->id)->where('date', Pointage::maintenant()->toDateString())->first();
        if ($existant?->heure_sortie) return $existant;
        return $this->enregistrer($employee, $existant?->heure_entree ? 'sortie' : 'entree', $mode, $ip, $userAgent, $causedBy)['pointage'];
    }

    /**
     * Enregistre une arrivée ou un départ. À valider par le supérieur : télétravail, téléphone loin du lieu ou
     * position non communiquée, départ sans arrivée.
     *
     * @param array{etat:string, distance:?int}|null $controle  résultat de PointPointage::controler()
     * @return array{pointage:Pointage, nouveau:bool, message:string}  nouveau = false : rien n'a changé
     */
    public function enregistrer(Employee $employee, string $type, string $mode, ?string $ip, ?string $userAgent,
        ?User $par = null, ?PointPointage $point = null, ?array $controle = null): array
    {
        $resultat = DB::transaction(function () use ($employee, $type, $mode, $ip, $userAgent, $par, $point, $controle) {
            // Un seul pointage par jour : deux envois simultanés passent l'un après l'autre
            Employee::whereKey($employee->id)->lockForUpdate()->first();
            $instant = Pointage::maintenant();
            $heure = $instant->format('H:i:s');
            $p = Pointage::where('employee_id', $employee->id)->where('date', $instant->toDateString())->first()
                ?? new Pointage(['employee_id' => $employee->id, 'date' => $instant->toDateString(), 'h_normales' => 0, 'h_sup' => 0,
                    'statut' => 1, 'mode_pointage' => $mode, 'requires_validation_n1' => false, 'saisi_par' => $par?->id ?: $employee->user_id]);

            $refus = fn(string $m) => ['pointage' => $p, 'nouveau' => false, 'message' => $m];
            if ($p->statut === 2) return $refus('Cette journée est déjà reportée en paie : adressez-vous à la RH.');
            if ($type === 'entree' && $p->heure_entree) return $refus('Votre arrivée est déjà enregistrée à '.substr($p->heure_entree, 0, 5).'.');
            if ($type === 'entree' && $p->heure_sortie) return $refus('Votre départ est déjà enregistré à '.substr($p->heure_sortie, 0, 5).' : adressez-vous à la RH pour ajouter l\'arrivée.');
            $dernier = $p->heure_sortie ?: $p->heure_entree;
            if ($dernier && Carbon::parse($instant->toDateString().' '.$dernier, $instant->timezone)->diffInSeconds($instant) < config('pointage.delai_double_scan', 5) * 60) {
                return $refus(($p->heure_sortie ? 'Départ' : 'Arrivée').' déjà enregistré'.($p->heure_sortie ? '' : 'e').' à '.substr($dernier, 0, 5).' : ce nouveau pointage est ignoré.');
            }

            $sansArrivee = $type === 'sortie' && !$p->heure_entree;
            $p->fill(["heure_$type" => $heure, "point_{$type}_id" => $point?->id, "controle_$type" => $controle['etat'] ?? null,
                "distance_$type" => $controle['distance'] ?? null, 'ip_address' => $ip, 'user_agent' => $userAgent ? mb_substr($userAgent, 0, 255) : null]);
            // Heures saisies à la main par la RH : conservées
            if ($type === 'sortie' && !$sansArrivee && $p->mode_pointage !== 'manuel') {
                $duree = $this->dureeEntreSorte($p->heure_entree, $heure);
                $normales = (float) config('pointage.h_normales_defaut', 8);
                $p->fill(['h_normales' => min($duree, $normales), 'h_sup' => max(0, round($duree - $normales, 2))]);
            }
            if ($sansArrivee || $mode === 'teletravail' || in_array($controle['etat'] ?? null, ['loin', 'absente'], true)) {
                $p->fill(['requires_validation_n1' => true, 'statut' => 0, 'validation_n1_decision' => null, 'validation_n1_at' => null, 'validation_n1_par' => null]);
            }
            $p->save();

            $message = $type === 'entree' ? 'Arrivée enregistrée à '.substr($heure, 0, 5).'. Bonne journée !' : 'Départ enregistré à '.substr($heure, 0, 5).'. Bonne fin de journée !';
            return ['pointage' => $p, 'nouveau' => true, 'message' => $message];
        });

        if ($resultat['nouveau'] && $resultat['pointage']->requires_validation_n1) $this->prevenirSuperieur($employee);
        return $resultat;
    }

    /** Une seule notification par supérieur et par jour (le mail part après la réponse, voir Notifier). */
    private function prevenirSuperieur(Employee $employee): void
    {
        $id = $employee->superieurActuel()?->user_id;
        if (!$id || !Cache::add('pointages-a-valider:'.$id.':'.Pointage::maintenant()->toDateString(), 1, now()->addDay())) return;
        \App\Services\Notifier::envoyer([$id], 'validations', ['titre' => 'Des pointages de votre équipe sont à valider',
            'corps' => 'Pointage loin du lieu, position non communiquée ou télétravail.', 'url' => route('pointage.validation-n1'), 'icone' => 'fa-user-clock', 'systeme' => true]);
    }

    /**
     * Renvoie la durée en heures décimales entre 2 timestamps H:i:s.
     */
    private function dureeEntreSorte(?string $entree, ?string $sortie): float
    {
        if (!$entree || !$sortie) return 0;
        $start = Carbon::parse($entree);
        $end   = Carbon::parse($sortie);
        if ($end->lessThan($start)) return 0;
        return round($start->diffInMinutes($end) / 60, 2);
    }

    /**
     * Génère un token unique sécurisé pour le QR code de l'employé.
     */
    public function genererToken(Employee $employee, bool $regenerer = false): string
    {
        if (!$regenerer && $employee->pointage_token) {
            return $employee->pointage_token;
        }
        do {
            $token = bin2hex(random_bytes(32)); // 64 chars hex
        } while (Employee::where('pointage_token', $token)->where('id', '!=', $employee->id)->exists());
        $employee->forceFill(['pointage_token' => $token])->save();
        return $token;
    }

    /**
     * Construit l'URL absolue de scan du QR.
     */
    public function urlQr(Employee $employee): string
    {
        $token = $this->genererToken($employee);
        return route('pointage.qr.scan', ['token' => $token]);
    }

    /**
     * Authentifie un employé par matricule + PIN (scan du QR d'un lieu sans être connecté).
     * Lève ValidationException en cas d'échec.
     * Anti-bruteforce : limite N tentatives par (matricule, ip) sur une fenêtre glissante.
     */
    public function authenticatePin(string $matricule, string $pin, string $ip): Employee
    {
        $key = 'pointage-pin:' . sha1(strtolower($matricule) . ':' . $ip);
        $max = (int) config('pointage.pin_max_tentatives', 5);
        $fenetre = (int) config('pointage.pin_fenetre_secondes', 600);

        // Essai d'un même PIN sur de nombreux matricules : seuls les ÉCHECS comptent par adresse IP
        // (les pointages réussis du matin, souvent depuis la même connexion, ne sont jamais freinés)
        $cleIp = 'pointage-pin-ip:' . sha1($ip);
        $maxIp = (int) config('pointage.pin_echecs_ip', 30);
        if (RateLimiter::tooManyAttempts($cleIp, $maxIp)) {
            throw ValidationException::withMessages([
                'pin' => 'Trop de tentatives incorrectes depuis cette connexion. Réessayez dans ' . RateLimiter::availableIn($cleIp) . ' secondes.',
            ]);
        }

        if (RateLimiter::tooManyAttempts($key, $max)) {
            $seconds = RateLimiter::availableIn($key);
            throw ValidationException::withMessages([
                'pin' => "Trop de tentatives. Réessayez dans $seconds secondes.",
            ]);
        }

        $employee = Employee::where('matricule', $matricule)->where('statut', 1)->first();

        if (!$employee || !$employee->pointage_pin || !Hash::check($pin, $employee->pointage_pin)) {
            RateLimiter::hit($key, $fenetre);
            RateLimiter::hit($cleIp, 900);
            throw ValidationException::withMessages([
                'pin' => 'Matricule ou PIN incorrect.',
            ]);
        }

        RateLimiter::clear($key);
        return $employee;
    }

    /**
     * Génère le PNG du QR code (binaire).
     */
    public function genererQrPng(Employee $employee): string
    {
        $url = $this->urlQr($employee);
        $builder = new Builder(
            writer: new PngWriter(),
            encoding: new Encoding('UTF-8'),
            errorCorrectionLevel: ErrorCorrectionLevel::High,
            size: 360,
            margin: 10,
        );
        $result = $builder->build(data: $url);
        return $result->getString();
    }
}
