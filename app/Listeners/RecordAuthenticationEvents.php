<?php

namespace App\Listeners;

use App\Actions\Admin\RecordSecurityEvent;
use App\Enums\SecurityEvent;
use App\Models\User;
use Illuminate\Auth\Events\Failed;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;
use Illuminate\Auth\Events\PasswordReset;
use Laravel\Fortify\Events\TwoFactorAuthenticationConfirmed;
use Laravel\Fortify\Events\TwoFactorAuthenticationDisabled;
use Laravel\Fortify\Events\TwoFactorAuthenticationFailed;

/**
 * Keeps sign-ins, failed attempts and security settings changes in the security log.
 */
class RecordAuthenticationEvents
{
    public function __construct(private RecordSecurityEvent $record) {}

    public function handleLogin(Login $event): void
    {
        $this->record->handle(SecurityEvent::LoginSucceeded, $this->user($event->user));
    }

    public function handleFailed(Failed $event): void
    {
        $email = $event->credentials['email'] ?? null;

        $this->record->handle(SecurityEvent::LoginFailed, $this->user($event->user), is_string($email) ? $email : null);
    }

    public function handleLogout(Logout $event): void
    {
        if ($user = $this->user($event->user)) {
            $this->record->handle(SecurityEvent::Logout, $user);
        }
    }

    public function handlePasswordReset(PasswordReset $event): void
    {
        $this->record->handle(SecurityEvent::PasswordReset, $this->user($event->user));
    }

    public function handleTwoFactorConfirmed(TwoFactorAuthenticationConfirmed $event): void
    {
        $this->record->handle(SecurityEvent::TwoFactorEnabled, $this->user($event->user));
    }

    public function handleTwoFactorFailed(TwoFactorAuthenticationFailed $event): void
    {
        $this->record->handle(SecurityEvent::LoginFailed, $this->user($event->user), description: 'Kode verifikasi 2 langkah salah');
    }

    public function handleTwoFactorDisabled(TwoFactorAuthenticationDisabled $event): void
    {
        $this->record->handle(SecurityEvent::TwoFactorDisabled, $this->user($event->user));
    }

    private function user(mixed $user): ?User
    {
        return $user instanceof User ? $user : null;
    }
}
