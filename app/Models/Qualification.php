<?php

namespace App\Models;

use App\Traits\AvecPreuves;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Qualification extends Model
{
    use SoftDeletes, AvecPreuves;

    protected $fillable = [
        'label', 'introduction', 'description',
        'employee_id', 'debut', 'fin', 'organisme', 'niveau',
        'fichiersjoin', 'statut', 'extra_attributes',
        'preuve_nom', 'preuve_fonction', 'preuve_contact', 'declare_par_employe',
    ];

    protected function casts(): array
    {
        return [
            'debut' => 'datetime',
            'fin' => 'datetime',
            'extra_attributes' => 'array',
            'declare_par_employe' => 'boolean',
        ];
    }

    public function employee()
    {
        return $this->belongsTo(Employee::class, 'employee_id');
    }
}
