<?php

namespace App\Services\Newsletter;

use App\Models\Intranet\Annonce;
use App\Models\Intranet\Evenement;
use App\Models\Intranet\News;
use App\Models\Intranet\Ressource;
use App\Models\Intranet\WikiArticle;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/**
 * Contenus de l'intranet réutilisables dans une newsletter : recherche et fiche normalisée
 * (titre, extrait, image, date, lien), lue au moment du rendu pour rester à jour.
 */
class Contenus
{
    /** source => [modèle, colonne titre, libellé, icône, route de consultation] */
    public const SOURCES = [
        'news'      => [News::class,        'title', 'Actualité',    'fa-newspaper',      'intranet.news.show'],
        'annonce'   => [Annonce::class,     'title', 'Annonce',      'fa-bullhorn',       'intranet.annonces.show'],
        'evenement' => [Evenement::class,   'titre', 'Événement',    'fa-calendar-day',   'intranet.evenements.show'],
        'wiki'      => [WikiArticle::class, 'titre', 'Article wiki', 'fa-book-open',      'intranet.wiki.show'],
        'ressource' => [Ressource::class,   'titre', 'Document',     'fa-file-lines',     'intranet.ressources.show'],
    ];

    public static function chercher(string $source, string $q = '', int $limite = 20): array
    {
        if (!isset(self::SOURCES[$source])) return [];
        [$classe, $colTitre] = self::SOURCES[$source];
        $like = '%'.str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $q).'%';
        $requete = $classe::query()->when($q !== '', fn($b) => $b->where($colTitre, 'ilike', $like));
        // Événements : les prochains d'abord ; autres contenus : les plus récents
        $source === 'evenement'
            ? $requete->orderByRaw('CASE WHEN date_debut >= NOW() THEN 0 ELSE 1 END')->orderBy('date_debut')
            : $requete->latest();
        return $requete->limit($limite)->get()->map(fn($m) => self::normaliser($source, $m))->all();
    }

    public static function fiche(string $source, int $id): ?array
    {
        if (!isset(self::SOURCES[$source])) return null;
        $m = self::SOURCES[$source][0]::find($id);
        return $m ? self::normaliser($source, $m) : null;
    }

    private static function normaliser(string $source, Model $m): array
    {
        [, $colTitre, $libelle, $icone, $route] = self::SOURCES[$source];
        $texte = $m->extrait ?: ($m->content ?? $m->contenu ?? $m->description ?? '');
        $image = null;
        foreach (['media_principal', 'image'] as $col) {
            $chemin = $m->getAttribute($col);
            if ($chemin && ($col !== 'media_principal' || in_array($m->media_principal_type, [null, '', 'image'], true))
                && preg_match('/\.(jpe?g|png|gif|webp)$/i', $chemin)) {
                $image = ltrim($chemin, '/');
                break;
            }
        }
        $date = $source === 'evenement' ? $m->date_debut : $m->created_at;
        return [
            'source'  => $source,
            'id'      => $m->getKey(),
            'type'    => $libelle,
            'icone'   => $icone,
            'titre'   => (string) $m->getAttribute($colTitre),
            'extrait' => Str::limit(trim(preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags((string) $texte)))), 260),
            'image'   => $image,
            'date'    => $date ? \Illuminate\Support\Carbon::parse($date)->translatedFormat($source === 'evenement' ? 'l j F Y à H\hi' : 'j F Y') : null,
            'lieu'    => $source === 'evenement' ? $m->lieu : null,
            'url'     => route($route, $m),
        ];
    }
}
