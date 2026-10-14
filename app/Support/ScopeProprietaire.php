<?php

namespace App\Support;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;

/** Portée globale active uniquement quand l'entité est restreinte pour la requête en cours. */
class ScopeProprietaire implements Scope
{
    public function __construct(private string $entite) {}

    public function apply(Builder $builder, Model $model): void
    {
        if (Proprietaire::estRestreinte($this->entite)) {
            Proprietaire::restreindreRequete($builder, auth()->user(), $this->entite);
        }
    }
}
