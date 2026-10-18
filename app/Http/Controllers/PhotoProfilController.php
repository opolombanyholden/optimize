<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;

/** Validation des photos de profil par les RH / administrateurs (visage visible, cadrage professionnel). */
class PhotoProfilController extends Controller
{
    public const MOTIFS = [
        'Le visage n\'est pas assez visible (trop loin, de profil ou masqué).',
        'La photo est floue ou trop sombre.',
        'La photo n\'est pas professionnelle (tenue, décor, filtre, photo de groupe).',
        'Ce n\'est pas une photo de la personne (logo, dessin, paysage…).',
        'Lunettes de soleil ou couvre-chef masquant le visage.',
    ];

    public function index(Request $request)
    {
        $filtre = in_array($request->get('statut'), ['en_attente', 'validee', 'refusee'], true) ? $request->get('statut') : 'en_attente';
        $photos = User::whereNotNull('profile_photo_path')->where('photo_statut', $filtre)
            ->with('employee:id,user_id')->orderByDesc('updated_at')->paginate(24)->withQueryString();
        $compteurs = User::whereNotNull('profile_photo_path')->selectRaw('photo_statut, count(*) as n')->groupBy('photo_statut')->pluck('n', 'photo_statut');
        $sansPhoto = User::actif()->where(fn($q) => $q->whereNull('profile_photo_path')->orWhere('photo_statut', 'refusee'))->count();
        return view('profils.photos', compact('photos', 'filtre', 'compteurs', 'sansPhoto') + ['motifs' => self::MOTIFS]);
    }

    public function valider(Request $request, User $user)
    {
        abort_unless($user->profile_photo_path, 404);
        \App\Services\Profil::oublier($user);
        $user->update(['photo_statut' => 'validee', 'photo_motif' => null, 'photo_controle_par' => $request->user()->id, 'photo_controle_le' => now()]);
        return back()->with('success', 'Photo de '.trim($user->prenoms.' '.$user->name).' validée.');
    }

    public function refuser(Request $request, User $user)
    {
        abort_unless($user->profile_photo_path, 404);
        $motif = $request->validate(['motif' => 'required|string|max:255'], ['motif.required' => 'Indiquez la raison du refus : elle sera montrée au collaborateur.'])['motif'];
        \App\Services\Profil::oublier($user);
        $user->update(['photo_statut' => 'refusee', 'photo_motif' => $motif, 'photo_controle_par' => $request->user()->id, 'photo_controle_le' => now()]);
        return back()->with('success', 'Photo refusée : '.trim($user->prenoms.' '.$user->name).' sera invité(e) à en déposer une autre.');
    }
}
