<?php

namespace App\Http\Controllers\Social;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\Engagement;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** Réseau social : les plus actifs du mois (classement, badges, gifts). */
class ClassementController extends Controller
{
    public function index(Request $request)
    {
        // « Les plus actifs » = le challenge quand il y en a un (classement plafonné, prix, missions)
        if (\App\Models\Challenge\Challenge::affiche()) return redirect()->route('challenge.index', $request->only('mois'));

        // Badges du mois écoulé : attribués à la première consultation (aucune tâche planifiée nécessaire)
        Engagement::attribuerBadges(now()->subMonthNoOverflow()->format('Y-m'));

        [$debut, $fin, $periode] = Engagement::mois($request->query('mois'));
        if ($debut->isFuture()) [$debut, $fin, $periode] = Engagement::mois();
        $classement = Engagement::classement($debut, $fin);
        $taille = (int) config('engagement.classement_taille', 10);
        $top = $classement->take($taille);
        $users = User::query()->withoutGlobalScopes()->whereIn('id', $top->pluck('user_id')->push($request->user()->id))
            ->get(['id', 'name', 'prenoms', 'poste', 'profile_photo_path', 'photo_statut'])->keyBy('id');
        $recompenses = DB::table('recompenses')->where('periode', $periode)->orderByRaw("type = 'gift' desc")->orderBy('id')->get()->groupBy('user_id');
        $gifts = DB::table('recompenses as r')->join('users as u', 'u.id', '=', 'r.user_id')->where('r.type', 'gift')->where('r.periode', $periode)
            ->orderByDesc('r.created_at')->get(['r.*', 'u.name', 'u.prenoms']);
        $moi = Engagement::position($classement, $request->user()->id);
        $mois = collect(range(0, 5))->map(fn($i) => now()->startOfMonth()->subMonthsNoOverflow($i)->format('Y-m'));

        return view('social.classement', compact('top', 'users', 'recompenses', 'gifts', 'moi', 'periode', 'mois', 'classement'));
    }
}
