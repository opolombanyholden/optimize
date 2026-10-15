<?php

namespace App\Models\Intranet;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;

class MailListeMembre extends Model
{
    protected $table = 'mail_liste_membres';

    protected $fillable = ['liste_id', 'type', 'user_id', 'contact_id', 'email', 'nom'];

    public function utilisateur() { return $this->belongsTo(User::class, 'user_id'); }
    public function contact()     { return $this->belongsTo(Contact::class, 'contact_id'); }
}
