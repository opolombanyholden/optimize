<?php

namespace App\Services;

use App\Models\User;
use App\Services\Assistant\Fournisseurs;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;

/**
 * Lecture d'une carte de visite par l'IA de l'utilisateur (Claude ou ChatGPT, celle d'OKULA).
 * Sans IA disponible, le navigateur fait la lecture lui-même (OCR Tesseract) : voir contacts/_scanner.
 */
class CarteVisite
{
    public const CHAMPS = ['civilite', 'prenoms', 'nom', 'poste', 'organisation', 'email', 'telephone', 'mobile',
                           'site_web', 'linkedin', 'twitter', 'adresse', 'ville', 'pays'];

    private const CONSIGNE = <<<'TXT'
Voici la photo d'une carte de visite (recto, et éventuellement verso). Extrais les informations de la personne.
Réponds UNIQUEMENT par un objet JSON avec ces clés (chaîne vide si absente) :
civilite (M., Mme ou Dr), prenoms, nom (nom de famille), poste (fonction), organisation (société, institution),
email, telephone (fixe / bureau), mobile (portable), site_web, linkedin (URL), twitter, adresse (sans la ville), ville, pays (en français),
texte (tout le texte lu sur la carte, lignes séparées par \n).
Ne devine pas : n'invente aucune information absente de la carte. Garde les numéros au format écrit sur la carte.
TXT;

    /** Nom de l'IA qui lira la carte pour cette personne (« Claude », « ChatGPT »), ou null : lecture dans le navigateur. */
    public static function libelleIa(User $u): ?string
    {
        return Fournisseurs::pour($u)['libelle'] ?? null;
    }

    /**
     * @param UploadedFile[] $images
     * @return array{champs: array<string,string>, texte: string}
     * @throws \RuntimeException message lisible
     */
    public static function lire(User $u, array $images): array
    {
        $ia = Fournisseurs::pour($u);
        if (!$ia) throw new \RuntimeException('Aucune IA connectée.');
        $donnees = array_map(fn(UploadedFile $f) => ['mime' => $f->getMimeType(), 'b64' => base64_encode(file_get_contents($f->getRealPath()))], $images);

        if ($ia['fournisseur'] === 'openai') {
            $contenu = [['type' => 'text', 'text' => self::CONSIGNE]];
            foreach ($donnees as $d) $contenu[] = ['type' => 'image_url', 'image_url' => ['url' => "data:{$d['mime']};base64,{$d['b64']}"]];
            $r = Http::timeout(60)->withToken($ia['cle'])->post('https://api.openai.com/v1/chat/completions', [
                'model' => $ia['modele'], 'max_completion_tokens' => 1500,
                'response_format' => ['type' => 'json_object'],
                'messages' => [['role' => 'user', 'content' => $contenu]],
            ]);
            if ($r->failed()) throw new \RuntimeException(Fournisseurs::erreur('ChatGPT', $r->status(), $r->json('error.message')));
            $texte = (string) $r->json('choices.0.message.content');
        } else {
            $contenu = [];
            foreach ($donnees as $d) $contenu[] = ['type' => 'image', 'source' => ['type' => 'base64', 'media_type' => $d['mime'], 'data' => $d['b64']]];
            $contenu[] = ['type' => 'text', 'text' => self::CONSIGNE];
            $r = Http::timeout(60)->withHeaders(['x-api-key' => $ia['cle'], 'anthropic-version' => '2023-06-01'])
                ->post('https://api.anthropic.com/v1/messages', [
                    'model' => $ia['modele'], 'max_tokens' => 1500,
                    'messages' => [['role' => 'user', 'content' => $contenu]],
                ]);
            if ($r->failed()) throw new \RuntimeException(Fournisseurs::erreur('Claude', $r->status(), $r->json('error.message')));
            $texte = implode("\n", array_map(fn($b) => $b['text'] ?? '', $r->json('content') ?? []));
        }
        return self::interpreter($texte);
    }

    /** Extrait l'objet JSON de la réponse et ne garde que les champs attendus (texte court, sans balises). */
    public static function interpreter(string $reponse): array
    {
        if (!preg_match('/\{.*\}/s', $reponse, $m) || !is_array($j = json_decode($m[0], true))) {
            throw new \RuntimeException("La carte n'a pas pu être lue. Essayez avec une photo plus nette.");
        }
        $champs = [];
        foreach (self::CHAMPS as $c) {
            $v = trim(strip_tags((string) ($j[$c] ?? '')));
            if ($v !== '') $champs[$c] = mb_substr($v, 0, $c === 'adresse' ? 500 : 255);
        }
        return ['champs' => $champs, 'texte' => mb_substr(trim(strip_tags((string) ($j['texte'] ?? ''))), 0, 3000)];
    }
}
