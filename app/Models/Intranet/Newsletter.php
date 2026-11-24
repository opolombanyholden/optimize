<?php

namespace App\Models\Intranet;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/** Newsletter de l'intranet (contenu par blocs, voir App\Services\Newsletter\Rendu). */
class Newsletter extends Model
{
    use SoftDeletes, \App\Traits\Intranet\HasCommentaires;

    protected $table = 'intranet_newsletters';

    protected $fillable = [
        'titre', 'sujet', 'chapo', 'numero', 'statut', 'blocs', 'destinataires', 'compte_id',
        'html_envoye', 'nb_destinataires', 'publiee_le', 'envoyee_le', 'envoyee_par', 'created_by',
    ];

    protected function casts(): array
    {
        return [
            'blocs'         => 'array',
            'destinataires' => 'array',
            'publiee_le'    => 'datetime',
            'envoyee_le'    => 'datetime',
        ];
    }

    public const STATUTS = ['brouillon' => 'Brouillon', 'publiee' => 'Publiée', 'envoyee' => 'Envoyée'];

    public function auteur()     { return $this->belongsTo(User::class, 'created_by'); }
    public function expediteur() { return $this->belongsTo(User::class, 'envoyee_par'); }
    public function compte()     { return $this->belongsTo(MailCompte::class, 'compte_id'); }

    public function scopePubliees($q) { return $q->whereIn('statut', ['publiee', 'envoyee']); }

    public function estPubliee(): bool { return in_array($this->statut, ['publiee', 'envoyee'], true); }
}
