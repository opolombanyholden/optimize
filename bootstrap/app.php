<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Partage depuis le téléphone quand le service worker n'est pas encore actif : simple redirection, aucune donnée traitée
        $middleware->validateCsrfTokens(except: ['partager']);
        // Mots de passe des comptes mail : envoyés tels quels au serveur (une espace au début ou à la fin compte)
        $middleware->trimStrings(except: ['mot_de_passe']);
        $middleware->alias([
            'role' => \Spatie\Permission\Middleware\RoleMiddleware::class,
            // Accepte aussi les droits « propres » (action:entite:propre), voir PermissionOuPropre
            'permission' => \App\Http\Middleware\PermissionOuPropre::class,
            // Droit sur l'ensemble, la version « propre » ne suffit pas
            'global' => \App\Http\Middleware\DroitGlobal::class,
            'role_or_permission' => \Spatie\Permission\Middleware\RoleOrPermissionMiddleware::class,
            'password.current' => \App\Http\Middleware\EnsurePasswordIsCurrent::class,
        ]);
        // Anciennes adresses verrouillées (config/verrou.php) — avant tout le reste
        $middleware->appendToGroup('web', \App\Http\Middleware\VerrouAncienneAdresse::class);
        $middleware->append(\App\Http\Middleware\VerrouAncienneAdresseApi::class);
        // Force le changement de mot de passe sur toutes les requêtes web authentifiées
        $middleware->appendToGroup('web', \App\Http\Middleware\EnsurePasswordIsCurrent::class);
        // Profil incomplet : « Mon profil » s'ouvre à la première page de la session
        $middleware->appendToGroup('web', \App\Http\Middleware\RappelProfil::class);
        // Présence en ligne pour la messagerie instantanée
        $middleware->appendToGroup('web', \App\Http\Middleware\TouchLastSeen::class);
        // « Groupes ciblés » : entités de l'organigramme (« entite:id ») mises à part avant la validation
        $middleware->appendToGroup('web', \App\Http\Middleware\CiblesEntites::class);
        // Tout fichier envoyé est contrôlé (code, script, exécutable refusés), quel que soit le formulaire
        $middleware->appendToGroup('web', \App\Http\Middleware\FichiersSurs::class);
        // Activité du jour (pages, minutes actives) pour le classement et les statistiques d'utilisation
        $middleware->appendToGroup('web', \App\Http\Middleware\SuiviActivite::class);
        $middleware->appendToGroup('api', \App\Http\Middleware\FichiersSurs::class);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->dontFlash(['pin', 'pin_confirmation']);
        // Page expirée (419, jeton CSRF périmé) : pas de page d'erreur, retour au formulaire avec un message
        $exceptions->render(function (\Symfony\Component\HttpKernel\Exception\HttpExceptionInterface $e, \Illuminate\Http\Request $request) {
            if ($e->getStatusCode() !== 419 || $request->expectsJson()) return null;
            if ($request->routeIs('logout') || $request->is('logout')) {
                // Déconnexion demandée depuis une page restée ouverte : on l'exécute si elle vient bien d'OptimiZe
                $origine = $request->headers->get('origin') ?: $request->headers->get('referer');
                if ($origine && parse_url($origine, PHP_URL_HOST) === $request->getHost()) {
                    \Illuminate\Support\Facades\Auth::guard('web')->logout();
                    $request->session()->invalidate();
                    $request->session()->regenerateToken();
                }
                return redirect()->route('login');
            }
            $saisie = $request->except(['_token', '_method', 'password', 'password_confirmation', 'current_password', 'pin', 'pin_confirmation']);
            if ($request->routeIs('login') || $request->is('login')) {
                return redirect()->route('login')->withInput($saisie)
                    ->withErrors(['session' => 'La page de connexion avait expiré. Merci de vous reconnecter.']);
            }
            return redirect()->back(fallback: route('home'))->withInput($saisie)
                ->withErrors(['session' => 'La page avait expiré : vos saisies sont conservées, merci de renvoyer le formulaire.']);
        });
    })->create();
