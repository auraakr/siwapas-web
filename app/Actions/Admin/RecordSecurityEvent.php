<?php

namespace App\Actions\Admin;

use App\Enums\SecurityEvent;
use App\Models\SecurityLog;
use App\Models\User;
use Illuminate\Support\Str;

/**
 * Writes one row of the security log with the IP address and browser of the current request.
 * Passwords are never passed in; only the e-mail address that was typed.
 */
class RecordSecurityEvent
{
    public function handle(SecurityEvent $event, ?User $user = null, ?string $email = null, ?User $actor = null, ?string $description = null): SecurityLog
    {
        $request = request();

        return SecurityLog::query()->create([
            'event' => $event,
            'user_id' => $user?->id,
            'email' => $email ?? $user?->email,
            'actor_id' => $actor?->id,
            'description' => $description,
            'ip_address' => $request->ip(),
            'user_agent' => Str::limit((string) $request->userAgent(), 250, ''),
        ]);
    }
}
