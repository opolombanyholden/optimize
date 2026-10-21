<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\SystemeConfig;
use Illuminate\Http\Request;

/**
 * Paramétrage global du système — key/value en 5 catégories.
 * Marque, Localisation, Sécurité, Notifications, Général.
 */
class ConfigController extends Controller
{
    public function index()
    {
        $configs = SystemeConfig::orderBy('categorie')->orderBy('ordre')->orderBy('libelle')->get()->groupBy('categorie');

        $categoriesLabels = [
            'marque'        => ['label' => 'Marque & identité', 'icon' => 'fa-palette',  'color' => '#0A66C2'],
            'localisation'  => ['label' => 'Localisation',      'icon' => 'fa-globe',    'color' => '#059669'],
            'securite'      => ['label' => 'Sécurité',          'icon' => 'fa-shield-halved', 'color' => '#DC2626'],
            'notifications' => ['label' => 'Notifications',     'icon' => 'fa-bell',     'color' => '#D97706'],
            'general'       => ['label' => 'Général',           'icon' => 'fa-sliders',  'color' => '#64748B'],
        ];

        $iconeChargee = \App\Services\IconeApplication::existe();
        return view('admin.config.index', compact('configs', 'categoriesLabels', 'iconeChargee'));
    }

    /** Icône de l'application : une image carrée, toutes les tailles sont générées. */
    public function icone(Request $request)
    {
        $request->validate(['icone' => ['required', ...\App\Support\Fichiers::regles(['image'], 10240)]], [
            'icone.required' => 'Choisissez une image.',
            'icone.mimes'    => "L'icône doit être une image PNG, JPG ou WebP.",
        ]);
        try {
            \App\Services\IconeApplication::generer($request->file('icone'));
        } catch (\RuntimeException $e) {
            return back()->withErrors(['icone' => $e->getMessage()]);
        }
        activity('configuration')->causedBy($request->user())->log("Icône de l'application remplacée");
        return back()->with('success', "Icône de l'application mise à jour. Rechargez la page (Cmd+Maj+R) ; sur téléphone, l'icône de l'application installée se met à jour dans la journée.");
    }

    public function supprimerIcone(Request $request)
    {
        \App\Services\IconeApplication::supprimer();
        activity('configuration')->causedBy($request->user())->log("Icône de l'application : retour à l'icône par défaut");
        return back()->with('success', "L'icône par défaut est rétablie.");
    }

    public function update(Request $request)
    {
        $data = $request->validate([
            'valeurs' => 'required|array',
        ]);

        $count = 0;
        foreach ($data['valeurs'] as $cle => $valeur) {
            $config = SystemeConfig::where('cle', $cle)->where('editable', true)->first();
            if (!$config) continue;

            // Normalisation par type
            $v = match ($config->type) {
                'bool' => in_array($valeur, ['1', 'on', true, 'true'], true) ? '1' : '0',
                'int'  => is_numeric($valeur) ? (string) (int) $valeur : null,
                'json' => is_array($valeur) ? json_encode($valeur) : (is_string($valeur) ? $valeur : null),
                default => is_scalar($valeur) ? (string) $valeur : null,
            };

            if ($config->valeur !== $v) {
                $config->update(['valeur' => $v]);
                $count++;
            }
        }

        // Bool désactivés : les checkboxes non-cochées ne sont pas envoyées
        SystemeConfig::where('type', 'bool')
            ->where('editable', true)
            ->whereNotIn('cle', array_keys($data['valeurs']))
            ->get()
            ->each(function ($c) use (&$count) {
                if ($c->valeur !== '0') { $c->update(['valeur' => '0']); $count++; }
            });

        return back()->with('success', "$count paramètre(s) mis à jour.");
    }
}
