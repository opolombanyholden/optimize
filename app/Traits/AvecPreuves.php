<?php

namespace App\Traits;

use App\Traits\Intranet\HasPiecesJointes;

/**
 * Élément du parcours d'un employé (expérience, qualification, compétence) justifiable
 * par des pièces jointes et/ou un référent à contacter.
 */
trait AvecPreuves
{
    use HasPiecesJointes;

    public const NIVEAUX_COMPETENCE = ['debutant' => 'Débutant', 'intermediaire' => 'Intermédiaire', 'avance' => 'Avancé', 'expert' => 'Expert'];

    public function aDesPreuves(): bool
    {
        return (bool) $this->preuve_contact || $this->piecesJointes->isNotEmpty();
    }

    /** « mars 2021 – aujourd'hui · 3 ans 7 mois » */
    public function getPeriodeAttribute(): ?string
    {
        if (!$this->debut) return $this->fin ? $this->fin->locale('fr')->translatedFormat('F Y') : null;
        $enCours = (bool) ($this->en_cours ?? false) || !$this->fin;
        $fin = $enCours ? now() : $this->fin;
        $mois = (int) max(0, floor($this->debut->diffInMonths($fin)));
        $duree = trim(($mois >= 12 ? intdiv($mois, 12).' an'.(intdiv($mois, 12) > 1 ? 's' : '') : '').' '.($mois % 12 ? ($mois % 12).' mois' : ''));
        return $this->debut->locale('fr')->translatedFormat('F Y').' – '.($enCours ? "aujourd'hui" : $fin->locale('fr')->translatedFormat('F Y'))
            .($duree ? ' · '.$duree : '');
    }
}
