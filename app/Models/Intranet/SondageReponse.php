<?php

namespace App\Models\Intranet;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;

class SondageReponse extends Model
{
    protected $fillable = ['sondage_id', 'user_id', 'score', 'total'];

    public function details() { return $this->hasMany(SondageReponseDetail::class, 'reponse_id'); }
    public function sondage() { return $this->belongsTo(Sondage::class); }
    public function user() { return $this->belongsTo(User::class); }
}
