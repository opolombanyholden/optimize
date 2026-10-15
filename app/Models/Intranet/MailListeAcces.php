<?php

namespace App\Models\Intranet;

use Illuminate\Database\Eloquent\Model;

class MailListeAcces extends Model
{
    protected $table = 'mail_liste_acces';

    protected $fillable = ['liste_id', 'type', 'cible_id'];
}
