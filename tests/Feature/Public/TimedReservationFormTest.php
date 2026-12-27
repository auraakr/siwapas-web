<?php

use App\Domain\Booking\Models\Reservation;
use App\Domain\Catalog\Models\BookableResource;
use App\Domain\Catalog\Models\Facility;
use App\Domain\Payment\Models\BankAccount;
use App\Domain\Payment\Models\Order;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->travelTo('2026-11-15 03:00:00');
    BankAccount::factory()->create();
});

/**
 * @return array<string, mixed>
 */
function customerFields(array $overrides = []): array
{
    return [
        'guests' => 2,
        'customer_name' => 'Budi Santoso',
        'customer_phone' => '081234567890',
        'payment_preference' => 'transfer',
        'terms_accepted' => '1',
        ...$overrides,
    ];
}

it('books a full day stage with an activity and refuses it without one', function () {
    $stage = Facility::factory()->fixedWindow()->create(['base_price' => 1500000, 'requires_activity' => true, 'capacity' => 500]);

    $this->post(route('reservations.store', $stage), customerFields(['date' => '2030-01-07']))
        ->assertSessionHasErrors('activity');

    $this->post(route('reservations.store', $stage), customerFields(['date' => '2030-01-07', 'activity' => 'Pentas seni']))
        ->assertRedirect();

    $reservation = Reservation::sole();

    expect(Order::sole()->subtotal)->toBe(1500000)
        ->and($reservation->activity)->toBe('Pentas seni')
        ->and($reservation->starts_at->toIso8601String())->toBe('2030-01-07T02:00:00+00:00')
        ->and($reservation->ends_at->toIso8601String())->toBe('2030-01-07T16:00:00+00:00');
});

it('books a half day at a 30 minute start', function () {
    $half = Facility::factory()->perBlock(7, 1)->create(['base_price' => 750000, 'capacity' => 500]);

    $this->post(route('reservations.store', $half), customerFields(['date' => '2030-01-07', 'start_time' => '09:30', 'blocks' => 1]))
        ->assertRedirect();

    $this->post(route('reservations.store', $half), customerFields(['date' => '2030-01-07', 'start_time' => '12:00', 'blocks' => 1]))
        ->assertSessionHasErrors('date');

    expect(Reservation::sole()->starts_at->toIso8601String())->toBe('2030-01-07T02:30:00+00:00');
});

it('books a camping package from a date and a number of days', function () {
    $camping = Facility::factory()->withoutAvailabilityCheck()->create(['base_price' => 100000, 'capacity' => null]);

    foreach ([1, 2] as $days) {
        $this->post(route('reservations.store', $camping), customerFields(['date' => '2030-01-07', 'days' => $days]))
            ->assertRedirect();
    }

    expect(Order::orderBy('id')->pluck('subtotal')->all())->toBe([100000, 200000])
        ->and(Reservation::where('holds_slot', false)->count())->toBe(2);
});

it('prices camping per person by the people and the days', function () {
    $camping = Facility::factory()->perPerson()->create(['base_price' => 15000, 'capacity' => null]);

    $this->post(route('reservations.store', $camping), customerFields(['date' => '2030-01-07', 'days' => 2, 'guests' => 3]))
        ->assertRedirect();

    expect(Order::sole()->subtotal)->toBe(90000);
});

it('quotes timed and per person bookings on the facility page', function () {
    $camping = Facility::factory()->perPerson()->create(['base_price' => 15000, 'capacity' => null]);
    $stage = Facility::factory()->fixedWindow()->create(['base_price' => 1500000]);

    $this->get(route('facilities.show', ['facility' => $camping, 'date' => '2030-01-07', 'days' => 2, 'guests' => 3]))
        ->assertInertia(fn (Assert $page) => $page->where('facility.booking_unit', 'per_person')
            ->reloadOnly('quote', fn (Assert $reload) => $reload->where('quote.total', 90000)->where('quote.nights', 2)));

    $this->get(route('facilities.show', ['facility' => $stage, 'date' => '2030-01-07']))
        ->assertInertia(fn (Assert $page) => $page->where('facility.booking_unit', 'fixed_window')->where('window.open_hour', 9)->where('window.close_hour', 23));
});

it('exposes the 30 minute start times and booked ranges of a shared place', function () {
    $resource = BookableResource::factory()->create();
    $half = Facility::factory()->perBlock(7, 1)->create(['resource_id' => $resource->id, 'capacity' => 100]);
    $full = Facility::factory()->fixedWindow()->create(['resource_id' => $resource->id, 'capacity' => 100]);

    $this->post(route('reservations.store', $full), customerFields(['date' => '2030-01-07']))->assertRedirect();

    $this->get(route('facilities.show', $half))
        ->assertInertia(fn (Assert $page) => $page
            ->where('block.step_minutes', 30)
            ->where('block.start_times.1', '09:30')
            ->has('unavailable_slots', 1)
            ->where('unavailable_slots.0.from', '2030-01-07 09:00'));
});
