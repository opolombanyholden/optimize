<?php

namespace App\Support;

/**
 * Nettoyage HTML par liste blanche (signatures de mail…) : seules les balises de mise en
 * forme courantes sont conservées, sans script, gestionnaire d'événement ni URL javascript:.
 */
class HtmlSur
{
    private const BALISES = [
        'p' => ['style', 'align'], 'br' => [], 'div' => ['style', 'align'], 'span' => ['style'], 'strong' => ['style'], 'b' => ['style'],
        'em' => ['style'], 'i' => ['style'], 'u' => ['style'], 's' => ['style'], 'small' => ['style'], 'sup' => [], 'sub' => [],
        'ul' => ['style'], 'ol' => ['style'], 'li' => ['style', 'data-list'], 'h1' => ['style'], 'h2' => ['style'], 'h3' => ['style'], 'h4' => ['style'],
        'blockquote' => ['style'], 'hr' => ['style', 'width', 'size', 'color'],
        'a' => ['href', 'title', 'style'], 'img' => ['src', 'alt', 'width', 'height', 'style', 'border', 'align'],
        // Tableaux : mise en page usuelle des signatures (compatibles Outlook)
        'table' => ['style', 'width', 'border', 'cellpadding', 'cellspacing', 'align', 'bgcolor', 'role'],
        'thead' => [], 'tbody' => [], 'tr' => ['style', 'valign', 'bgcolor'],
        'td' => ['style', 'width', 'height', 'align', 'valign', 'colspan', 'rowspan', 'bgcolor'],
        'th' => ['style', 'width', 'align', 'valign', 'colspan', 'rowspan', 'bgcolor'],
    ];

    /** Propriétés CSS autorisées dans style="" (mise en forme uniquement, pas de positionnement). */
    private const CSS = [
        'color', 'background-color', 'background', 'font', 'font-family', 'font-weight', 'font-style', 'font-size', 'font-variant',
        'line-height', 'letter-spacing', 'text-decoration', 'text-align', 'text-transform', 'text-indent', 'white-space', 'vertical-align',
        'width', 'height', 'min-width', 'max-width', 'min-height', 'max-height', 'display',
        'padding', 'padding-top', 'padding-right', 'padding-bottom', 'padding-left',
        'margin', 'margin-top', 'margin-right', 'margin-bottom', 'margin-left',
        'border', 'border-top', 'border-right', 'border-bottom', 'border-left', 'border-color', 'border-width', 'border-style',
        'border-radius', 'border-collapse', 'border-spacing', 'list-style', 'list-style-type', 'opacity',
        'table-layout', 'page-break-after', 'page-break-before',   // éditeur : tableaux, saut de page
    ];

    /** Valeurs d'attributs numériques / dimensions (width, height, cellpadding…). */
    private const ATTR_DIMENSION = ['width', 'height', 'border', 'cellpadding', 'cellspacing', 'colspan', 'rowspan', 'size'];

    /** Préfixes d'URL d'image acceptés en plus de https: et data: (ex. stockage de l'application). */
    private static array $srcAutorises = [];

    /** Mode « contenu » (texte riche des annonces, tâches, wiki…) : mise en forme de l'éditeur et liens internes en plus. */
    private static bool $contenu = false;
    private const BALISES_CONTENU = ['pre' => ['style'], 'code' => [], 'h5' => ['style'], 'h6' => ['style'],
        'tfoot' => [], 'caption' => ['style'], 'colgroup' => [], 'col' => ['style', 'width']];

    /**
     * Texte riche saisi dans l'éditeur (Quill) : conserve la mise en forme, les liens internes (/intranet/…)
     * et les images du site ; retire scripts, gestionnaires d'événements, iframes, formulaires, URL javascript:.
     */
    public static function contenu(?string $html): ?string
    {
        if ($html === null) return null;
        // Texte sans balise : rien à nettoyer (évite de toucher aux textes simples)
        if (!str_contains($html, '<') && !str_contains($html, '&')) return $html;
        self::$contenu = true;
        try {
            return self::nettoyer($html, ['/storage/', rtrim((string) config('app.url'), '/').'/storage/']);
        } finally {
            self::$contenu = false;
        }
    }

    /**
     * @param string[] $srcAutorises préfixes d'URL d'image supplémentaires autorisés (http local, stockage…)
     */
    public static function nettoyer(string $html, array $srcAutorises = []): string
    {
        self::$srcAutorises = $srcAutorises;
        $html = trim($html);
        if ($html === '') return '';

        $doc = new \DOMDocument();
        $prec = libxml_use_internal_errors(true);
        $doc->loadHTML('<?xml encoding="UTF-8"><div id="racine">'.$html.'</div>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
        libxml_clear_errors();
        libxml_use_internal_errors($prec);

        $racine = $doc->getElementById('racine');
        if (!$racine) return '';
        self::parcourir($racine);

        $res = '';
        foreach ($racine->childNodes as $n) $res .= $doc->saveHTML($n);
        return trim($res);
    }

    private static function parcourir(\DOMNode $noeud): void
    {
        foreach (iterator_to_array($noeud->childNodes) as $enfant) {
            if ($enfant instanceof \DOMComment || $enfant instanceof \DOMProcessingInstruction) {
                $noeud->removeChild($enfant);
                continue;
            }
            if (!$enfant instanceof \DOMElement) continue;

            $tag = strtolower($enfant->tagName);
            $balises = self::$contenu ? self::BALISES + self::BALISES_CONTENU : self::BALISES;
            if (!array_key_exists($tag, $balises)) {
                // Balise dangereuse : supprimée avec son contenu ; sinon on garde le texte
                if (in_array($tag, ['script', 'style', 'iframe', 'object', 'embed', 'form', 'input', 'button', 'textarea', 'select', 'svg', 'math', 'link', 'meta', 'base'], true)) {
                    $noeud->removeChild($enfant);
                } else {
                    self::parcourir($enfant);
                    while ($enfant->firstChild) $noeud->insertBefore($enfant->firstChild, $enfant);
                    $noeud->removeChild($enfant);
                }
                continue;
            }

            foreach (iterator_to_array($enfant->attributes) as $attr) {
                $nom = strtolower($attr->name);
                $val = trim($attr->value);
                $ok = in_array($nom, $balises[$tag], true);
                // Contenu : classes de mise en forme de l'éditeur seulement (ql-align-center, ql-indent-1…)
                if (!$ok && self::$contenu && $nom === 'class') {
                    $val = implode(' ', array_filter(preg_split('/\s+/', $val), fn($c) => preg_match('/^(ql-[a-z0-9-]{1,40}|highlight)$/', $c)));
                    $ok = $val !== '';
                }
                if ($ok && $nom === 'href') $ok = (bool) preg_match('#^(https?:|mailto:|tel:)#i', $val)
                                               || (self::$contenu && preg_match('#^/(?![/\\\\])#', $val));
                if ($ok && $nom === 'src')  $ok = (bool) preg_match('#^(https:|data:image/(png|jpe?g|gif|webp);base64,)#i', $val)
                                               || array_filter(self::$srcAutorises, fn($p) => $p !== '' && str_starts_with($val, $p) && !str_contains($val, '..'));
                if ($ok && in_array($nom, self::ATTR_DIMENSION, true)) $ok = (bool) preg_match('/^\d{1,4}%?$/', $val);
                if ($ok && in_array($nom, ['align', 'valign'], true)) $ok = (bool) preg_match('/^(left|right|center|top|middle|bottom|baseline|justify)$/i', $val);
                if ($ok && in_array($nom, ['bgcolor', 'color'], true)) $ok = (bool) preg_match('/^(#[0-9a-f]{3,8}|[a-z]{3,20})$/i', $val);
                if ($ok && $nom === 'role') $ok = $val === 'presentation';
                // Listes de l'éditeur (Quill 2) : puces, numéros, cases à cocher
                if ($ok && $nom === 'data-list') $ok = in_array($val, ['bullet', 'ordered', 'checked', 'unchecked'], true);
                if ($ok && $nom === 'style') {
                    $val = self::css($val);
                    $ok = $val !== '';
                }
                $ok ? $enfant->setAttribute($nom, $val) : $enfant->removeAttribute($attr->name);
            }
            if ($tag === 'a' && !(self::$contenu && str_starts_with((string) $enfant->getAttribute('href'), '/'))) {
                $enfant->setAttribute('target', '_blank');
                $enfant->setAttribute('rel', 'noopener noreferrer');
            }
            self::parcourir($enfant);
        }
    }

    private static function css(string $style): string
    {
        $garde = [];
        foreach (explode(';', $style) as $decl) {
            [$prop, $val] = array_map('trim', explode(':', $decl, 2) + [1 => '']);
            $prop = strtolower($prop);
            if ($val === '' || !in_array($prop, self::CSS, true)) continue;
            // Noms de police entre guillemets ("Times New Roman") : ramenés à des apostrophes
            if ($prop === 'font-family' && preg_match('/^[\w\s,"\'-]+$/u', $val)) $val = str_replace('"', "'", $val);
            if (preg_match('/url\s*\(|expression|javascript:|behavior|binding|@import|[<>"\\\\]/i', $val)) continue;
            $garde[] = "{$prop}: {$val}";
        }
        return implode('; ', $garde);
    }
}
