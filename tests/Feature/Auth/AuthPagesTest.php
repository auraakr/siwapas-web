<?php

use App\Domain\Content\Models\SiteSetting;
use App\Domain\Content\Services\SiteSettings;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

describe('messages', function () {
    it('explains wrong credentials in Indonesian', function () {
        $user = User::factory()->create();

        $this->post(route('login.store'), ['email' => $user->email, 'password' => 'salah-sekali'])
            ->assertSessionHasErrors(['email' => 'Email atau kata sandi tidak cocok. Periksa lagi lalu coba kembali.']);
    });

    it('names each missing field in Indonesian', function () {
        $this->post(route('login.store'), [])
            ->assertSessionHasErrors([
                'email' => 'Alamat email wajib diisi.',
                'password' => 'Kata sandi wajib diisi.',
            ]);
    });

    it('answers in English after the visitor switched language', function () {
        $this->withSession(['locale' => 'en'])
            ->post(route('login.store'), [])
            ->assertSessionHasErrors(['email' => 'The email field is required.']);
    });

    it('reports an unknown reset address in Indonesian', function () {
        $this->post(route('password.email'), ['email' => 'tidak-ada@contoh.test'])
            ->assertSessionHasErrors(['email' => 'Kami tidak menemukan akun dengan alamat email itu.']);
    });

    it('confirms the reset link was sent in Indonesian', function () {
        $user = User::factory()->create();

        $this->post(route('password.email'), ['email' => $user->email])
            ->assertSessionHas('status', trans('passwords.sent'));

        expect(trans(Password::RESET_LINK_SENT))->toBe('Tautan atur ulang kata sandi sudah dikirim ke email kamu.');
    });

    it('explains a wrong two-factor code in Indonesian', function () {
        $user = User::factory()->withTwoFactor()->create();
        // The factory's placeholder secret is too short for a real code check.
        $user->forceFill(['two_factor_secret' => encrypt('JBSWY3DPEHPK3PXPJBSWY3DPEHPK3PXP')])->save();
        $this->post(route('login.store'), ['email' => $user->email, 'password' => 'password']);

        $this->post(route('two-factor.login.store'), ['code' => '000000'])
            ->assertSessionHasErrors(['code' => 'Kode autentikasi salah atau sudah kedaluwarsa.']);
    });
});

describe('visual panel photo', function () {
    beforeEach(function () {
        Storage::fake('public');
        app(SiteSettings::class)->imagesRecord()
            ->addMedia(UploadedFile::fake()->image('hero.jpg'))
            ->toMediaCollection(SiteSetting::HERO_IMAGE);
    });

    it('sends the hero photo from Pengaturan Situs to the auth pages', function (string $route) {
        $this->get(route($route))
            ->assertInertia(fn (Assert $page) => $page
                ->where('authImage', fn (?string $url): bool => str_contains((string) $url, 'hero.jpg')));
    })->with(['login', 'register', 'password.request']);

    it('does not look it up on other pages', function () {
        $this->get(route('facilities.index'))
            ->assertInertia(fn (Assert $page) => $page->where('authImage', null));
    });
});

it('sends no photo while none is uploaded, so the gradient shows', function () {
    $this->get(route('login'))->assertInertia(fn (Assert $page) => $page->where('authImage', null));
});
