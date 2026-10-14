<?php

namespace App\Http\Controllers;

use App\Http\Middleware\VerrouAncienneAdresse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class VerrouController extends Controller
{
    /** Formulaire du code d'accès : seule entrée possible, non signalée sur la page « Accès refusé ». */
    public function formulaire(Request $request)
    {
        abort_unless(VerrouAncienneAdresse::estVerrouille($request), 404);
        return response()->view('verrou.ferme', ['motif' => 'formulaire'], 403)
            ->header('X-Robots-Tag', 'noindex, nofollow')->header('Cache-Control', 'no-store');
    }

    public function deverrouiller(Request $request)
    {
        abort_unless(VerrouAncienneAdresse::estVerrouille($request), 404);
        $request->validate(['code' => 'required|string|max:200']);

        if (!VerrouAncienneAdresse::codeCorrect($request->input('code'))) {
            Log::warning('Verrou : code d\'accès erroné', ['ip' => $request->ip(), 'hote' => $request->getHost()]);
            return redirect()->route('verrou.formulaire')->withErrors(['code' => 'Code d\'accès incorrect.']);
        }

        return redirect('/')->withCookie(cookie(
            VerrouAncienneAdresse::COOKIE, VerrouAncienneAdresse::jeton(), config('verrou.duree'),
            secure: $request->isSecure(), httpOnly: true, sameSite: 'lax'
        ));
    }
}
