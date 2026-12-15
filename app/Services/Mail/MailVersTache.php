<?php

namespace App\Services\Mail;

use App\Models\Intranet\MailCompte;
use App\Models\Intranet\MailSuivi;
use App\Models\Intranet\Priorite;
use App\Models\Intranet\Tache;
use App\Models\User;
use App\Support\Fichiers;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

/**
 * Conversion d'un mail en tâche : préremplit le formulaire « Nouvelle tâche », puis, une fois la tâche
 * créée, copie les pièces jointes choisies et lie le mail à la tâche (classement, « Mails liés »).
 * Seul le propriétaire du compte mail peut convertir ; le contenu est toujours relu sur le serveur de mail.
 */
class MailVersTache
{
    private const MAX_TEXTE = 50000;

    private const PRIORITES = ['basse' => 'Basse', 'normale' => 'Normal', 'haute' => 'Haute', 'urgente' => 'Urgente'];

    private function __construct(private MailCompte $compte, private BoiteMail $boite, public readonly array $mail, public readonly ?MailSuivi $suivi) {}

    /** Champs transmis par le bouton « Convertir en tâche », puis par le formulaire. */
    public static function regles(): array
    {
        return [
            'mail_compte'   => 'required|integer',
            'mail_uid'      => 'required|integer|min:1',
            'mail_dossier'  => 'required|string|max:255',
            'mail_pieces'   => 'nullable|array|max:100',
            'mail_pieces.*' => ['string', 'regex:/^\d+(\.\d+)*$/'],
        ];
    }

    /** Compte mail de l'utilisateur (403 si c'est celui d'un autre). */
    public static function compte(User $user, int $id): MailCompte
    {
        return $user->comptesMail()->whereKey($id)->first() ?? abort(403);
    }

    /** @throws MailException boîte injoignable ou mail introuvable */
    public static function ouvrir(MailCompte $compte, string $dossier, int $uid): self
    {
        $boite = app(BoiteMail::class, ['compte' => $compte]);
        $mail = $boite->lire($dossier, $uid);
        $suivi = $mail['message_id']
            ? MailSuivi::with('liens.liable')->where('compte_id', $compte->id)->where('message_id', $mail['message_id'])->first()
            : null;
        return new self($compte, $boite, $mail, $suivi);
    }

    /** Valeurs proposées dans le formulaire « Nouvelle tâche ». */
    public function valeurs(User $user): array
    {
        $titre = trim(preg_replace('/^(\s*(re|ré|rép|tr|fwd?)\s*(\[\d+\])?\s*:)+/iu', '', $this->mail['sujet']));
        return array_filter([
            'titre'          => mb_substr($titre !== '' ? $titre : $this->mail['sujet'], 0, 255),
            'description'    => $this->description(),
            'responsable_id' => $user->id,
            'priorite_id'    => $this->suivi ? Priorite::where('libelle', self::PRIORITES[$this->suivi->priorite] ?? '')->value('id') : null,
            'date_fin'       => $this->suivi?->echeance?->toDateString(),
        ]);
    }

    /** En-tête (expéditeur, date, objet) puis texte du mail, échappé : ni images, ni mise en forme, ni script. */
    private function description(): string
    {
        $texte = trim((string) $this->mail['texte']);
        if ($texte === '' && $this->mail['html']) {
            // Sans l'en-tête ni les feuilles de style ; les retours à la ligne du code source ne comptent pas
            $html = preg_replace(['#<(head|style|script|title)\b[^>]*>.*?</\1>#is', '#<!--.*?-->#s', '#\s+#'], ['', '', ' '], mb_scrub($this->mail['html'], 'UTF-8'));
            $texte = trim(preg_replace('/^[\h\x{A0}]+|[\h\x{A0}]+$/mu', '', EnvoiMail::texteDepuisHtml((string) $html)));
        }
        $texte = preg_replace('/\[cid:[^\]\s]*\]/i', '', mb_scrub($texte, 'UTF-8'));
        if (mb_strlen($texte) > self::MAX_TEXTE) $texte = mb_substr($texte, 0, self::MAX_TEXTE).'…';

        $html = '<p><strong>De :</strong> '.e($this->correspondant()).'<br>'
            .($this->mail['date'] ? '<strong>Date :</strong> '.e($this->mail['date']->translatedFormat('j F Y à H:i')).'<br>' : '')
            .'<strong>Objet :</strong> '.e($this->mail['sujet']).'</p>';
        foreach (preg_split('/\R\s*\R/u', trim($texte)) as $paragraphe) {
            if (trim($paragraphe) !== '') $html .= '<p>'.preg_replace('/\R/u', '<br>', e(trim($paragraphe))).'</p>';
        }
        return $html;
    }

    private function correspondant(): string
    {
        $exp = $this->mail['de'][0] ?? ['nom' => '', 'email' => ''];
        return trim($exp['nom'].' <'.$exp['email'].'>');
    }

    /** Pièces jointes du mail ; « acceptee » = type autorisé dans une tâche. */
    public function pieces(): array
    {
        $permises = Fichiers::extensions('ged');
        return array_map(function ($p) use ($permises) {
            $ext = strtolower(pathinfo($p['nom'], PATHINFO_EXTENSION));
            return $p + ['acceptee' => $ext === '' || in_array($ext, $permises, true)];
        }, $this->mail['pieces']);
    }

    /** Tâches déjà liées à ce mail (celles que l'utilisateur peut voir ; hors corbeille). */
    public function tachesLiees(): \Illuminate\Support\Collection
    {
        return collect($this->suivi?->liens)->map->liable->filter(fn($m) => $m instanceof Tache)->values();
    }

    /**
     * Après la création : copie les pièces choisies et lie le mail. La tâche existe déjà, rien ici ne l'annule.
     * @return string[] ce qui n'a pas pu être fait
     */
    public function rattacher(Tache $tache, User $user, array $parties, string $dossierFichiers): array
    {
        $tache->ajouterHistorique('commentaire', 'Tâche créée à partir d\'un mail');
        $alertes = $parties ? $this->copierPieces($tache, $parties, $dossierFichiers) : [];
        if (!$this->lier($tache, $user)) $alertes[] = "Le mail n'a pas d'identifiant (Message-ID) : il n'a pas pu être lié à la tâche.";
        return $alertes;
    }

    private function copierPieces(Tache $tache, array $parties, string $dossierFichiers): array
    {
        try {
            $contenus = $this->boite->pieces($this->mail['dossier'], $this->mail['uid'], $parties);
        } catch (MailException $e) {
            return ["Les pièces jointes du mail n'ont pas pu être copiées : ".$e->getMessage()];
        }

        $alertes = [];
        $ordre = $tache->piecesJointes()->count();
        foreach (array_unique($parties) as $partie) {
            if (!isset($contenus[$partie])) { $alertes[] = 'Une pièce jointe du mail est introuvable.'; continue; }
            [$nom, $mime, $donnees] = $contenus[$partie];
            $tmp = tempnam(sys_get_temp_dir(), 'mailpj');
            try {
                file_put_contents($tmp, $donnees);
                $ext = pathinfo($nom, PATHINFO_EXTENSION);
                if (mb_strlen($nom) > 200) $nom = mb_substr($nom, 0, 180).($ext !== '' ? '.'.mb_substr($ext, 0, 10) : '');
                $fichier = new UploadedFile($tmp, $nom, $mime, null, true);
                // Mêmes contrôles que pour un fichier envoyé par le formulaire
                if (Validator::make(['piece' => $fichier], ['piece' => Fichiers::regles('ged', 51200)])->fails()) {
                    $alertes[] = "Pièce jointe « {$nom} » non copiée : type de fichier non accepté ou fichier trop lourd.";
                    continue;
                }
                $tache->attacherFichier($fichier, $dossierFichiers, $ordre++);
            } catch (\Throwable $e) {
                report($e);
                $alertes[] = "Pièce jointe « {$nom} » non copiée (erreur d'enregistrement).";
            } finally {
                @unlink($tmp);
            }
        }
        return $alertes;
    }

    /** Ajoute le lien mail → tâche. Un classement existant est conservé ; sinon le mail passe « À traiter ». */
    private function lier(Tache $tache, User $user): bool
    {
        if (!$this->mail['message_id']) return false;
        DB::transaction(function () use ($tache, $user) {
            $suivi = MailSuivi::firstOrNew(['compte_id' => $this->compte->id, 'message_id' => $this->mail['message_id']]);
            if (!$suivi->exists) {
                $exp = strtolower($this->mail['de'][0]['email'] ?? '');
                $suivi->fill([
                    'user_id'       => $user->id,
                    'sujet'         => mb_substr($this->mail['sujet'], 0, 255),
                    'correspondant' => mb_substr($this->correspondant(), 0, 255),
                    'date_mail'     => $this->mail['date'] ?? now(),
                    'sens'          => $exp === strtolower($this->compte->email) ? 'envoye' : 'recu',
                    'statut'        => 'a_traiter',
                ]);
            }
            // Emplacement actuel du mail (il a pu être déplacé depuis son classement)
            $suivi->fill(['uid' => $this->mail['uid'], 'dossier' => $this->mail['dossier']])->save();
            $suivi->liens()->firstOrCreate(
                ['liable_type' => $tache->getMorphClass(), 'liable_id' => $tache->id],
                ['created_by' => $user->id],
            );
        });
        return true;
    }
}
