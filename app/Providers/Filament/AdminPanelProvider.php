<?php

namespace App\Providers\Filament;

use App\Filament\Pages\BookingFormSettingsPage;
use App\Filament\Pages\Dashboard;
use App\Filament\Pages\PaymentSettingsPage;
use App\Filament\Pages\SiteSettingsPage;
use App\Filament\Support\Palette;
use App\Http\Middleware\AuthenticateAdminPanel;
use App\Http\Middleware\ExpireIdleAdminSession;
use App\Http\Middleware\SetAdminLocale;
use Filament\FontProviders\BunnyFontProvider;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Navigation\NavigationItem;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\SpatieLaravelTranslatablePlugin;
use Filament\Support\Colors\Color;
use Filament\Support\Enums\MaxWidth;
use Filament\View\PanelsRenderHook;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\HtmlString;
use Illuminate\View\Middleware\ShareErrorsFromSession;

class AdminPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->id('admin')
            ->path('admin')
            ->darkMode(false)
            ->brandName('SIWAPAS · Desa Wisata Pasirnanjung Geulis')
            ->brandLogo(fn (): string => asset('images/brand/logo-navbar.png'))
            ->brandLogoHeight('2.5rem')
            ->favicon(fn (): string => asset('favicon-32.png'))
            ->colors([
                'primary' => Palette::FOREST,
                'warning' => Palette::CLAY,
                'danger' => Palette::readable(Color::Red),
                'success' => Palette::readable(Color::Emerald),
                'info' => Palette::readable(Color::Sky),
                'gray' => Palette::INK,
            ])
            ->font('Instrument Sans', provider: BunnyFontProvider::class)
            ->maxContentWidth(MaxWidth::Full)
            ->sidebarCollapsibleOnDesktop()
            ->sidebarWidth('16rem')
            ->collapsedSidebarWidth('3.5rem')
            ->renderHook(PanelsRenderHook::HEAD_END, fn (): HtmlString => $this->themeStyles())
            ->renderHook(PanelsRenderHook::SIDEBAR_NAV_START, fn () => view('filament.sidebar-search'))
            ->renderHook(PanelsRenderHook::BODY_END, fn () => view('filament.table-pin'))
            ->renderHook(PanelsRenderHook::SIDEBAR_FOOTER, fn () => view('filament.sidebar-user'))
            ->navigationGroups(['Pesanan & Pembayaran', 'Penyewaan', 'Konten Wisata', 'Profil Desa', 'Pengaturan', 'Lihat Situs'])
            ->navigationItems([
                NavigationItem::make('Buka Beranda')
                    ->group('Lihat Situs')
                    ->icon('heroicon-o-home')
                    ->url(fn (): string => route('home'), shouldOpenInNewTab: true)
                    ->sort(1),
                NavigationItem::make('Buka Halaman Fasilitas')
                    ->group('Lihat Situs')
                    ->icon('heroicon-o-building-office')
                    ->url(fn (): string => route('facilities.index'), shouldOpenInNewTab: true)
                    ->sort(2),
                NavigationItem::make('Buka Halaman Acara')
                    ->group('Lihat Situs')
                    ->icon('heroicon-o-calendar-days')
                    ->url(fn (): string => route('events.index'), shouldOpenInNewTab: true)
                    ->sort(3),
            ])
            ->plugin(SpatieLaravelTranslatablePlugin::make()->defaultLocales(['id', 'en']))
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\\Filament\\Resources')
            ->pages([
                Dashboard::class,
                BookingFormSettingsPage::class,
                PaymentSettingsPage::class,
                SiteSettingsPage::class,
            ])
            ->discoverWidgets(in: app_path('Filament/Widgets'), for: 'App\\Filament\\Widgets')
            ->middleware([
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                AuthenticateSession::class,
                ShareErrorsFromSession::class,
                VerifyCsrfToken::class,
                SubstituteBindings::class,
                DisableBladeIconComponents::class,
                DispatchServingFilamentEvent::class,
            ])
            ->middleware([SetAdminLocale::class, ExpireIdleAdminSession::class], isPersistent: true)
            ->authMiddleware([
                AuthenticateAdminPanel::class,
            ]);
    }

    /**
     * Fraunces for headings and the village stylesheet, versioned so browsers pick up changes.
     */
    private function themeStyles(): HtmlString
    {
        $path = public_path('css/siwapas-admin.css');
        $stylesheet = asset('css/siwapas-admin.css').'?v='.filemtime($path);

        return new HtmlString(
            '<link rel="stylesheet" href="https://fonts.bunny.net/css?family=fraunces:500,600,700&display=swap">'
            .'<link rel="stylesheet" href="'.e($stylesheet).'">'
        );
    }
}
