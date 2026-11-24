<?php

namespace App\Http\Requests\Intranet;

use Illuminate\Foundation\Http\FormRequest;

class TacheRequest extends FormRequest
{
    public function authorize(): bool { return auth()->check(); }

    public function rules(): array
    {
        return [
            'titre'           => ['required', 'string', 'max:255'],
            'description'     => ['nullable', 'string'],
            'resume'          => ['nullable', 'string', 'max:500'],
            'besoins'         => ['nullable', 'string'],
            'projet_id'       => ['nullable', 'exists:intranet_projets,id'],
            'phase_id'        => ['nullable', 'exists:intranet_projet_phases,id'],
            'jalon_id'        => ['nullable', 'exists:intranet_jalons,id'],
            'commission_id'   => ['nullable', \Illuminate\Validation\Rule::exists('intranet_projet_commissions', 'id')->where('projet_id', (int) $this->input('projet_id'))],
            'priorite_id'     => ['nullable', 'exists:intranet_priorites,id'],
            'statut_id'       => ['nullable', 'exists:intranet_statuts,id'],
            'responsable_id'  => ['nullable', 'exists:users,id'],
            'date_debut'      => ['nullable', 'date'],
            'date_fin'        => ['nullable', 'date', 'after_or_equal:date_debut'],
            'avancement'      => ['nullable', 'integer', 'min:0', 'max:100'],
            'est_jalon'       => ['nullable', 'boolean'],
            'cout_execution'  => ['nullable', 'numeric', 'min:0'],
            'devise_cout'     => ['nullable', 'string', 'max:10'],
            'ponderation'     => ['nullable', 'required_with:projet_id,phase_id,jalon_id', 'numeric', 'gt:0', 'max:100'],

            'assignes'           => ['nullable', 'array'],
            'assignes.*'         => ['integer', 'exists:users,id'],
            'valideurs_users'    => ['nullable', 'array'],
            'valideurs_users.*'  => ['integer', 'exists:users,id'],
            'valideurs_groupes'  => ['nullable', 'array'],
            'valideurs_groupes.*'=> ['integer', 'exists:intranet_groupes,id'],

            'media_principal'    => ['nullable', ...\App\Support\Fichiers::regles(['image', 'video', 'document'], 51200)],
            'pieces_jointes'     => ['nullable', 'array'],
            'pieces_jointes.*'   => [...\App\Support\Fichiers::regles('ged', 51200)],
            'justificatifs'      => ['nullable', 'array'],
            'justificatifs.*'    => [...\App\Support\Fichiers::regles('piece', 51200)],

            'visibilite'         => ['nullable', 'in:public,prive,brouillon'],
            'likes_actifs'       => ['nullable', 'boolean'],
            'commentaires_actifs'=> ['nullable', 'boolean'],
            'cibles_users'       => ['nullable', 'array'],
            'cibles_users.*'     => ['integer', 'exists:users,id'],
            'cibles_groupes'     => ['nullable', 'array'],
            'cibles_groupes.*'   => ['integer', 'exists:intranet_groupes,id'],
        ];
    }

    public function messages(): array
    {
        return ['commission_id.exists' => 'La commission ne fait pas partie de ce projet.'] + array_fill_keys(['ponderation.required_with', 'ponderation.gt', 'ponderation.max'], \App\Models\Intranet\Tache::MESSAGE_PONDERATION);
    }

    protected function prepareForValidation(): void
    {
        // Hors projet, la pondération est sans objet
        if (!$this->filled('projet_id') && !$this->filled('phase_id') && !$this->filled('jalon_id')) $this->merge(['ponderation' => null]);
        $this->merge([
            'est_jalon'           => $this->boolean('est_jalon'),
            'likes_actifs'        => $this->boolean('likes_actifs'),
            'commentaires_actifs' => $this->boolean('commentaires_actifs'),
        ]);
    }
}
