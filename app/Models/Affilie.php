<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Affilie extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'label', 'liens', 'noms', 'prenoms',
        'date_naissance', 'contact1', 'contact2', 'email',
        'employee_id', 'fichiersjoin', 'statut', 'extra_attributes', 'contact_urgence',
    ];

    public const LIENS = ['Conjoint', 'Enfant', 'Parent', 'Frère / sœur', 'Ami(e)', 'Collègue', 'Autre'];

    protected function casts(): array
    {
        return [
            'date_naissance' => 'date',
            'extra_attributes' => 'array',
            'contact_urgence' => 'boolean',
        ];
    }

    public function employee()
    {
        return $this->belongsTo(Employee::class, 'employee_id');
    }
}
