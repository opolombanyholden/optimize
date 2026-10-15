<?php

namespace App\Services\Newsletter;

use App\Support\HtmlSur;
use Illuminate\Support\Facades\Storage;

/**
 * HTML d'une newsletter à partir de ses blocs : mise en page « email » (tableaux, styles en ligne,
 * 600 px) lisible dans les messageries comme dans l'intranet.
 *
 * Modes : `apercu` / `web` → images par URL ; `email` → images intégrées (data URI, transformées
 * en pièces CID par EnvoiMail) pour ne pas dépendre de l'accès public au serveur.
 */
class Rendu
{
    public const TYPES = ['titre', 'texte', 'image', 'bouton', 'separateur', 'intranet'];
    private const IMAGE_MAX = 2 * 1048576;

    public static function html(array $meta, array $blocs, string $mode = 'apercu'): string
    {
        $couleur = self::couleur((string) config('branding.color'));
        $marque = e(config('branding.name'));
        $titre = e($meta['titre'] ?? 'Newsletter');
        $sousTitre = e(trim(implode(' · ', array_filter([
            !empty($meta['numero']) ? 'N° '.$meta['numero'] : null,
            ($meta['date'] ?? null) ?: now()->translatedFormat('j F Y'),
        ]))));
        $chapo = e($meta['chapo'] ?? '');

        $corps = '';
        foreach ($blocs as $bloc) {
            $corps .= self::bloc(is_array($bloc) ? $bloc : [], $mode, $couleur);
        }
        if ($corps === '') {
            $corps = '<tr><td style="padding:28px 32px;color:#94A3B8;font-size:14px;text-align:center;">Ajoutez des blocs pour composer la newsletter.</td></tr>';
        }

        $enLigne = !empty($meta['url'])
            ? '<a href="'.e($meta['url']).'" style="color:#64748B;">Lire la version en ligne</a> · '
            : '';

        return <<<HTML
<!DOCTYPE html>
<html lang="fr"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>{$titre}</title>
<style>
  .nl-texte p { margin:0 0 12px; } .nl-texte ul, .nl-texte ol { margin:0 0 12px; padding-left:22px; }
  .nl-texte a { color:{$couleur}; } .nl-texte h1 { font-size:26px; line-height:1.25; margin:0 0 12px; color:#0F172A; }
  .nl-texte h2 { font-size:21px; line-height:1.3; margin:18px 0 10px; color:#0F172A; } .nl-texte h3 { font-size:17px; margin:16px 0 8px; color:#0F172A; }
  .nl-texte img { max-width:100%; height:auto; } .nl-texte blockquote { margin:0 0 12px; padding-left:12px; border-left:3px solid #CBD5E1; color:#475569; }
  @media (max-width:620px) { .nl-carte { width:100% !important; border-radius:0 !important; } .nl-pad { padding-left:20px !important; padding-right:20px !important; } }
</style></head>
<body style="margin:0;padding:0;background:#EEF2F6;">
<div style="display:none;max-height:0;overflow:hidden;opacity:0;">{$chapo}</div>
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#EEF2F6;"><tr><td align="center" style="padding:24px 8px;">
<table role="presentation" class="nl-carte" width="600" cellpadding="0" cellspacing="0" style="width:600px;max-width:600px;background:#FFFFFF;border-radius:14px;overflow:hidden;font-family:Arial,Helvetica,sans-serif;color:#1E293B;">
  <tr><td class="nl-pad" style="background:{$couleur};padding:28px 32px 24px;color:#FFFFFF;">
    <div style="font-size:12px;letter-spacing:2px;text-transform:uppercase;opacity:.85;">{$marque} · Newsletter</div>
    <div style="font-size:26px;line-height:1.25;font-weight:bold;margin-top:8px;">{$titre}</div>
    <div style="font-size:13px;margin-top:8px;opacity:.85;">{$sousTitre}</div>
  </td></tr>
  {$corps}
  <tr><td class="nl-pad" style="padding:20px 32px 26px;border-top:1px solid #E2E8F0;font-size:12px;line-height:1.6;color:#64748B;text-align:center;">
    {$enLigne}Newsletter interne de {$marque}
  </td></tr>
</table>
</td></tr></table>
</body></html>
HTML;
    }

    private static function bloc(array $b, string $mode, string $couleur): string
    {
        $pad = 'class="nl-pad" style="padding:%s 32px;%s"';
        switch ($b['type'] ?? null) {
            case 'titre':
                $taille = ($b['niveau'] ?? 2) == 3 ? 17 : 21;
                return '<tr><td '.sprintf($pad, '22px', '').'><div style="font-size:'.$taille.'px;font-weight:bold;color:#0F172A;line-height:1.3;">'.e($b['texte'] ?? '').'</div></td></tr>';

            case 'texte':
                $html = self::texteRiche((string) ($b['html'] ?? ''), $mode);
                return $html === '' ? '' : '<tr><td '.sprintf($pad, '10px', '').'><div class="nl-texte" style="font-size:15px;line-height:1.65;color:#334155;">'.$html.'</div></td></tr>';

            case 'image':
                $src = self::image($b['chemin'] ?? null, $mode);
                if (!$src) return '';
                $img = '<img src="'.e($src).'" alt="'.e($b['legende'] ?? '').'" width="536" style="display:block;width:100%;max-width:536px;height:auto;border:0;border-radius:10px;">';
                if (!empty($b['lien'])) $img = '<a href="'.e(self::url($b['lien'])).'">'.$img.'</a>';
                $leg = !empty($b['legende']) ? '<div style="font-size:12px;color:#64748B;margin-top:6px;text-align:center;">'.e($b['legende']).'</div>' : '';
                return '<tr><td '.sprintf($pad, '12px', '').'>'.$img.$leg.'</td></tr>';

            case 'bouton':
                if (empty($b['libelle']) || empty($b['url'])) return '';
                return '<tr><td '.sprintf($pad, '14px', 'text-align:center;').'><a href="'.e(self::url($b['url'])).'" style="display:inline-block;background:'.$couleur.';color:#FFFFFF;text-decoration:none;font-weight:bold;font-size:15px;padding:12px 26px;border-radius:999px;">'.e($b['libelle']).'</a></td></tr>';

            case 'separateur':
                return '<tr><td '.sprintf($pad, '14px', '').'><div style="border-top:1px solid #E2E8F0;font-size:0;line-height:0;">&nbsp;</div></td></tr>';

            case 'intranet':
                $f = Contenus::fiche((string) ($b['source'] ?? ''), (int) ($b['id'] ?? 0));
                if (!$f) return '';
                $img = '';
                if (($b['avec_image'] ?? true) && $f['image'] && ($src = self::image($f['image'], $mode))) {
                    $img = '<a href="'.e($f['url']).'"><img src="'.e($src).'" alt="" width="536" style="display:block;width:100%;max-width:536px;height:auto;border:0;border-radius:10px 10px 0 0;"></a>';
                }
                $meta = e(trim(implode(' · ', array_filter([$f['type'], $f['date'], $f['lieu']]))));
                return '<tr><td '.sprintf($pad, '12px', '').'><table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="border:1px solid #E2E8F0;border-radius:12px;">'
                    .($img ? '<tr><td>'.$img.'</td></tr>' : '')
                    .'<tr><td style="padding:16px 18px;">'
                    .'<div style="font-size:11px;text-transform:uppercase;letter-spacing:1px;color:'.$couleur.';font-weight:bold;">'.$meta.'</div>'
                    .'<div style="font-size:18px;font-weight:bold;color:#0F172A;margin-top:6px;line-height:1.3;"><a href="'.e($f['url']).'" style="color:#0F172A;text-decoration:none;">'.e($f['titre']).'</a></div>'
                    .($f['extrait'] !== '' ? '<div style="font-size:14px;line-height:1.6;color:#475569;margin-top:8px;">'.e($f['extrait']).'</div>' : '')
                    .'<div style="margin-top:12px;"><a href="'.e($f['url']).'" style="color:'.$couleur.';font-weight:bold;font-size:14px;text-decoration:none;">Lire sur l\'intranet →</a></div>'
                    .'</td></tr></table></td></tr>';
        }
        return '';
    }

    /**
     * Texte de l'éditeur visuel → HTML pour messagerie : classes de l'éditeur (alignement, taille,
     * police, retrait) converties en styles en ligne, liste blanche, images du stockage intégrées
     * à l'envoi et ramenées à la largeur du mail.
     */
    public static function texteRiche(string $html, string $mode = 'apercu'): string
    {
        if (trim($html) === '') return '';
        $prefixe = rtrim(asset('storage'), '/').'/';
        $html = HtmlSur::nettoyer(self::classesVersStyles(self::listes($html)), [$prefixe]);
        if ($html === '') return '';

        return preg_replace_callback('#<img\b([^>]*)>#i', function ($m) use ($prefixe, $mode) {
            $attrs = $m[1];
            if (!preg_match('#\bsrc="#i', $attrs)) return ''; // image refusée par la liste blanche
            if (preg_match('#\bsrc="([^"]+)"#i', $attrs, $src) && str_starts_with(html_entity_decode($src[1]), $prefixe)) {
                $chemin = substr(html_entity_decode($src[1]), strlen($prefixe));
                $nouvelle = self::image($chemin, $mode);
                $attrs = $nouvelle ? str_replace($src[0], 'src="'.e($nouvelle).'"', $attrs) : $attrs;
            }
            // Largeur choisie dans l'éditeur (25–100 %) ou pleine largeur, jamais plus large que le mail
            $largeur = preg_match('#\bwidth="(\d{1,3})%"#i', $attrs, $w) ? min(100, (int) $w[1]) : 100;
            $attrs = preg_replace('#\s(width|height|style)="[^"]*"#i', '', $attrs);
            return '<img'.$attrs.' width="'.(int) round(536 * $largeur / 100).'" style="width:'.$largeur.'%;max-width:100%;height:auto;border:0;border-radius:8px;">';
        }, $html);
    }

    /** Quill 2 note toutes les listes en <ol> : celles à puces redeviennent des <ul> (sinon numérotées dans les mails). */
    private static function listes(string $html): string
    {
        return preg_replace_callback('#<ol\b([^>]*)>(.*?)</ol>#is', function ($m) {
            if (!str_contains($m[2], 'data-list="bullet"') || str_contains($m[2], 'data-list="ordered"')) return $m[0];
            return '<ul'.$m[1].'>'.$m[2].'</ul>';
        }, $html);
    }

    private static function classesVersStyles(string $html): string
    {
        $styles = [
            'ql-align-center' => 'text-align:center', 'ql-align-right' => 'text-align:right', 'ql-align-justify' => 'text-align:justify',
            'ql-size-small' => 'font-size:12px', 'ql-size-large' => 'font-size:20px', 'ql-size-huge' => 'font-size:28px;line-height:1.25',
            'ql-font-serif' => 'font-family:Georgia,Times New Roman,serif', 'ql-font-monospace' => 'font-family:Courier New,monospace',
        ];
        return preg_replace_callback('#<([a-z0-9]+)\b([^>]*?)\sclass="([^"]*)"([^>]*)>#i', function ($m) use ($styles) {
            $css = [];
            foreach (preg_split('/\s+/', $m[3]) as $c) {
                if (isset($styles[$c])) $css[] = $styles[$c];
                elseif (preg_match('/^ql-indent-(\d)$/', $c, $n)) $css[] = 'padding-left:'.(2 * (int) $n[1]).'em';
            }
            $reste = $m[2].$m[4];
            if (!$css) return '<'.$m[1].$reste.'>';
            if (preg_match('#\sstyle="([^"]*)"#i', $reste, $st)) {
                return '<'.$m[1].str_replace($st[0], ' style="'.rtrim($st[1], '; ').';'.implode(';', $css).'"', $reste).'>';
            }
            return '<'.$m[1].$reste.' style="'.implode(';', $css).'">';
        }, $html);
    }

    /** Image du stockage public : URL (aperçu, web) ou data URI (email). */
    private static function image(?string $chemin, string $mode): ?string
    {
        $chemin = ltrim((string) $chemin, '/');
        if ($chemin === '' || str_contains($chemin, '..') || !Storage::disk('public')->exists($chemin)) return null;
        if ($mode === 'email' && Storage::disk('public')->size($chemin) <= self::IMAGE_MAX) {
            $mime = Storage::disk('public')->mimeType($chemin) ?: 'image/jpeg';
            if (str_starts_with($mime, 'image/')) return 'data:'.$mime.';base64,'.base64_encode(Storage::disk('public')->get($chemin));
        }
        return asset('storage/'.$chemin);
    }

    /** Lien sûr : http(s), mailto ou chemin de l'intranet (rendu absolu). */
    private static function url(string $url): string
    {
        $url = trim($url);
        if (preg_match('#^(https?://|mailto:)#i', $url)) return $url;
        if (str_starts_with($url, '/')) return url($url);
        return '#';
    }

    private static function couleur(string $c): string
    {
        return preg_match('/^#[0-9a-f]{3,8}$/i', $c) ? $c : '#0D9488';
    }
}
