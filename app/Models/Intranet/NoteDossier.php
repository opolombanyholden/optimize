<?php

namespace App\Models\Intranet;

use Illuminate\Database\Eloquent\Model;

class NoteDossier extends Model
{
    protected $table = 'intranet_note_dossiers';

    protected $fillable = ['user_id', 'nom', 'ordre'];

    public function notes() { return $this->hasMany(Note::class, 'dossier_id'); }
}
