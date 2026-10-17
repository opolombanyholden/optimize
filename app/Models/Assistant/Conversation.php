<?php

namespace App\Models\Assistant;

use Illuminate\Database\Eloquent\Model;

class Conversation extends Model
{
    protected $table = 'assistant_conversations';
    protected $fillable = ['user_id', 'titre', 'contexte'];
    protected $casts = ['contexte' => 'array'];

    public function user() { return $this->belongsTo(\App\Models\User::class); }

    public function messages() { return $this->hasMany(Message::class, 'conversation_id')->orderBy('id'); }

    /** Mémoire de la conversation : lit une clé du contexte. */
    public function memoire(string $cle, $defaut = null) { return ($this->contexte ?? [])[$cle] ?? $defaut; }

    /** Mémoire de la conversation : fusionne des valeurs (null efface la clé). */
    public function memoriser(array $valeurs): void
    {
        $c = $this->contexte ?? [];
        foreach ($valeurs as $k => $v) { if ($v === null) unset($c[$k]); else $c[$k] = $v; }
        $this->update(['contexte' => $c]);
    }
}
