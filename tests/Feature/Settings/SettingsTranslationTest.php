<?php

use App\Models\User;
use Illuminate\Support\Facades\File;
use Inertia\Testing\AssertableInertia as Assert;

/*
 * The settings pages build their text in the browser, so these tests cover the dictionary and the
 * components that read it, plus the text that comes from the server.
 */

const SETTINGS_SOURCES = [
    'pages/settings/security.tsx',
    'pages/settings/profile.tsx',
    'pages/settings/appearance.tsx',
    'layouts/settings/layout.tsx',
    'components/manage-two-factor.tsx',
    'components/two-factor-recovery-codes.tsx',
    'components/two-factor-setup-modal.tsx',
    'components/manage-passkeys.tsx',
    'components/passkey-item.tsx',
    'components/passkey-register.tsx',
    'components/delete-user.tsx',
    'components/appearance-tabs.tsx',
    'components/app-sidebar.tsx',
];

it('keeps the security page behind login', function () {
    $this->get(route('security.edit'))->assertRedirect(route('login'));
});

it('gives the settings pages the language they translate into', function (string $locale) {
    $this->actingAs(User::factory()->create())
        ->withSession(['auth.password_confirmed_at' => time(), 'locale' => $locale])
        ->get(route('security.edit'))
        ->assertInertia(fn (Assert $page) => $page->component('settings/security')->where('locale', $locale));
})->with(['id', 'en']);

it('has every message the settings screens ask for, in both languages', function () {
    $keys = collect([...SETTINGS_SOURCES, 'hooks/use-two-factor-auth.ts', 'pages/dashboard.tsx'])
        ->flatMap(function (string $source): array {
            preg_match_all(
                "/'((?:security|profile|appearance|panel|common|auth)\\.[\\w.]+)'/",
                File::get(resource_path('js/'.$source)),
                $matches,
            );

            return $matches[1];
        })
        ->unique();

    expect($keys)->not->toBeEmpty()
        ->and($keys->diff(array_keys(frontendMessages('id')))->values()->all())->toBe([])
        ->and($keys->diff(array_keys(frontendMessages('en')))->values()->all())->toBe([]);
});

it('translates the security page and the side menu into Indonesian', function () {
    expect(frontendMessages('id'))
        ->toMatchArray([
            'security.title' => 'Pengaturan keamanan',
            'security.password.title' => 'Ubah kata sandi',
            'security.twoFactor.title' => 'Autentikasi dua faktor',
            'panel.security' => 'Keamanan',
            'panel.dashboard' => 'Dasbor',
        ]);
});

it('leaves no hard-coded text in the settings screens', function (string $source) {
    $code = File::get(resource_path('js/'.$source));

    // Words written straight between tags, or in an attribute a visitor reads.
    expect($code)
        ->not->toMatch('/>\s*[A-Z][a-z]+(?: [A-Za-z0-9,\'.]+)*\s*<\//')
        ->not->toMatch('/\b(title|description|placeholder|aria-label)="[A-Za-z]/');
})->with(SETTINGS_SOURCES);

it('no longer links to the starter kit from the panel', function (string $source) {
    expect(File::get(resource_path('js/'.$source)))
        ->not->toContain('laravel.com')
        ->not->toContain('github.com/laravel');
})->with(['components/app-sidebar.tsx', 'components/app-header.tsx']);

it('confirms a saved password in the language of the visitor', function (string $locale, string $message) {
    $this->actingAs(User::factory()->create())
        ->withSession(['locale' => $locale])
        ->from(route('security.edit'))
        ->put(route('user-password.update'), [
            'current_password' => 'password',
            'password' => 'new-password',
            'password_confirmation' => 'new-password',
        ])
        ->assertInertiaFlash('toast.message', $message);
})->with([
    ['id', 'Kata sandi berhasil diubah.'],
    ['en', 'Password updated.'],
]);

it('links the admin account menu to the security page', function () {
    $this->actingAs(User::factory()->admin()->create())
        ->get('/admin')
        ->assertOk()
        ->assertSee('Keamanan Akun')
        ->assertSee(route('security.edit'));
});
