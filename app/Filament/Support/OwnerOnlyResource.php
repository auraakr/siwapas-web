<?php

namespace App\Filament\Support;

use Filament\Panel;

/**
 * For panel resources that only the owner ("Pemilik") may open. The owner confirms the password
 * again before entering (Laravel's password.confirm, valid for auth.password_timeout seconds).
 */
trait OwnerOnlyResource
{
    public static function canViewAny(): bool
    {
        return auth()->user()?->isOwner() === true;
    }

    /**
     * @return string|array<int, string>
     */
    public static function getRouteMiddleware(Panel $panel): string|array
    {
        return [...(array) parent::getRouteMiddleware($panel), 'password.confirm'];
    }
}
