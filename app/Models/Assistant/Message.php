<?php

namespace App\Models\Assistant;

use Illuminate\Database\Eloquent\Model;

class Message extends Model
{
    protected $table = 'assistant_messages';
    protected $fillable = ['conversation_id', 'role', 'contenu', 'moteur', 'outil', 'parametres', 'donnees', 'avis'];

    protected function casts(): array
    {
        return ['parametres' => 'array', 'donnees' => 'array'];
    }

    public function conversation() { return $this->belongsTo(Conversation::class, 'conversation_id'); }
}
