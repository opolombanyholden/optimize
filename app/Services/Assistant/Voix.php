<?php

namespace App\Services\Assistant;

use App\Models\User;

/**
 * La voix d'OKULA : vouvoiement (par défaut) ou tutoiement selon la préférence de chaque utilisateur,
 * prénom, formule selon le moment de la journée et variantes pour éviter les réponses répétitives.
 */
class Voix
{
    public readonly bool $tutoie;
    public readonly string $prenom;

    public function __construct(public readonly User $user)
    {
        $this->tutoie = (bool) (self::preferences($user)['okula_tutoiement'] ?? false);
        $p = trim((string) ($user->prenoms ?: $user->name));
        $this->prenom = $p !== '' ? \Illuminate\Support\Str::ucfirst(\Illuminate\Support\Str::lower(explode(' ', $p)[0])) : '';
    }

    public static function preferences(User $u): array
    {
        $x = $u->extra_attributes;
        if (is_string($x)) $x = json_decode($x, true);
        return is_array($x) ? $x : [];
    }

    public static function definirTutoiement(User $u, bool $tutoie): void
    {
        $prefs = self::preferences($u);
        $prefs['okula_tutoiement'] = $tutoie;
        $u->forceFill(['extra_attributes' => $prefs])->save();
    }

    /** Choisit la formulation selon le registre. */
    public function t(string $vous, string $tu): string
    {
        return $this->tutoie ? $tu : $vous;
    }

    /** Une variante au hasard (évite les réponses identiques d'une fois sur l'autre). */
    public function une(array $variantes): string
    {
        return $variantes[array_rand($variantes)];
    }

    public function salut(): string
    {
        $h = (int) now()->format('G');
        return $h >= 18 || $h < 4 ? 'Bonsoir' : 'Bonjour';
    }

    /** « Bonjour Holden » */
    public function salutation(): string
    {
        return trim($this->salut().' '.$this->prenom);
    }
}
