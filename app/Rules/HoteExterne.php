<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * Serveur de messagerie joignable sur Internet : refuse « localhost » et toute adresse privée,
 * réservée ou locale (le serveur de l'application ne doit pas servir de relais vers son réseau interne).
 */
class HoteExterne implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $hote = strtolower(trim((string) $value));
        if ($hote === '' || $hote === 'localhost' || str_ends_with($hote, '.localhost') || str_ends_with($hote, '.local') || str_ends_with($hote, '.internal')) {
            $fail("L'adresse du serveur doit être un serveur de messagerie accessible sur Internet.");
            return;
        }
        $ips = filter_var($hote, FILTER_VALIDATE_IP) ? [$hote] : (@gethostbynamel($hote) ?: []);
        if (!$ips) {
            $fail("Le serveur « {$value} » est introuvable : vérifiez son adresse.");
            return;
        }
        foreach ($ips as $ip) {
            if (!filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
                $fail("L'adresse du serveur doit être un serveur de messagerie accessible sur Internet (adresse interne refusée).");
                return;
            }
        }
    }
}
