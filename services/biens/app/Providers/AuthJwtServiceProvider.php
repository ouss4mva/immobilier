<?php

namespace App\Providers;

use App\Services\VerificationJwtService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\ServiceProvider;

/**
 * Rôle : branche la vérification JWT sur l'authentification Laravel (guard « jwt »).
 * Ticket Jira : IMMO-16
 */
class AuthJwtServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(VerificationJwtService::class, fn () => new VerificationJwtService(
            config('jwt.cle_publique'),
            (int) config('jwt.marge_secondes'),
        ));
    }

    public function boot(): void
    {
        Auth::viaRequest('jwt', fn (Request $request) => $this->app
            ->make(VerificationJwtService::class)
            ->utilisateurDepuisJeton($request->bearerToken()));
    }
}
