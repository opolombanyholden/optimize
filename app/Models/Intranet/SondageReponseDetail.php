<?php

namespace App\Models\Intranet;

use Illuminate\Database\Eloquent\Model;

class SondageReponseDetail extends Model
{
    public $timestamps = false;
    protected $fillable = ['reponse_id', 'question_id', 'option_id', 'texte'];
}
