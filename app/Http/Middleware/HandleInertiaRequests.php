<?php

namespace App\Http\Middleware;

use App\Domain\Content\Models\SiteSetting;
use App\Domain\Content\Services\SiteContact;
use App\Domain\Content\Services\SiteSettings;
use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    private const AUTH_ROUTES = ['login', 'register', 'password.request', 'password.reset', 'password.confirm', 'verification.notice', 'two-factor.login'];

    /**
     * The root template that's loaded on the first page visit.
     *
     * @see https://inertiajs.com/server-side-setup#root-template
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determines the current asset version.
     *
     * @see https://inertiajs.com/asset-versioning
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @see https://inertiajs.com/shared-data
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        return [
            ...parent::share($request),
            'name' => config('app.name'),
            'siteName' => config('siwapas.site_name'),
            'locale' => app()->getLocale(),
            'auth' => [
                'user' => $request->user(),
            ],
            'site' => [
                'contact' => fn (): array => app(SiteContact::class)->get(),
            ],
            // The photo beside the sign-in forms; only looked up on those pages.
            'authImage' => fn (): ?string => $request->routeIs(...self::AUTH_ROUTES)
                ? rescue(fn (): ?string => app(SiteSettings::class)->imageUrl(SiteSetting::HERO_IMAGE), null)
                : null,
            'sidebarOpen' => ! $request->hasCookie('sidebar_state') || $request->cookie('sidebar_state') === 'true',
        ];
    }
}
