<?php

namespace App\Services\Social;

use App\Models\User;

/**
 * Mentions de contenus de l'ERP dans les textes (discussions de groupe, messagerie instantanée).
 *
 * Forme enregistrée : `@[Titre](type:id)` — insérée par l'autocomplétion `@_module&@_section&@_titre`.
 * À l'affichage, chaque mention devient un lien cliquable vers le contenu. L'ancienne syntaxe
 * `@_module&@_section&@_titre` (texte seul) est encore reconnue et convertie quand le contenu est retrouvé.
 */
class Mentions
{
    public const MOTIF = '/@\[([^\[\]\n]{1,150})\]\(([a-z_]+):(\d+)\)/u';

    /**
     * Prépare un texte saisi pour l'enregistrement : mentions vérifiées (type connu, contenu existant,
     * partage autorisé à l'auteur), sinon ramenées à leur titre ; ancienne syntaxe convertie.
     */
    public static function normaliser(?string $texte, ?User $auteur): ?string
    {
        if ($texte === null || $texte === '' || !$auteur) return $texte;

        $texte = self::convertirAncienne($texte, $auteur);

        return preg_replace_callback(self::MOTIF, function ($m) use ($auteur) {
            $classe = ShareableResolver::TYPES[$m[2]] ?? null;
            $modele = $classe ? $classe::find((int) $m[3]) : null;
            if (!$modele || !ShareableResolver::userCanShare($auteur, $modele)) return $m[1];
            return '@['.self::titre($m[1]).']('.$m[2].':'.$m[3].')';
        }, trim($texte));
    }

    /**
     * Ancienne syntaxe `@_module&@_section&@_titre suite du texte` : le titre s'arrête où l'on veut,
     * on essaie donc du plus long au plus court jusqu'à trouver le contenu (les mots restants sont gardés).
     */
    public static function convertirAncienne(string $texte, ?User $lecteur): string
    {
        if (!$lecteur || !str_contains($texte, '@_')) return $texte;
        for ($i = 0; $i < 10 && preg_match(ShareableResolver::INLINE_PATTERN, $texte, $m, PREG_OFFSET_CAPTURE); $i++) {
            [$entier, $pos] = $m[0];
            $mots = preg_split('/\s+/u', trim($m[3][0]));
            $remplacement = trim($m[3][0]);
            for ($n = count($mots); $n >= 1; $n--) {
                $essai = '@_'.$m[1][0].'&@_'.$m[2][0].'&@_'.implode(' ', array_slice($mots, 0, $n));
                if ($trouve = ShareableResolver::parseInlineShare($essai, $lecteur)) {
                    $f = ShareableResolver::normalize(ShareableResolver::TYPES[$trouve['type']]::find($trouve['id']));
                    $reste = implode(' ', array_slice($mots, $n));
                    $remplacement = '@['.self::titre($f['title']).']('.$trouve['type'].':'.$trouve['id'].')'.($reste !== '' ? ' '.$reste : '');
                    break;
                }
            }
            $texte = substr($texte, 0, $pos).$remplacement.substr($texte, $pos + strlen($entier));
        }
        return $texte;
    }

    /** Première mention du texte : [type court, id] (carte d'aperçu sous le message), ou null. */
    public static function premiere(?string $texte): ?array
    {
        return $texte && preg_match(self::MOTIF, $texte, $m) ? [$m[2], (int) $m[3]] : null;
    }

    /** Texte brut lisible (aperçus, notifications) : chaque mention réduite à son titre. */
    public static function texte(?string $texte): string
    {
        return (string) preg_replace(self::MOTIF, '$1', (string) $texte);
    }

    /** HTML sûr d'un texte : échappé, retours à la ligne conservés, mentions en liens cliquables. */
    public static function html(?string $texte): string
    {
        if ($texte === null || $texte === '') return '';
        // Anciens messages en syntaxe `@_…&@_…&@_…` : résolus pour le lecteur
        $texte = self::convertirAncienne($texte, auth()->user());

        // Contenus mentionnés : chargés en une requête par type
        preg_match_all(self::MOTIF, $texte, $toutes, PREG_SET_ORDER);
        $fiches = [];
        foreach (collect($toutes)->groupBy(2) as $type => $liste) {
            $classe = ShareableResolver::TYPES[$type] ?? null;
            if (!$classe) continue;
            foreach ($classe::whereKey($liste->pluck(3)->unique()->all())->get() as $modele) {
                $fiches[$type.':'.$modele->getKey()] = ShareableResolver::normalize($modele);
            }
        }

        $morceaux = preg_split(self::MOTIF, $texte, -1, PREG_SPLIT_DELIM_CAPTURE);
        $html = '';
        for ($i = 0; $i < count($morceaux); $i++) {
            if ($i % 4 === 0) { $html .= nl2br(e($morceaux[$i]), false); continue; }
            [$titre, $type, $id] = [$morceaux[$i], $morceaux[$i + 1], $morceaux[$i + 2]];
            $i += 2;
            $f = $fiches[$type.':'.$id] ?? null;
            $html .= $f && $f['url']
                ? '<a href="'.e($f['url']).'" class="mention-erp" target="_blank" rel="noopener" title="'.e($f['label']).'"><i class="fas '.e($f['icon']).'"></i>'.e($titre).'</a>'
                : '<span class="mention-erp mention-erp-absente" title="Contenu indisponible">'.e($titre).'</span>';
        }
        return $html;
    }

    private static function titre(string $t): string
    {
        return mb_substr(trim(str_replace(['[', ']', "\n", "\r"], ['(', ')', ' ', ' '], $t)), 0, 150);
    }
}
