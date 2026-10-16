<?php

namespace App\Services\Assistant;

use App\Models\Assistant\Expression;

/**
 * Apprentissage collaboratif du moteur local : quand Claude résout une question par un seul outil,
 * la question (normalisée) et sa résolution sont retenues. Après plusieurs résolutions identiques
 * sans avis négatif, l'expression est validée automatiquement et comprise localement par tous.
 * Les administrateurs peuvent aussi valider, corriger ou rejeter (Administration → Assistant).
 */
class Apprentissage
{
    public const SEUIL_VALIDATION = 3;
    public const SEUIL_RETRAIT = 2;

    public static function noter(string $question, string $outil, array $parametres): ?Expression
    {
        $expr = Comprehension::normaliser($question);
        if (mb_strlen($expr) < 4 || mb_strlen($expr) > 300) return null;
        // Déjà déclinaison d'une autre expression : rien de nouveau à apprendre
        if ($autre = Expression::whereJsonContains('declinaisons', $expr)->first()) return $autre;
        ksort($parametres);
        $e = Expression::firstOrNew(['expression' => $expr]);
        if ($e->exists && $e->statut === 'rejetee') return $e;          // décision d'un admin : on ne revient pas dessus
        if ($e->exists && $e->outil === $outil && ($e->parametres ?? []) == $parametres) {
            $e->occurrences++;
        } else {
            // Nouvelle question, ou résolution différente de la précédente : on repart de zéro
            $e->fill(['exemple' => mb_substr($question, 0, 500), 'outil' => $outil, 'parametres' => $parametres, 'source' => 'claude', 'occurrences' => 1, 'avis_negatifs' => 0]);
            if (!$e->exists || $e->source !== 'admin') $e->statut = 'proposee';
        }
        if ($e->statut === 'proposee' && $e->occurrences >= self::SEUIL_VALIDATION && $e->avis_negatifs === 0) $e->statut = 'validee';
        $e->save();
        return $e;
    }

    /** Avis négatif sur une réponse issue d'une expression : au-delà du seuil, elle repasse « proposée ». */
    public static function avisNegatif(int $expressionId): void
    {
        $e = Expression::find($expressionId);
        if (!$e) return;
        $e->avis_negatifs++;
        if ($e->statut === 'validee' && $e->source !== 'admin' && $e->avis_negatifs >= self::SEUIL_RETRAIT) $e->statut = 'proposee';
        $e->save();
    }
}
