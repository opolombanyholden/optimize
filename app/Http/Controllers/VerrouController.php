<?php

namespace App\Http\Controllers;

use App\Http\Middleware\VerrouAncienneAdresse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class VerrouController extends Controller
{
    public function deverrouiller(Request $request)
    {
        abort_unless(VerrouAncienneAdresse::estVerrouille($request), 404);
        $request->validate(['code' => 'required|string|max:200']);

        if (!VerrouAncienneAdresse::codeCorrect($request->input('code'))) {
            Log::warning('Verrou : code d\'accès erroné', ['ip' => $request->ip(), 'hote' => $request->getHost()]);
            return back()->withErrors(['code' => 'Code d\'accès incorrect.']);
        }

        return redirect('/')->withCookie(cookie(
            VerrouAncienneAdresse::COOKIE, VerrouAncienneAdresse::jeton(), config('verrou.duree'),
            secure: $request->isSecure(), httpOnly: true, sameSite: 'lax'
        ));
    }
}
