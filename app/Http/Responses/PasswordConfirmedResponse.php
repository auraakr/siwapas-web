<?php

namespace App\Http\Responses;

use Illuminate\Http\JsonResponse;
use Inertia\Inertia;
use Laravel\Fortify\Contracts\PasswordConfirmedResponse as PasswordConfirmedResponseContract;
use Laravel\Fortify\Fortify;

/**
 * After the password was confirmed the owner returns to the panel page that asked for it. That page
 * is not an Inertia page, so an Inertia request gets a full page visit instead of a modal.
 */
class PasswordConfirmedResponse implements PasswordConfirmedResponseContract
{
    public function toResponse($request)
    {
        if ($request->wantsJson()) {
            return new JsonResponse('', 201);
        }

        $url = redirect()->intended(Fortify::redirects('password-confirmation'))->getTargetUrl();

        return $request->header('X-Inertia') ? Inertia::location($url) : redirect($url);
    }
}
