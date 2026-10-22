<?php

namespace App\Http\Requests\Intranet;

use Illuminate\Foundation\Http\FormRequest;

class RapportRequest extends FormRequest
{
    public function authorize(): bool { return auth()->check(); }

    public function rules(): array
    {
        return [
            'titre'        => ['required', 'string', 'max:255'],
            'extrait'      => ['nullable', 'string', 'max:500'],
            'type'         => ['required', 'in:'.implode(',', array_keys(\App\Models\Intranet\Rapport::TYPES))],
            'reference'    => ['nullable', 'string', 'max:50'],
            'contenu'      => ['nullable', 'string'],
            'statut'       => ['nullable', 'in:brouillon,en_revision,valide,publie'],
            'date_document'=> ['nullable', 'date'],
            'evenement_id' => ['nullable', 'exists:intranet_evenements,id'],
            'mission_id'   => ['nullable', 'exists:missions,id'],
            'actions'                  => ['nullable', 'array', 'max:50'],
            'actions.*.libelle'        => ['nullable', 'string', 'max:255'],
            'actions.*.responsable_id' => ['nullable', 'integer', 'exists:users,id'],
            'actions.*.echeance'       => ['nullable', 'date'],
            'actions.*.tache_id'       => ['nullable', 'integer'],
            'projet_id'    => ['nullable', 'exists:intranet_projets,id'],
            'phase_id'     => ['nullable', 'exists:intranet_projet_phases,id'],
            'tache_id'     => ['nullable', 'exists:intranet_taches,id'],
            'activite_id'  => ['nullable', 'exists:intranet_activites,id'],
            'valideur_id'  => ['nullable', 'exists:users,id'],
            'tags'         => ['nullable', 'string'],
            'participants' => ['nullable', 'array'],
            'participants.*' => ['integer', 'exists:users,id'],

            'media_principal'  => ['nullable', ...\App\Support\Fichiers::regles(['image', 'document'], 51200)],
            'pieces_jointes'   => ['nullable', 'array'],
            'pieces_jointes.*' => [...\App\Support\Fichiers::regles('ged', 51200)],

            'visibilite'         => ['nullable', 'in:public,prive,brouillon'],
            'likes_actifs'       => ['nullable', 'boolean'],
            'commentaires_actifs'=> ['nullable', 'boolean'],
            'cibles_users'       => ['nullable', 'array'],
            'cibles_users.*'     => ['integer', 'exists:users,id'],
            'cibles_groupes'     => ['nullable', 'array'],
            'cibles_groupes.*'   => ['integer', 'exists:intranet_groupes,id'],
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'likes_actifs'        => $this->boolean('likes_actifs'),
            'commentaires_actifs' => $this->boolean('commentaires_actifs'),
        ]);
    }

    public function tagsArray(): array
    {
        $raw = $this->input('tags');
        if (! $raw) return [];
        return array_values(array_filter(array_map('trim', explode(',', $raw))));
    }
}
