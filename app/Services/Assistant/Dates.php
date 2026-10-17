<?php

namespace App\Services\Assistant;

use Carbon\Carbon;

/**
 * Dates et heures exprimées en français courant, dans une phrase déjà normalisée
 * (minuscules, sans accents) : « demain », « apres demain », « vendredi », « vendredi prochain »,
 * « dans 3 jours », « la semaine prochaine », « le 25 », « le 25/10 », « le 25 octobre »,
 * « a 10h », « a 10h30 », « 14 heures », « midi ».
 */
class Dates
{
    private const JOURS = ['lundi' => 1, 'mardi' => 2, 'mercredi' => 3, 'jeudi' => 4, 'vendredi' => 5, 'samedi' => 6, 'dimanche' => 7];
    private const MOIS = ['janvier' => 1, 'fevrier' => 2, 'mars' => 3, 'avril' => 4, 'mai' => 5, 'juin' => 6, 'juillet' => 7,
        'aout' => 8, 'septembre' => 9, 'octobre' => 10, 'novembre' => 11, 'decembre' => 12];

    /** @return array{date: ?Carbon, heure: ?string, texte: ?string} texte = fragment reconnu (à retirer de la phrase) */
    public static function extraire(string $n, ?Carbon $maintenant = null): array
    {
        $auj = ($maintenant ?? now())->copy()->startOfDay();
        $date = null; $fragments = [];

        $essais = [
            '/\b(aujourd hui|aujourdhui|ce jour|ce soir|ce matin|cet apres midi)\b/' => fn() => $auj->copy(),
            '/\bapres demain\b/' => fn() => $auj->copy()->addDays(2),
            '/\bdemain\b/' => fn() => $auj->copy()->addDay(),
            '/\bdans (\d{1,3}) (jours?|semaines?|mois)\b/' => fn($m) => match (true) {
                str_starts_with($m[2], 'jour') => $auj->copy()->addDays((int) $m[1]),
                str_starts_with($m[2], 'semaine') => $auj->copy()->addWeeks((int) $m[1]),
                default => $auj->copy()->addMonths((int) $m[1]),
            },
            '/\b(?:la )?semaine prochaine\b/' => fn() => $auj->copy()->next(Carbon::MONDAY),
            '/\b(?:la )?fin de (?:la )?semaine\b/' => fn() => $auj->isoWeekday() === 5 ? $auj->copy() : $auj->copy()->next(Carbon::FRIDAY),
            '/\b(?:la )?fin du mois\b/' => fn() => $auj->copy()->endOfMonth()->startOfDay(),
            // « le 25/10 » devient « le 25 10 » une fois la phrase normalisée
            '/\ble (\d{1,2}) (\d{1,2})(?: (\d{4}|\d{2}))?\b(?! ?h)/' => fn($m) => self::dateValide((int) $m[1], (int) $m[2], isset($m[3]) ? (int) (strlen($m[3]) === 2 ? '20'.$m[3] : $m[3]) : null, $auj),
            '/\b(?:le )?(\d{1,2}|1er) ('.implode('|', array_keys(self::MOIS)).')(?: (\d{4}))?\b/' => fn($m) => self::dateValide((int) $m[1], self::MOIS[$m[2]], isset($m[3]) ? (int) $m[3] : null, $auj),
            '/\b(?:le |ce )?('.implode('|', array_keys(self::JOURS)).')( prochain)?\b/' => function ($m) use ($auj) {
                $cible = self::JOURS[$m[1]];
                $ecart = ($cible - $auj->isoWeekday() + 7) % 7;
                if ($ecart === 0) $ecart = 7;                 // « lundi » dit un lundi = lundi suivant
                $d = $auj->copy()->addDays($ecart);
                // « vendredi prochain » : celui de la semaine suivante s'il tombe encore cette semaine
                if (!empty($m[2]) && $d->isSameWeek($auj)) $d->addWeek();
                return $d;
            },
            '/\ble (\d{1,2})\b(?! ?h)/' => fn($m) => self::dateValide((int) $m[1], (int) $auj->month, null, $auj, true),
        ];
        foreach ($essais as $motif => $calcul) {
            if (preg_match($motif, $n, $m)) {
                $d = $calcul($m);
                if ($d) { $date = $d; $fragments[] = $m[0]; break; }
            }
        }

        // Heure : « a 10h », « 10h30 », « 14 heures », « midi », « 9h du matin »
        $heure = null;
        // Heure : on ignore les durées (« pendant 2 heures »), on préfère « à 10h » / « vers 14h30 »
        $candidates = [];
        if (preg_match_all('/(?:\b(\w+) )?(\d{1,2}) ?(?:h|heures?)(?: ?(\d{2}))?\b/', $n, $tous, PREG_SET_ORDER)) {
            foreach ($tous as $m) {
                if ((int) $m[2] > 23 || in_array($m[1] ?? '', ['pendant', 'durant', 'duree', 'de', 'en', 'sur', 'dans'], true)) continue;
                $candidates[] = $m;
            }
        }
        usort($candidates, fn($x, $y) => (int) in_array($y[1] ?? '', ['a', 'vers', 'pour', 'des'], true) <=> (int) in_array($x[1] ?? '', ['a', 'vers', 'pour', 'des'], true));
        if ($m = $candidates[0] ?? null) {
            $heure = sprintf('%02d:%02d', (int) $m[2], isset($m[3]) && $m[3] !== '' ? (int) $m[3] : 0); $fragments[] = $m[0];
        } elseif (preg_match('/\b(?:a )?midi\b/', $n, $m)) { $heure = '12:00'; $fragments[] = $m[0]; }
        elseif (preg_match('/\b(?:en )?debut d apres midi\b/', $n, $m)) { $heure = '14:00'; $fragments[] = $m[0]; }

        return ['date' => $date, 'heure' => $heure, 'texte' => $fragments ? implode(' ', $fragments) : null, 'fragments' => $fragments];
    }

    private static function dateValide(int $jour, int $mois, ?int $annee, Carbon $auj, bool $jourSeul = false): ?Carbon
    {
        $annee ??= $auj->year;
        if (!checkdate($mois, $jour, $annee)) return null;
        $d = Carbon::create($annee, $mois, $jour)->startOfDay();
        // Date passée sans année : on vise la prochaine occurrence (mois suivant ou année suivante)
        if ($d->lt($auj)) $d = $jourSeul ? ($d->copy()->addMonthNoOverflow()->day === $jour ? $d->copy()->addMonthNoOverflow() : null) : $d->addYear();
        return $d;
    }

    /** « aujourd'hui », « demain », « vendredi 24 octobre » */
    public static function libelle(?Carbon $d, ?string $heure = null): string
    {
        if (!$d) return $heure ? 'à '.self::heureLibelle($heure) : '';
        $auj = now()->startOfDay();
        $j = match (true) {
            $d->isSameDay($auj) => "aujourd'hui",
            $d->isSameDay($auj->copy()->addDay()) => 'demain',
            $d->isSameDay($auj->copy()->addDays(2)) => 'après-demain',
            default => $d->locale('fr')->translatedFormat('l j F'.($d->year !== $auj->year ? ' Y' : '')),
        };
        return $j.($heure ? ' à '.self::heureLibelle($heure) : '');
    }

    public static function heureLibelle(string $h): string
    {
        [$hh, $mm] = array_map('intval', explode(':', $h));
        return $hh.' h'.($mm ? sprintf('%02d', $mm) : '');
    }
}
