<?php

namespace App\Enums;

/**
 * Owner ("Pemilik") manages the staff accounts and the sensitive settings; admin ("Staf") runs the
 * day-to-day work in the panel; guest is a registered visitor without panel access.
 */
enum UserRole: string
{
    case Owner = 'owner';
    case Admin = 'admin';
    case Guest = 'guest';

    public function label(): string
    {
        return match ($this) {
            self::Owner => 'Pemilik',
            self::Admin => 'Staf',
            self::Guest => 'Pengunjung',
        };
    }

    /**
     * The roles that can sign in to the admin panel.
     *
     * @return list<self>
     */
    public static function panelRoles(): array
    {
        return [self::Owner, self::Admin];
    }
}
