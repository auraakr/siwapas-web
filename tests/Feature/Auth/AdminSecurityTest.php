<?php

use App\Actions\Admin\AdminAccountException;
use App\Actions\Admin\ManageAdminAccount;
use App\Enums\SecurityEvent;
use App\Enums\UserRole;
use App\Filament\Resources\SecurityLogResource\Pages\ListSecurityLogs;
use App\Filament\Resources\UserResource\Pages\ManageUsers;
use App\Http\Middleware\ExpireIdleAdminSession;
use App\Models\SecurityLog;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;

function confirmed(): array
{
    return ['auth.password_confirmed_at' => time()];
}

describe('who can open what', function () {
    $ownerOnly = [
        'rekening' => '/admin/bank-accounts',
        'pengaturan DP' => '/admin/pengaturan-pembayaran',
        'pengaturan situs' => '/admin/pengaturan-situs',
        'formulir dan struk' => '/admin/formulir-dan-struk',
        'pengguna admin' => '/admin/users',
        'log keamanan' => '/admin/security-logs',
    ];

    it('keeps the sensitive pages from staff', function (string $url) {
        $this->actingAs(User::factory()->admin()->create())
            ->withSession(confirmed())
            ->get($url)
            ->assertForbidden();
    })->with($ownerOnly);

    it('lets staff do the daily work', function (string $url) {
        $this->actingAs(User::factory()->admin()->create())->get($url)->assertOk();
    })->with(['reservasi' => '/admin/reservations', 'pembayaran' => '/admin/payments', 'fasilitas' => '/admin/facilities']);

    it('lets the owner in after confirming the password again', function (string $url) {
        $this->actingAs(User::factory()->owner()->create())
            ->withSession(confirmed())
            ->get($url)
            ->assertOk();
    })->with($ownerOnly);

    it('asks the owner to confirm the password before a sensitive page', function (string $url) {
        $this->actingAs(User::factory()->owner()->create())
            ->get($url)
            ->assertRedirect(route('password.confirm'));
    })->with($ownerOnly);

    it('returns the owner to the page that asked, with a full page visit', function () {
        $this->actingAs(User::factory()->owner()->create());

        $this->get('/admin/users')->assertRedirect(route('password.confirm'));

        $this->withHeader('X-Inertia', 'true')
            ->post(route('password.confirm.store'), ['password' => 'password'])
            ->assertStatus(409)
            ->assertHeader('X-Inertia-Location', url('/admin/users'));

        $this->get('/admin/users')->assertOk();
    });

    it('does not confirm a wrong password', function () {
        $this->actingAs(User::factory()->owner()->create());

        $this->get('/admin/users');
        $this->post(route('password.confirm.store'), ['password' => 'salah'])->assertSessionHasErrors('password');
        $this->get('/admin/users')->assertRedirect(route('password.confirm'));
    });

    it('does not show the sensitive menus to staff', function () {
        $this->actingAs(User::factory()->admin()->create())
            ->get('/admin')
            ->assertOk()
            ->assertDontSee('Pengguna Admin')
            ->assertDontSee('Log Keamanan')
            ->assertDontSee('Rekening &amp; QRIS', false);
    });

    it('keeps an inactive account out of the panel', function () {
        $this->actingAs(User::factory()->owner()->inactive()->create())
            ->get('/admin')
            ->assertRedirect(route('login'));

        $this->assertGuest();
    });
});

describe('switched off accounts', function () {
    it('signs a switched off account out on its next request', function () {
        $staff = User::factory()->admin()->create();
        $this->actingAs($staff);
        $this->get('/admin/reservations')->assertOk();

        $staff->forceFill(['is_active' => false])->save();

        $this->get('/admin/reservations')->assertRedirect(route('login'));
        $this->assertGuest();
    });

    it('does not keep an inactive account signed in after the password is right', function () {
        User::factory()->admin()->inactive()->create(['email' => 'staf@desa.test', 'password' => Hash::make('Rahasia-Desa-2026!')]);

        $this->post(route('login.store'), ['email' => 'staf@desa.test', 'password' => 'Rahasia-Desa-2026!']);
        $this->get('/admin')->assertRedirect(route('login'));

        $this->assertGuest();
    });
});

describe('idle sessions', function () {
    it('signs an admin out after the idle period', function () {
        config(['siwapas.security.admin_idle_minutes' => 30]);
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->withSession([ExpireIdleAdminSession::SESSION_KEY => now()->subMinutes(31)->getTimestamp()])
            ->get('/admin/reservations')
            ->assertRedirect(route('login'));

        $this->assertGuest();
        expect(SecurityLog::where('event', SecurityEvent::SessionExpired)->where('user_id', $admin->id)->exists())->toBeTrue();
    });

    it('keeps an active admin signed in and renews the clock', function () {
        config(['siwapas.security.admin_idle_minutes' => 30]);

        $this->actingAs(User::factory()->admin()->create())
            ->withSession([ExpireIdleAdminSession::SESSION_KEY => now()->subMinutes(10)->getTimestamp()])
            ->get('/admin/reservations')
            ->assertOk();

        expect(session(ExpireIdleAdminSession::SESSION_KEY))->toBeGreaterThan(now()->subMinute()->getTimestamp());
    });

    it('answers a background request with page expired', function () {
        config(['siwapas.security.admin_idle_minutes' => 30]);

        $this->actingAs(User::factory()->admin()->create())
            ->withSession([ExpireIdleAdminSession::SESSION_KEY => now()->subMinutes(45)->getTimestamp()])
            ->withHeader('X-Livewire', 'true')
            ->get('/admin/reservations')
            ->assertStatus(419);
    });

    it('can be switched off', function () {
        config(['siwapas.security.admin_idle_minutes' => 0]);

        $this->actingAs(User::factory()->admin()->create())
            ->withSession([ExpireIdleAdminSession::SESSION_KEY => now()->subDays(2)->getTimestamp()])
            ->get('/admin/reservations')
            ->assertOk();
    });
});

describe('security log', function () {
    it('records sign-ins, failed attempts and sign-outs', function () {
        $user = User::factory()->admin()->create(['email' => 'staf@desa.test', 'password' => Hash::make('Rahasia-Desa-2026!')]);

        $this->post(route('login.store'), ['email' => 'staf@desa.test', 'password' => 'salah-sekali']);
        $this->post(route('login.store'), ['email' => 'staf@desa.test', 'password' => 'Rahasia-Desa-2026!']);
        $this->post(route('logout'));

        $events = SecurityLog::query()->orderBy('id')->get();

        expect($events->pluck('event')->all())->toBe([SecurityEvent::LoginFailed, SecurityEvent::LoginSucceeded, SecurityEvent::Logout])
            ->and($events[0]->email)->toBe('staf@desa.test')
            ->and($events[1]->user_id)->toBe($user->id)
            ->and($events[1]->ip_address)->not->toBeNull();
    });

    it('never stores the password that was typed', function () {
        User::factory()->admin()->create(['email' => 'staf@desa.test']);

        $this->post(route('login.store'), ['email' => 'staf@desa.test', 'password' => 'rahasia-yang-diketik']);

        expect(json_encode(SecurityLog::query()->get()->toArray()))->not->toContain('rahasia-yang-diketik');
    });

    it('removes old entries after the retention period', function () {
        config(['siwapas.security.log_retention_days' => 30]);
        $old = SecurityLog::query()->create(['event' => SecurityEvent::LoginSucceeded]);
        $old->forceFill(['created_at' => now()->subDays(31)])->save();
        $recent = SecurityLog::query()->create(['event' => SecurityEvent::LoginSucceeded]);

        $this->artisan('model:prune', ['--model' => [SecurityLog::class]])->assertSuccessful();

        expect(SecurityLog::query()->pluck('id')->all())->toBe([$recent->id]);
    });

    it('is read-only for the owner', function () {
        $this->actingAs(User::factory()->owner()->create());
        $entry = SecurityLog::query()->create(['event' => SecurityEvent::LoginFailed, 'email' => 'x@desa.test']);

        Livewire::test(ListSecurityLogs::class)
            ->assertCanSeeTableRecords([$entry])
            ->assertSee('Login gagal')
            ->assertTableActionDoesNotExist('delete');
    });
});

describe('managing admin accounts', function () {
    it('creates a staff account that is verified, active and logged', function () {
        $owner = User::factory()->owner()->create();

        $staff = app(ManageAdminAccount::class)->create($owner, ['name' => 'Rina', 'email' => 'rina@desa.test', 'role' => 'admin', 'password' => 'Rahasia-Desa-2026!']);

        expect($staff->role)->toBe(UserRole::Admin)
            ->and($staff->is_active)->toBeTrue()
            ->and($staff->email_verified_at)->not->toBeNull()
            ->and($staff->isAdmin())->toBeTrue()
            ->and(Hash::check('Rahasia-Desa-2026!', $staff->password))->toBeTrue();

        $log = SecurityLog::query()->where('event', SecurityEvent::AccountCreated)->sole();
        expect($log->actor_id)->toBe($owner->id)->and($log->user_id)->toBe($staff->id);
    });

    it('does not create a guest or an unknown role', function (string $role) {
        $owner = User::factory()->owner()->create();

        expect(fn () => app(ManageAdminAccount::class)->create($owner, ['name' => 'X', 'email' => 'x@desa.test', 'role' => $role, 'password' => 'Rahasia-Desa-2026!']))
            ->toThrow(AdminAccountException::class);

        expect(User::where('email', 'x@desa.test')->exists())->toBeFalse();
    })->with(['guest', 'superuser']);

    it('logs a role change and a new password', function () {
        $owner = User::factory()->owner()->create();
        $staff = User::factory()->admin()->create();

        app(ManageAdminAccount::class)->update($owner, $staff, ['name' => $staff->name, 'email' => $staff->email, 'role' => 'owner', 'password' => 'Rahasia-Baru-2026!']);

        expect($staff->fresh()->role)->toBe(UserRole::Owner)
            ->and(Hash::check('Rahasia-Baru-2026!', $staff->fresh()->password))->toBeTrue()
            ->and(SecurityLog::pluck('event')->all())->toContain(SecurityEvent::RoleChanged, SecurityEvent::PasswordChanged);
    });

    it('keeps the old password when none is typed', function () {
        $owner = User::factory()->owner()->create();
        $staff = User::factory()->admin()->create();
        $hash = $staff->password;

        app(ManageAdminAccount::class)->update($owner, $staff, ['name' => 'Nama Baru', 'email' => $staff->email, 'role' => 'admin', 'password' => '']);

        expect($staff->fresh()->password)->toBe($hash)->and($staff->fresh()->name)->toBe('Nama Baru');
    });

    it('always keeps one active owner', function (string $action) {
        $onlyOwner = User::factory()->owner()->create();
        $other = User::factory()->owner()->create();
        $accounts = app(ManageAdminAccount::class);

        // With a second owner, the first can be demoted: the last one cannot.
        $accounts->update($other, $onlyOwner, ['role' => 'admin']);

        $attempt = match ($action) {
            'demote' => fn () => $accounts->update($onlyOwner, $other, ['role' => 'admin']),
            'deactivate' => fn () => $accounts->setActive($onlyOwner, $other, false),
            'delete' => fn () => $accounts->delete($onlyOwner, $other),
        };

        expect($attempt)->toThrow(AdminAccountException::class, 'minimal satu Pemilik');
        expect($other->fresh()->role)->toBe(UserRole::Owner)->and($other->fresh()->is_active)->toBeTrue();
    })->with(['demote', 'deactivate', 'delete']);

    it('does not switch off or delete the own account', function () {
        $owner = User::factory()->owner()->create();
        User::factory()->owner()->create();
        $accounts = app(ManageAdminAccount::class);

        expect(fn () => $accounts->setActive($owner, $owner, false))->toThrow(AdminAccountException::class)
            ->and(fn () => $accounts->delete($owner, $owner))->toThrow(AdminAccountException::class);
    });

    it('switches an account off and on and deletes it, with a log entry each time', function () {
        $owner = User::factory()->owner()->create();
        $staff = User::factory()->admin()->create(['email' => 'staf@desa.test']);
        $accounts = app(ManageAdminAccount::class);

        $accounts->setActive($owner, $staff, false);
        expect($staff->fresh()->is_active)->toBeFalse()->and($staff->fresh()->isAdmin())->toBeFalse();

        $accounts->setActive($owner, $staff, true);
        expect($staff->fresh()->isAdmin())->toBeTrue();

        $accounts->delete($owner, $staff);

        expect(User::where('email', 'staf@desa.test')->exists())->toBeFalse()
            ->and(SecurityLog::orderBy('id')->pluck('event')->all())->toBe([SecurityEvent::AccountDeactivated, SecurityEvent::AccountActivated, SecurityEvent::AccountDeleted])
            ->and(SecurityLog::where('event', SecurityEvent::AccountDeleted)->value('email'))->toBe('staf@desa.test');
    });
});

describe('the admin accounts screen', function () {
    beforeEach(function () {
        $this->owner = User::factory()->owner()->create();
        $this->actingAs($this->owner);
    });

    it('lists owners and staff but not visitors', function () {
        $staff = User::factory()->admin()->create();
        $visitor = User::factory()->create();

        Livewire::test(ManageUsers::class)
            ->assertCanSeeTableRecords([$this->owner, $staff])
            ->assertCanNotSeeTableRecords([$visitor]);
    });

    it('adds a staff account', function () {
        Livewire::test(ManageUsers::class)
            ->callAction('create', ['name' => 'Rina', 'email' => 'rina@desa.test', 'role' => 'admin', 'password' => 'Rahasia-Desa-2026!'])
            ->assertHasNoActionErrors();

        expect(User::where('email', 'rina@desa.test')->sole()->role)->toBe(UserRole::Admin);
    });

    it('requires a password and a unique email for a new account', function () {
        Livewire::test(ManageUsers::class)
            ->callAction('create', ['name' => 'Rina', 'email' => $this->owner->email, 'role' => 'admin', 'password' => ''])
            ->assertHasActionErrors(['email', 'password']);
    });

    it('switches an account off, and refuses to switch off the own account', function () {
        $staff = User::factory()->admin()->create();

        Livewire::test(ManageUsers::class)
            ->callTableAction('toggleActive', $staff)
            ->callTableAction('toggleActive', $this->owner);

        expect($staff->fresh()->is_active)->toBeFalse()->and($this->owner->fresh()->is_active)->toBeTrue();
    });

    it('refuses to delete the own account', function () {
        Livewire::test(ManageUsers::class)->callTableAction('delete', $this->owner);

        expect(User::whereKey($this->owner->id)->exists())->toBeTrue();
    });

    it('edits the role of a staff account', function () {
        $staff = User::factory()->admin()->create();

        Livewire::test(ManageUsers::class)
            ->callTableAction('edit', $staff, ['name' => $staff->name, 'email' => $staff->email, 'role' => 'owner', 'password' => ''])
            ->assertHasNoTableActionErrors();

        expect($staff->fresh()->role)->toBe(UserRole::Owner);
    });

    it('is forbidden to staff', function () {
        $this->actingAs(User::factory()->admin()->create());

        Livewire::test(ManageUsers::class)->assertForbidden();
    });
});
