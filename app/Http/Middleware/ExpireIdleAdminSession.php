<?php

namespace App\Http\Middleware;

use App\Actions\Admin\RecordSecurityEvent;
use App\Enums\SecurityEvent;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Signs an admin out after a period without activity (config siwapas.security.admin_idle_minutes),
 * which is stricter than the general session lifetime.
 */
class ExpireIdleAdminSession
{
    public const SESSION_KEY = 'admin_last_activity';

    public function __construct(private RecordSecurityEvent $record) {}

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user === null || ! $user->isAdmin()) {
            return $next($request);
        }

        $limit = (int) config('siwapas.security.admin_idle_minutes') * 60;
        $last = $request->session()->get(self::SESSION_KEY);

        if ($limit > 0 && is_int($last) && Carbon::now()->getTimestamp() - $last > $limit) {
            $this->record->handle(SecurityEvent::SessionExpired, $user);

            Auth::guard()->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            // A background request (Livewire) cannot show the login page; a 419 makes the panel reload.
            abort_if($request->hasHeader('X-Livewire'), 419);

            return redirect()->route('login')->with('status', 'Sesi berakhir karena tidak aktif. Silakan masuk lagi.');
        }

        $request->session()->put(self::SESSION_KEY, Carbon::now()->getTimestamp());

        return $next($request);
    }
}
