<?php

namespace App\Http\Controllers\RH;

use App\Http\Controllers\Controller;
use App\Models\Employee;
use App\Models\ExperienceProfessionnelle;
use Illuminate\Http\Request;

/** Expériences professionnelles des employés (GRH) : saisies par les RH ou déclarées par l'employé dans « Mon profil ». */
class ExperienceController extends Controller
{
    public function index(Request $request)
    {
        $experiences = ExperienceProfessionnelle::query()
            ->with(['employee', 'piecesJointes'])
            ->when($request->employee_id, fn($q, $id) => $q->where('employee_id', $id))
            ->when($request->q, fn($q, $s) => $q->where(fn($w) => $w->where('poste', 'ilike', "%$s%")->orWhere('employeur', 'ilike', "%$s%")))
            ->when($request->source === 'employe', fn($q) => $q->where('declare_par_employe', true))
            ->when($request->source === 'rh', fn($q) => $q->where('declare_par_employe', false))
            ->orderByDesc('en_cours')->orderByDesc('debut')->orderByDesc('id')
            ->paginate(20)
            ->withQueryString();

        $employees = Employee::where('statut', 1)->orderBy('noms')->get();

        return view('rh.experiences.index', compact('experiences', 'employees'));
    }

    public function create()
    {
        return view('rh.experiences.form', ['experience' => new ExperienceProfessionnelle(['statut' => 1]), 'employees' => Employee::where('statut', 1)->orderBy('noms')->get()]);
    }

    public function store(Request $request)
    {
        $e = ExperienceProfessionnelle::create($this->valider($request));
        if ($request->hasFile('preuves')) $e->attacherFichiers($request->file('preuves'), 'profils/preuves/rh');
        return redirect()->route('rh.experiences.index')->with('success', 'Expérience ajoutée.');
    }

    public function show(ExperienceProfessionnelle $experience)
    {
        return redirect()->route('rh.experiences.edit', $experience);
    }

    public function edit(ExperienceProfessionnelle $experience)
    {
        $experience->load(['employee', 'piecesJointes']);
        return view('rh.experiences.form', ['experience' => $experience, 'employees' => Employee::where('statut', 1)->orWhere('id', $experience->employee_id)->orderBy('noms')->get()]);
    }

    public function update(Request $request, ExperienceProfessionnelle $experience)
    {
        $experience->update($this->valider($request));
        if ($request->hasFile('preuves')) $experience->attacherFichiers($request->file('preuves'), 'profils/preuves/rh');
        foreach ((array) $request->input('retirer_preuves', []) as $id) $experience->detacherFichier((int) $id);
        return redirect()->route('rh.experiences.index')->with('success', 'Expérience mise à jour.');
    }

    public function destroy(ExperienceProfessionnelle $experience)
    {
        $experience->delete();
        return redirect()->route('rh.experiences.index')->with('success', 'Expérience supprimée.');
    }

    private function valider(Request $request): array
    {
        $d = $request->validate([
            'employee_id' => ['required', 'exists:employees,id'],
            'poste' => 'required|string|max:200',
            'employeur' => 'required|string|max:200',
            'lieu' => 'nullable|string|max:150',
            'debut' => 'nullable|date',
            'fin' => 'nullable|date|after_or_equal:debut',
            'en_cours' => 'nullable|boolean',
            'description' => 'nullable|string|max:3000',
            'preuve_nom' => 'nullable|string|max:150', 'preuve_fonction' => 'nullable|string|max:150', 'preuve_contact' => 'nullable|string|max:150',
            'statut' => 'nullable|integer|in:0,1',
            'preuves' => 'nullable|array|max:5',
            'preuves.*' => 'file|mimes:pdf,jpg,jpeg,png,webp,doc,docx|max:10240',
            'retirer_preuves' => 'nullable|array',
        ]);
        $d['en_cours'] = $request->boolean('en_cours');
        if ($d['en_cours']) $d['fin'] = null;
        $d['statut'] = (int) ($d['statut'] ?? 1);
        return collect($d)->except(['preuves', 'retirer_preuves'])->all();
    }
}
