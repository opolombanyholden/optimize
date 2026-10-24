<?php

namespace App\Services\Challenge;

use App\Models\Challenge\Challenge;
use App\Models\Challenge\Point;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Enregistre les actions qui rapportent des points au challenge en cours.
 * Une action n'est comptée qu'une fois (index unique sur la source) ; les plafonds
 * hebdomadaires s'appliquent au calcul du score (voir Classement), le journal garde tout.
 * Ne bloque jamais l'action de l'utilisateur : une erreur est seulement journalisée.
 */
class Points
{
    public static function noter(?int $userId, string $action, Model|string|null $source = null, ?int $sourceId = null, ?string $libelle = null, ?Carbon $jour = null): bool
    {
        if (!$userId) return false;
        try {
            $jour = ($jour ?? today())->copy()->startOfDay();
            $challenge = Challenge::courant($jour);
            $regle = $challenge?->action($action);
            if (!$regle) return false;
            [$type, $id] = $source instanceof Model ? [$source->getMorphClass(), $source->getKey()] : [$source, $sourceId];
            return DB::table('challenge_points')->insertOrIgnore([
                'challenge_id' => $challenge->id, 'user_id' => $userId, 'parcours' => $regle['parcours'], 'action' => $action,
                'points' => (int) $regle['points'], 'jour' => $jour->toDateString(), 'semaine' => Challenge::semaine($jour)->toDateString(),
                'source_type' => $type, 'source_id' => $id, 'libelle' => $libelle ? mb_substr($libelle, 0, 255) : null,
                'created_at' => now(), 'updated_at' => now(),
            ]) > 0;
        } catch (\Throwable $e) {
            Log::warning('Challenge : point non enregistré', ['action' => $action, 'user' => $userId, 'erreur' => $e->getMessage()]);
            return false;
        }
    }

    /** Retire les points d'une source (contenu supprimé, idée dévalidée, déclaration refusée après coup). */
    public static function retirer(string $action, Model $source): int
    {
        return Point::where('action', $action)->where('source_type', $source->getMorphClass())->where('source_id', $source->getKey())->delete();
    }

    /** Correction documentée par la commission : hors plafonds, motif obligatoire. */
    public static function corriger(Challenge $challenge, int $userId, string $parcours, int $points, string $motif, Carbon $jour, int $parId): Point
    {
        return Point::create([
            'challenge_id' => $challenge->id, 'user_id' => $userId, 'parcours' => $parcours, 'action' => 'correction', 'points' => $points,
            'jour' => $jour, 'semaine' => Challenge::semaine($jour), 'libelle' => 'Correction de la commission', 'motif' => $motif, 'cree_par' => $parId,
        ]);
    }
}
