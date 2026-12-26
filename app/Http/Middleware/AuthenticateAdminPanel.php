<?php

namespace App\Http\Middleware;

use Closure;
use Filament\Http\Middleware\Authenticate;

/**
 * The admin panel shares the site login instead of providing its own login page. A switched off
 * account is signed out here before Filament would answer with a plain 403.
 */
class AuthenticateAdminPanel extends Authenticate
{
    public function handle($request, Closure $next, ...$guards)
    {
        return app(EnsureAccountIsActive::class)->handle(
            $request,
            fn ($request) => parent::handle($request, $next, ...$guards),
        );
    }

    protected function redirectTo($request): ?string
    {
        return route('login');
    }
}
