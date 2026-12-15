<?php

namespace App\Models\Intranet;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Note du bloc-notes personnel (Agenda → Bloc-notes). Strictement privée : seul son auteur la voit.
 * La suppression l'envoie dans la corbeille du bloc-notes (pas dans la corbeille globale).
 */
class Note extends Model
{
    use SoftDeletes;

    protected $table = 'intranet_notes';

    protected $fillable = ['user_id', 'dossier_id', 'titre', 'contenu', 'couleur', 'epinglee'];

    protected function casts(): array
    {
        return ['epinglee' => 'boolean', 'contenu' => \App\Casts\HtmlNettoye::class];
    }

    /** Couleurs proposées (clé => [fond, accent]). */
    public const COULEURS = [
        'jaune'  => ['#FEF9C3', '#CA8A04'],
        'vert'   => ['#DCFCE7', '#16A34A'],
        'bleu'   => ['#DBEAFE', '#2563EB'],
        'violet' => ['#EDE9FE', '#7C3AED'],
        'rose'   => ['#FCE7F3', '#DB2777'],
        'gris'   => ['#F1F5F9', '#64748B'],
    ];

    public function auteur()  { return $this->belongsTo(User::class, 'user_id'); }
    public function dossier() { return $this->belongsTo(NoteDossier::class, 'dossier_id'); }
    public function audios()  { return $this->hasMany(NoteAudio::class, 'note_id')->orderBy('created_at'); }

    protected static function booted(): void
    {
        // Suppression définitive : fichiers audio effacés aussi (la base les supprime en cascade)
        static::forceDeleting(fn(Note $n) => $n->audios()->get()->each->delete());
    }
}
