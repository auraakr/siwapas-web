<?php

use App\Domain\Booking\Models\Reservation;
use App\Domain\Payment\Enums\OrderStatus;
use App\Domain\Payment\Models\Order;
use App\Filament\Resources\ReservationResource;
use App\Filament\Resources\ReservationResource\Pages\ListReservations;
use App\Filament\Widgets\ReservationAgendaStats;
use App\Models\User;
use Livewire\Livewire;

beforeEach(function () {
    $this->travelTo('2026-11-20 03:00:00');
    $this->actingAs(User::factory()->admin()->create());
});

function agendaReservation(OrderStatus $status, string $checkIn, string $checkOut, array $order = [], array $reservation = []): Reservation
{
    return Reservation::factory()->create([
        'order_id' => Order::factory()->create(['status' => $status] + $order)->id,
        'check_in' => $checkIn,
        'check_out' => $checkOut,
    ] + $reservation);
}

describe('agenda tabs', function () {
    it('opens on the confirmed bookings from today on, nearest first', function () {
        $later = agendaReservation(OrderStatus::Confirmed, '2026-11-30', '2026-12-01');
        $today = agendaReservation(OrderStatus::DpPaid, '2026-11-20', '2026-11-21');
        $past = agendaReservation(OrderStatus::PaidInFull, '2026-11-10', '2026-11-11');
        $unpaid = agendaReservation(OrderStatus::PendingPayment, '2026-11-25', '2026-11-26');
        $cancelled = agendaReservation(OrderStatus::Cancelled, '2026-11-22', '2026-11-23');

        Livewire::test(ListReservations::class)
            ->assertSet('activeTab', 'upcoming')
            ->assertCanSeeTableRecords([$today, $later], inOrder: true)
            ->assertCanNotSeeTableRecords([$past, $unpaid, $cancelled]);
    });

    it('lists the guests that are on site today', function () {
        $staying = agendaReservation(OrderStatus::PaidInFull, '2026-11-18', '2026-11-22');
        $arrivesToday = agendaReservation(OrderStatus::Confirmed, '2026-11-20', '2026-11-22');
        $left = agendaReservation(OrderStatus::PaidInFull, '2026-11-15', '2026-11-20');

        Livewire::test(ListReservations::class)
            ->set('activeTab', 'in_progress')
            ->assertCanSeeTableRecords([$staying])
            ->assertCanNotSeeTableRecords([$arrivesToday, $left]);
    });

    it('lists the bookings that wait for their first payment', function () {
        $waiting = agendaReservation(OrderStatus::PendingPayment, '2026-11-25', '2026-11-26');
        $checking = agendaReservation(OrderStatus::AwaitingVerification, '2026-11-26', '2026-11-27');
        $confirmed = agendaReservation(OrderStatus::Confirmed, '2026-11-25', '2026-11-26');

        Livewire::test(ListReservations::class)
            ->set('activeTab', 'unpaid')
            ->assertCanSeeTableRecords([$waiting, $checking])
            ->assertCanNotSeeTableRecords([$confirmed]);
    });

    it('keeps every reservation on the all tab', function () {
        $records = [
            agendaReservation(OrderStatus::Cancelled, '2026-10-01', '2026-10-02'),
            agendaReservation(OrderStatus::Confirmed, '2026-12-01', '2026-12-02'),
        ];

        Livewire::test(ListReservations::class)
            ->set('activeTab', 'all')
            ->assertCanSeeTableRecords($records);
    });

    it('shows what to prepare: guests, extras, hours and the amount still to collect', function () {
        agendaReservation(
            OrderStatus::DpPaid,
            '2026-11-21',
            '2026-11-22',
            ['customer_name' => 'Rina', 'customer_group' => 'Komunitas Sepeda', 'customer_phone' => '081234567890', 'remaining_amount' => 250000],
            ['guests' => 12, 'other_facilities' => 'Sound system, 2 tenda', 'arrival_time' => '08.00', 'departure_time' => '16.00'],
        );

        Livewire::test(ListReservations::class)
            ->assertSee('Komunitas Sepeda · 081234567890')
            ->assertSee('12 orang')
            ->assertSee('Sound system, 2 tenda')
            ->assertSee('Masuk jam 08.00 · Keluar jam 16.00')
            ->assertSee('Besok')
            ->assertSee('Sabtu, 21 November 2026')
            ->assertSee('Rp 250.000');
    });
});

describe('arrival labels', function () {
    it('counts days in the display time zone', function () {
        $this->travelTo('2026-11-20 18:30:00');

        expect(ReservationResource::arrivalLabel(agendaReservation(OrderStatus::Confirmed, '2026-11-21', '2026-11-22')))->toBe('Hari ini')
            ->and(ReservationResource::arrivalLabel(agendaReservation(OrderStatus::Confirmed, '2026-11-22', '2026-11-23')))->toBe('Besok')
            ->and(ReservationResource::arrivalLabel(agendaReservation(OrderStatus::Confirmed, '2026-11-25', '2026-11-26')))->toBe('4 hari lagi')
            ->and(ReservationResource::arrivalLabel(agendaReservation(OrderStatus::Confirmed, '2026-11-19', '2026-11-23')))->toBe('Berlangsung')
            ->and(ReservationResource::arrivalLabel(agendaReservation(OrderStatus::Confirmed, '2026-11-10', '2026-11-11')))->toBe('Selesai');
    });
});

describe('agenda stats', function () {
    it('counts arrivals, guests on site and the settlement still to collect', function () {
        agendaReservation(OrderStatus::Confirmed, '2026-11-20', '2026-11-21');
        agendaReservation(OrderStatus::DpPaid, '2026-11-24', '2026-11-25', ['remaining_amount' => 250000]);
        agendaReservation(OrderStatus::PaidInFull, '2026-11-18', '2026-11-22');
        agendaReservation(OrderStatus::DpPaid, '2026-12-30', '2026-12-31', ['remaining_amount' => 100000]);
        agendaReservation(OrderStatus::PendingPayment, '2026-11-21', '2026-11-22', ['remaining_amount' => 900000]);
        agendaReservation(OrderStatus::DpPaid, '2026-11-01', '2026-11-02', ['remaining_amount' => 777000]);

        Livewire::test(ReservationAgendaStats::class)
            ->assertSee('Check-in hari ini')
            ->assertSeeInOrder(['Check-in hari ini', '1', '7 hari ke depan', '1', 'Sedang berlangsung', '1'])
            ->assertSee('Rp 350.000');
    });
});
