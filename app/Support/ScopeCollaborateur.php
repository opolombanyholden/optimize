<?php

namespace App\Support;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;

/** Portée globale active seulement sur la liste principale d'une page filtrée par collaborateur. */
class ScopeCollaborateur implements Scope
{
    public function __construct(private string $entite) {}

    public function apply(Builder $builder, Model $model): void
    {
        if (FiltreCollaborateur::entiteFiltree() === $this->entite && ($cible = FiltreCollaborateur::cible())) {
            Proprietaire::restreindreRequete($builder, $cible, $this->entite, FiltreCollaborateur::CONCERNE[$this->entite] ?? []);
        }
    }
}
