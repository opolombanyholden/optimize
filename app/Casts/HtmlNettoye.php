<?php

namespace App\Casts;

use App\Support\HtmlSur;
use Illuminate\Contracts\Database\Eloquent\CastsAttributes;
use Illuminate\Database\Eloquent\Model;

/**
 * Texte riche (éditeur) nettoyé à l'enregistrement : il est ensuite affiché tel quel ({!! !!})
 * sans risque de script. Voir App\Support\HtmlSur::contenu().
 */
class HtmlNettoye implements CastsAttributes
{
    public function get(Model $model, string $key, mixed $value, array $attributes): mixed
    {
        return $value;
    }

    public function set(Model $model, string $key, mixed $value, array $attributes): mixed
    {
        return $value === null ? null : HtmlSur::contenu((string) $value);
    }
}
