<?php

namespace App\Enums;

enum SecurityEvent: string
{
    case LoginSucceeded = 'login';
    case LoginFailed = 'login_failed';
    case Logout = 'logout';
    case SessionExpired = 'session_expired';
    case PasswordReset = 'password_reset';
    case TwoFactorEnabled = 'two_factor_enabled';
    case TwoFactorDisabled = 'two_factor_disabled';
    case AccountCreated = 'account_created';
    case AccountUpdated = 'account_updated';
    case RoleChanged = 'role_changed';
    case PasswordChanged = 'password_changed';
    case AccountDeactivated = 'account_deactivated';
    case AccountActivated = 'account_activated';
    case AccountDeleted = 'account_deleted';

    public function label(): string
    {
        return match ($this) {
            self::LoginSucceeded => 'Login berhasil',
            self::LoginFailed => 'Login gagal',
            self::Logout => 'Logout',
            self::SessionExpired => 'Sesi berakhir (tidak aktif)',
            self::PasswordReset => 'Kata sandi direset',
            self::TwoFactorEnabled => 'Verifikasi 2 langkah diaktifkan',
            self::TwoFactorDisabled => 'Verifikasi 2 langkah dimatikan',
            self::AccountCreated => 'Akun dibuat',
            self::AccountUpdated => 'Akun diubah',
            self::RoleChanged => 'Peran diubah',
            self::PasswordChanged => 'Kata sandi diganti oleh pemilik',
            self::AccountDeactivated => 'Akun dinonaktifkan',
            self::AccountActivated => 'Akun diaktifkan',
            self::AccountDeleted => 'Akun dihapus',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::LoginSucceeded, self::AccountActivated, self::TwoFactorEnabled => 'success',
            self::LoginFailed, self::AccountDeleted, self::AccountDeactivated, self::TwoFactorDisabled => 'danger',
            self::RoleChanged, self::PasswordChanged, self::PasswordReset, self::SessionExpired => 'warning',
            default => 'gray',
        };
    }
}
