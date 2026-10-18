<?php

namespace App\Models;

use App\Traits\Intranet\HasPiecesJointes;
use Illuminate\Database\Eloquent\Model;

/** Expérience professionnelle ou expertise d'un collaborateur, avec preuves (pièces jointes, référent). */
class ProfilExperience extends Model
{
    use HasPiecesJointes;

    protected $table = 'profil_experiences';
    protected $fillable = ['user_id', 'type', 'intitule', 'organisme', 'debut', 'fin', 'en_cours', 'niveau', 'description',
                           'preuve_nom', 'preuve_fonction', 'preuve_contact', 'ordre'];
    protected $casts = ['debut' => 'date', 'fin' => 'date', 'en_cours' => 'boolean'];

    public const NIVEAUX = ['debutant' => 'Débutant', 'intermediaire' => 'Intermédiaire', 'avance' => 'Avancé', 'expert' => 'Expert'];

    public function user() { return $this->belongsTo(User::class); }

    /** « mars 2021 – aujourd'hui · 3 ans 7 mois » */
    public function getPeriodeAttribute(): ?string
    {
        if (!$this->debut) return null;
        $fin = $this->en_cours || !$this->fin ? now() : $this->fin;
        $mois = (int) max(0, floor($this->debut->diffInMonths($fin)));
        $duree = trim(($mois >= 12 ? intdiv($mois, 12).' an'.(intdiv($mois, 12) > 1 ? 's' : '') : '').' '.($mois % 12 ? ($mois % 12).' mois' : ''));
        return $this->debut->locale('fr')->translatedFormat('F Y').' – '.($this->en_cours || !$this->fin ? "aujourd'hui" : $this->fin->locale('fr')->translatedFormat('F Y'))
            .($duree ? ' · '.$duree : '');
    }

    public function aDesPreuves(): bool
    {
        return $this->preuve_contact || $this->piecesJointes->isNotEmpty();
    }
}
