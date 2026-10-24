<?php

namespace App\Support;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Agents inéligibles aux récompenses (« Les plus actifs ») : retirés des classements, du palmarès,
 * du tirage, des badges et de l'effectif des services. Leurs points restent dans le journal.
 * Liste tenue dans Les plus actifs › Pilotage › Inéligibles (update:challenge).
 */
class Ineligibles
{
    private const CLE = 'classement-ineligibles';

    /** @return array<int, true> ids des agents inéligibles (clé = id) */
    public static function ids(): array
    {
        return Cache::remember(self::CLE, now()->addHour(), fn() => DB::table('classement_exclusions')->pluck('user_id')->mapWithKeys(fn($id) => [(int) $id => true])->all());
    }

    public static function contient(int $userId): bool
    {
        return isset(self::ids()[$userId]);
    }

    /** Version de la liste : entre dans les clés de cache des classements. */
    public static function version(): string
    {
        return substr(md5(implode(',', array_keys(self::ids()))), 0, 8);
    }

    public static function oublier(): void
    {
        Cache::forget(self::CLE);
    }
}
