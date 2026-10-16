<?php

namespace App\Models\Intranet;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

/** Enregistrement audio d'une discussion, attaché à une note (fichier sur le disque privé). */
class NoteAudio extends Model
{
    protected $table = 'intranet_note_audios';

    protected $fillable = ['note_id', 'chemin', 'mime', 'taille', 'duree'];

    public function note() { return $this->belongsTo(Note::class, 'note_id')->withTrashed(); }

    protected static function booted(): void
    {
        // Le fichier disparaît avec l'enregistrement
        static::deleted(fn(NoteAudio $a) => Storage::disk('local')->delete($a->chemin));
    }
}
