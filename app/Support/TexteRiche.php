<?php

namespace App\Support;

use Closure;

/**
 * Affichage des champs rédigés dans l'éditeur (_partials.editeur), y compris ceux qui étaient auparavant
 * en texte simple : les anciennes valeurs (retours à la ligne, sans balise) restent lisibles.
 *   {!! \App\Support\TexteRiche::html($x->description) !!}   → fiche (toujours nettoyé)
 *   {{ \App\Support\TexteRiche::texte($x->description, 120) }} → liste, carte, export (texte seul)
 */
class TexteRiche
{
    public static function estHtml(?string $v): bool
    {
        return $v !== null && (bool) preg_match('#</?[a-z][a-z0-9]*(\s[^<>]*)?/?>#i', $v);
    }

    public static function html(?string $v): string
    {
        if ($v === null || trim($v) === '') return '';
        if (self::estHtml($v)) return (string) HtmlSur::contenu($v);
        return nl2br(e(html_entity_decode($v, ENT_QUOTES | ENT_HTML5, 'UTF-8')));
    }

    /** Texte seul, sur une ligne, raccourci à $max caractères si demandé. */
    public static function texte(?string $v, ?int $max = null): string
    {
        if ($v === null) return '';
        if (self::estHtml($v)) $v = strip_tags(preg_replace('#<(br|hr)\b[^>]*>|</(p|div|li|h[1-6]|tr|td|th|blockquote|pre)>#i', ' ', $v));
        $v = trim(preg_replace('/[\s\x{A0}]+/u', ' ', html_entity_decode($v, ENT_QUOTES | ENT_HTML5, 'UTF-8')));
        return $max !== null ? \Illuminate\Support\Str::limit($v, $max) : $v;
    }

    /** Règle de validation : longueur du texte visible (les balises ne comptent pas). */
    public static function longueur(int $min, int $max, ?string $messageMin = null): Closure
    {
        return function (string $attribut, mixed $valeur, Closure $echec) use ($min, $max, $messageMin) {
            $n = mb_strlen(self::texte((string) $valeur));
            if ($n < $min) $echec($messageMin ?? "Le texte doit contenir au moins {$min} caractères.");
            elseif ($n > $max) $echec("Le texte ne doit pas dépasser {$max} caractères.");
        };
    }
}
