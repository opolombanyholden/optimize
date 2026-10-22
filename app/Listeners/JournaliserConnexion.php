<?php

namespace App\Listeners;

use Illuminate\Auth\Events\Login;
use Illuminate\Support\Facades\DB;

/** Journal des connexions (statistiques d'utilisation de la plateforme). */
class JournaliserConnexion
{
    public function handle(Login $e): void
    {
        try {
            DB::table('journal_connexions')->insert([
                'user_id' => $e->user->getAuthIdentifier(),
                'ip' => request()->ip(),
                'appareil' => \App\Http\Controllers\PushController::appareil((string) request()->userAgent()),
                'created_at' => now(),
            ]);
        } catch (\Throwable) {}
    }
}
