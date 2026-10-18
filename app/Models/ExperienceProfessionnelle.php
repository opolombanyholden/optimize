<?php

namespace App\Models;

use App\Traits\AvecPreuves;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/** Expérience professionnelle d'un employé (GRH), saisie par les RH ou par l'employé dans « Mon profil ». */
class ExperienceProfessionnelle extends Model
{
    use SoftDeletes, AvecPreuves;

    protected $table = 'experiences_professionnelles';

    protected $fillable = [
        'employee_id', 'poste', 'employeur', 'lieu', 'debut', 'fin', 'en_cours', 'description',
        'preuve_nom', 'preuve_fonction', 'preuve_contact', 'declare_par_employe', 'statut', 'extra_attributes',
    ];

    protected function casts(): array
    {
        return [
            'debut' => 'date',
            'fin' => 'date',
            'en_cours' => 'boolean',
            'declare_par_employe' => 'boolean',
            'extra_attributes' => 'array',
        ];
    }

    public function employee()
    {
        return $this->belongsTo(Employee::class, 'employee_id');
    }
}
