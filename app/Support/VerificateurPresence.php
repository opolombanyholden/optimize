<?php

namespace App\Support;

use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\DatabasePresenceVerifier;

/**
 * Règles `unique` et `exists` : les enregistrements en corbeille (deleted_at renseigné) sont ignorés.
 * Un email, un code… d'un élément supprimé redevient disponible, et l'on ne peut pas
 * rattacher une donnée à un élément en corbeille.
 */
class VerificateurPresence extends DatabasePresenceVerifier
{
    private static array $avecCorbeille = [];

    protected function table($table)
    {
        $requete = parent::table($table);
        $nom = str_contains($table, '.') ? substr($table, strrpos($table, '.') + 1) : $table;
        self::$avecCorbeille[$nom] ??= Schema::connection($this->connection)->hasColumn($nom, 'deleted_at');
        return self::$avecCorbeille[$nom] ? $requete->whereNull("{$nom}.deleted_at") : $requete;
    }
}
