<?php

namespace App\Models\Intranet;

use Illuminate\Database\Eloquent\Model;

class SondageQuestion extends Model
{
    public const TYPES = ['unique' => 'Une seule réponse', 'multiple' => 'Plusieurs réponses', 'texte' => 'Réponse libre'];

    protected $fillable = ['sondage_id', 'libelle', 'type', 'obligatoire', 'ordre'];
    protected $casts = ['obligatoire' => 'boolean'];

    public function options() { return $this->hasMany(SondageOption::class, 'question_id')->orderBy('ordre'); }
    public function sondage() { return $this->belongsTo(Sondage::class); }
}
