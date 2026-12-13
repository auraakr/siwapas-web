<?php

use App\Domain\Booking\Models\Reservation;
use App\Domain\Event\Models\Event;
use App\Domain\Event\Models\EventRegistration;
use App\Domain\Payment\Enums\OrderStatus;
use App\Domain\Payment\Models\Order;
use App\Domain\Payment\Models\Payment;
use App\Filament\Widgets\OperationsOverview;
use App\Filament\Widgets\PaymentsAwaitingVerification;
use App\Models\User;
use Livewire\Livewire;

beforeEach(function () {
    $this->actingAs(User::factory()->admin()->create());
});

it('counts the work that is waiting for the admin', function () {
    orderAwaitingVerification();
    orderAwaitingVerification();
    Order::factory()->create();
    Reservation::factory()->create(['order_id' => Order::factory()->create(['status' => OrderStatus::Confirmed])->id]);
    Reservation::factory()->create([
        'order_id' => Order::factory()->create(['status' => OrderStatus::Confirmed])->id,
        'check_in' => '2020-01-01',
        'check_out' => '2020-01-03',
    ]);
    $event = Event::factory()->create();
    EventRegistration::factory()->create(['event_id' => $event->id, 'participant_count' => 3]);
    EventRegistration::factory()->create(['event_id' => $event->id, 'participant_count' => 9, 'is_active' => false]);

    Livewire::test(OperationsOverview::class)->assertSeeInOrder([
        'Menunggu verifikasi', '2',
        'Menunggu pembayaran', '1',
        'Reservasi mendatang', '1',
        'Peserta acara mendatang', '3',
    ]);
});

it('lists the payments that wait for verification', function () {
    [, $waiting] = orderAwaitingVerification();
    $unpaid = Payment::factory()->for(Order::factory()->create())->create();

    Livewire::test(PaymentsAwaitingVerification::class)
        ->assertCanSeeTableRecords([$waiting])
        ->assertCanNotSeeTableRecords([$unpaid]);
});

it('shows the widgets on the admin dashboard', function () {
    $this->get('/admin')
        ->assertOk()
        ->assertSee('Menunggu verifikasi')
        ->assertSee('Pembayaran menunggu verifikasi');
});

it('links to the public pages from the admin navigation', function () {
    $this->get('/admin')
        ->assertOk()
        ->assertSee('Lihat Situs')
        ->assertSee('href="'.route('home').'"', false)
        ->assertSee('href="'.route('facilities.index').'"', false)
        ->assertSee('href="'.route('events.index').'"', false);
});

it('shows the signed-in account with its menu at the bottom of the sidebar', function () {
    $admin = auth()->user();

    $this->get('/admin')
        ->assertOk()
        ->assertSee($admin->name)
        ->assertSee($admin->email)
        ->assertSee('Pengaturan akun')
        ->assertSee('data-test="admin-logout-button"', false)
        ->assertSee('action="'.url('/admin/logout').'"', false);
});

it('applies the light village theme, brand logo and favicon', function () {
    $this->get('/admin')
        ->assertOk()
        ->assertSee('css/siwapas-admin.css?v=', false)
        ->assertSee('images/brand/logo-navbar.png', false)
        ->assertDontSee('images/brand/logo-light-navbar.png', false)
        ->assertDontSee("localStorage.getItem('theme')", false)
        ->assertSee('favicon-32.png', false)
        ->assertSee('--primary-600:47, 122, 82', false);
});

it('greets the admin under the village name', function () {
    $this->get('/admin')
        ->assertOk()
        ->assertSee('Desa Wisata Pasirnanjung Geulis')
        ->assertSee('Selamat datang, '.auth()->user()->name);
});

it('lists the navigation groups in their order, in Indonesian even after the visitor chose English', function () {
    $this->withSession(['locale' => 'en'])
        ->get('/admin')
        ->assertOk()
        ->assertSeeInOrder(['Pesanan & Pembayaran', 'Penyewaan', 'Konten Wisata', 'Profil Desa', 'Pengaturan', 'Lihat Situs'])
        ->assertSee('Dasbor');

    expect(app()->getLocale())->toBe('id');
});
