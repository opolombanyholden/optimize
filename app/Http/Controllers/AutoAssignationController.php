<?php

namespace App\Http\Controllers;

use App\Support\AutoAssignation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AutoAssignationController extends Controller
{
    public function store(Request $request, string $type, int $id)
    {
        abort_unless(isset(AutoAssignation::TYPES[$type]), 404);
        $u = $request->user();
        return DB::transaction(function () use ($type, $id, $u) {
            $m = AutoAssignation::TYPES[$type][0]::query()->lockForUpdate()->findOrFail($id);
            abort_unless((int) $m->created_by === $u->id, 403, 'Seul l\'auteur peut s\'assigner ce contenu.');
            if (!AutoAssignation::possible($u, $m)) return back()->with('error', 'Vous êtes déjà assigné, une autre personne est désignée, ou ce contenu n\'est plus modifiable.');
            AutoAssignation::assigner($u, $m);
            return back()->with('success', 'C\'est fait : vous êtes assigné à ce contenu.');
        });
    }
}
