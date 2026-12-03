<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * The admin panel is Indonesian only. Livewire updates pass through the "web" group, which applies
 * the language a visitor picked on the public site; this puts the panel back to Indonesian.
 */
class SetAdminLocale
{
    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        app()->setLocale((string) config('siwapas.default_locale'));

        return $next($request);
    }
}
