<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Abonnement d'un appareil aux notifications push. */
class PushAbonnement extends Model
{
    protected $table = 'push_abonnements';
    protected $fillable = ['user_id', 'endpoint', 'endpoint_hash', 'cle_p256dh', 'cle_auth', 'appareil', 'dernier_envoi_at'];
    protected $hidden = ['cle_p256dh', 'cle_auth'];
    protected $casts = ['dernier_envoi_at' => 'datetime'];

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
