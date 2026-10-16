<?php

namespace App\Models\Assistant;

use Illuminate\Database\Eloquent\Model;

class Conversation extends Model
{
    protected $table = 'assistant_conversations';
    protected $fillable = ['user_id', 'titre'];

    public function messages() { return $this->hasMany(Message::class, 'conversation_id')->orderBy('id'); }
}
