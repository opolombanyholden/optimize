<?php

namespace App\Models\Intranet;

use Illuminate\Database\Eloquent\Model;

class SondageOption extends Model
{
    public $timestamps = false;
    protected $fillable = ['question_id', 'libelle', 'correcte', 'ordre'];
    protected $casts = ['correcte' => 'boolean'];
}
