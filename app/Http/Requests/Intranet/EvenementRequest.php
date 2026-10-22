<?php

namespace App\Http\Requests\Intranet;

use Illuminate\Foundation\Http\FormRequest;

class EvenementRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth()->check();
    }

    public function rules(): array
    {
        return [
            'titre'             => ['required', 'string', 'max:255'],
            'extrait'           => ['nullable', 'string', 'max:500'],
            'description'       => ['nullable', 'string'],
            'type_evenement_id' => ['required', 'exists:intranet_type_evenements,id'],
            'date_debut'        => ['required', 'date'],
            'date_fin'          => ['required', 'date', 'after_or_equal:date_debut'],
            'journee_entiere'   => ['nullable', 'boolean'],
            'lieu'              => ['nullable', 'string', 'max:255'],
            // Interne : bureau privé (nommé) ou salle des Moyens généraux ; externe : adresse ou visio
            'portee'            => ['required', 'in:interne,externe'],
            'lieu_type'         => ['nullable', 'required_if:portee,interne', 'in:bureau,salle'],
            'salle_id'          => ['nullable', 'required_if:lieu_type,salle', 'integer', 'exists:mg_salles,id'],
            'lieu_url'          => ['nullable', 'string', 'max:500'],
            'est_visio'         => ['nullable', 'boolean'],
            'lien_visio'        => ['nullable', 'string', 'max:500'],
            'capacite_max'      => ['nullable', 'integer', 'min:1', 'max:9999'],
            'inscription_requise' => ['nullable', 'boolean'],
            'rappel_minutes'    => ['nullable', 'integer', 'min:0'],
            'couleur'           => ['nullable', 'string', 'max:20'],
            'statut'            => ['nullable', 'in:prevu,tenu,reporte,annule'],   // suivi : voir EvenementController::suivi
            'recurrence'        => ['nullable', 'in:aucune,quotidienne,hebdomadaire,mensuelle,annuelle'],
            'recurrence_jusqu_au' => ['nullable', 'date', 'after:date_debut'],

            'media_principal'   => ['nullable', ...\App\Support\Fichiers::regles(['image', 'video', 'pdf'], 51200)],
            'pieces_jointes'    => ['nullable', 'array'],
            'pieces_jointes.*'  => [...\App\Support\Fichiers::regles('ged', 51200)],

            'visibilite'         => ['nullable', 'in:public,prive,brouillon'],
            'likes_actifs'       => ['nullable', 'boolean'],
            'commentaires_actifs'=> ['nullable', 'boolean'],
            'publie_le'          => ['nullable', 'date'],
            'expire_le'          => ['nullable', 'date'],

            'cibles_users'    => ['nullable', 'array'],
            'cibles_users.*'  => ['integer', 'exists:users,id'],
            'cibles_groupes'  => ['nullable', 'array'],
            'cibles_groupes.*'=> ['integer', 'exists:intranet_groupes,id'],

            'participants'    => ['nullable', 'array'],
            'participants.*'  => ['integer', 'exists:users,id'],

            'invites_externes'   => ['nullable', 'array'],
            'invites_externes.*' => ['email:rfc'],
        ];
    }

    public function messages(): array
    {
        return [
            'titre.required'             => 'Le titre est obligatoire.',
            'type_evenement_id.required' => 'Choisissez un type d\'événement.',
            'date_debut.required'        => 'La date de début est obligatoire.',
            'date_fin.required'          => 'La date de fin est obligatoire.',
            'date_fin.after_or_equal'    => 'La date de fin doit être ≥ à la date de début.',
            'portee.required'            => 'Indiquez si l\'événement est interne ou externe.',
            'lieu_type.required_if'      => 'Événement interne : indiquez s\'il se tient dans un bureau ou dans une salle des Moyens généraux.',
            'salle_id.required_if'       => 'Choisissez une salle disponible.',
        ];
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($v) {
            $lieu = trim((string) $this->input('lieu'));
            if ($this->input('lieu_type') === 'bureau' && $lieu === '') {
                $v->errors()->add('lieu', 'Indiquez le bureau (ex. bureau du Directeur général).');
            }
            if ($this->input('portee') === 'externe' && $lieu === '' && !$this->boolean('est_visio')) {
                $v->errors()->add('lieu', 'Événement externe : indiquez l\'adresse, ou cochez la visioconférence.');
            }
        });
    }

    protected function prepareForValidation(): void
    {
        // Cohérence : pas de type de lieu pour un événement externe, pas de salle hors « salle »
        $portee = $this->input('portee', 'interne');
        $lieuType = $portee === 'interne' ? $this->input('lieu_type') : null;
        $this->merge([
            'portee'    => $portee,
            'lieu_type' => $lieuType ?: null,
            'salle_id'  => $lieuType === 'salle' ? $this->input('salle_id') : null,
        ]);
        $this->merge([
            'journee_entiere'     => $this->boolean('journee_entiere'),
            'est_visio'           => $this->boolean('est_visio'),
            'inscription_requise' => $this->boolean('inscription_requise'),
            'likes_actifs'        => $this->boolean('likes_actifs'),
            'commentaires_actifs' => $this->boolean('commentaires_actifs'),
        ]);
    }
}
