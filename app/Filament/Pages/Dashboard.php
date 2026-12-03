<?php

namespace App\Filament\Pages;

use Filament\Pages\Dashboard as BaseDashboard;

/**
 * The panel home: greets the admin by name under the village's name.
 */
class Dashboard extends BaseDashboard
{
    protected static ?string $title = 'Dasbor';

    protected static ?string $navigationLabel = 'Dasbor';

    public function getHeading(): string
    {
        return 'Desa Wisata Pasirnanjung Geulis';
    }

    public function getSubheading(): string
    {
        $user = filament()->auth()->user();
        $name = $user ? filament()->getUserName($user) : 'Pengelola';

        return "Selamat datang, {$name}. Ini ringkasan pekerjaan hari ini.";
    }
}
