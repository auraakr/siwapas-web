<?php

use App\Domain\Booking\Actions\CreateBlockReservation;
use App\Domain\Booking\DTOs\BlockReservationData;
use App\Domain\Booking\Exceptions\BookingTooSoon;
use App\Domain\Booking\Exceptions\FacilityUnavailable;
use App\Domain\Booking\Models\Reservation;
use App\Domain\Booking\Services\AvailabilityChecker;
use App\Domain\Catalog\Enums\RentalUnit;
use App\Domain\Catalog\Models\BlockedDate;
use App\Domain\Catalog\Models\Facility;
use App\Domain\Payment\DTOs\CustomerData;
use App\Domain\Payment\Models\BankAccount;
use Illuminate\Support\Facades\Date;
use Inertia\Testing\AssertableInertia as Assert;

function blockData(Facility $facility, string $startTime, int $blocks = 1, string $date = '2030-01-07', int $guests = 5): BlockReservationData
{
    return new BlockReservationData(
        facilityId: $facility->id,
        date: $date,
        startTime: $startTime,
        blocks: $blocks,
        guests: $guests,
        customer: new CustomerData('Budi', '081234567890', 'budi@example.com'),
    );
}

function gazebo(array $overrides = []): Facility
{
    return Facility::factory()->create([
        'unit' => RentalUnit::Block,
        'base_price' => 100000,
        'capacity' => 20,
        ...$overrides,
    ]);
}

beforeEach(function () {
    $this->travelTo('2026-11-15 03:00:00');
    BankAccount::factory()->create();
});

it('books a block at the chosen start time and prices every 4 hours', function () {
    $facility = gazebo();

    $order = app(CreateBlockReservation::class)->handle(blockData($facility, '10:00', blocks: 2));

    $reservation = Reservation::sole();

    expect($order->subtotal)->toBe(200000)
        ->and($order->dp_amount)->toBe(100000)
        ->and($reservation->order_id)->toBe($order->id)
        ->and($reservation->isBlock())->toBeTrue()
        ->and($reservation->starts_at->toIso8601String())->toBe('2030-01-07T03:00:00+00:00')
        ->and($reservation->ends_at->toIso8601String())->toBe('2030-01-07T11:00:00+00:00')
        ->and($reservation->check_in->toDateString())->toBe('2030-01-07')
        ->and($reservation->price_breakdown)->toHaveCount(2)
        ->and($reservation->price_breakdown[0])->toMatchArray(['from' => '10:00', 'to' => '14:00', 'price' => 100000])
        ->and($reservation->scheduleLabel())->toBe('07 Jan 2030 10:00 – 18:00 WIB');
});

it('refuses a start that overlaps an earlier booking but accepts one that starts when it ends', function () {
    $facility = gazebo();
    $create = app(CreateBlockReservation::class);

    $create->handle(blockData($facility, '09:00'));

    expect(fn () => $create->handle(blockData($facility, '11:00')))->toThrow(FacilityUnavailable::class)
        ->and(fn () => $create->handle(blockData($facility, '09:00')))->toThrow(FacilityUnavailable::class)
        ->and(fn () => $create->handle(blockData($facility, '05:00')))->toThrow(FacilityUnavailable::class);

    $create->handle(blockData($facility, '13:00'));

    expect(Reservation::count())->toBe(2);
});

it('keeps the same hours on another day or another gazebo free', function () {
    $facility = gazebo();
    $other = gazebo();
    $create = app(CreateBlockReservation::class);

    $create->handle(blockData($facility, '09:00'));
    $create->handle(blockData($facility, '09:00', date: '2030-01-08'));
    $create->handle(blockData($other, '09:00'));

    expect(Reservation::count())->toBe(3);
});

it('frees the hours of a cancelled booking', function () {
    $facility = gazebo();
    $create = app(CreateBlockReservation::class);

    $create->handle(blockData($facility, '09:00'));
    Reservation::sole()->update(['is_active' => false]);

    $create->handle(blockData($facility, '09:00'));

    expect(Reservation::where('is_active', true)->count())->toBe(1);
});

it('refuses rentals outside the opening hours or with a wrong start time', function (string $startTime, int $blocks) {
    $facility = gazebo();

    expect(fn () => app(CreateBlockReservation::class)->handle(blockData($facility, $startTime, $blocks)))
        ->toThrow(FacilityUnavailable::class);
})->with([
    'before opening' => ['08:00', 1],
    'ends after closing' => ['20:00', 1],
    'two blocks run past closing' => ['16:00', 2],
    'too many blocks' => ['09:00', 4],
    'not on the 30-minute step' => ['09:15', 1],
]);

it('accepts the latest rental that still ends at closing time', function () {
    $facility = gazebo();

    app(CreateBlockReservation::class)->handle(blockData($facility, '19:00'));

    expect(Reservation::sole()->ends_at->toIso8601String())->toBe('2030-01-07T16:00:00+00:00');
});

it('refuses more guests than the capacity', function () {
    $facility = gazebo(['capacity' => 10]);

    expect(fn () => app(CreateBlockReservation::class)->handle(blockData($facility, '09:00', guests: 11)))
        ->toThrow(FacilityUnavailable::class);
});

it('refuses a start that leaves too little time to pay the down payment', function () {
    $facility = gazebo();

    // Now is 10:00 WIB; a start at 11:00 WIB leaves only one hour.
    expect(fn () => app(CreateBlockReservation::class)->handle(blockData($facility, '11:00', date: '2026-11-15')))
        ->toThrow(BookingTooSoon::class);
});

it('limits the payment deadline to the start of the rental', function () {
    $facility = gazebo();

    // Starts 2026-11-15 14:00 WIB (07:00 UTC), four hours from now: the deadline is the start, not 24 hours.
    $order = app(CreateBlockReservation::class)->handle(blockData($facility, '14:00', date: '2026-11-15'));

    expect($order->expires_at->toIso8601String())->toBe('2026-11-15T07:00:00+00:00');
});

it('closes the blocks that touch a blocked date', function () {
    $facility = gazebo();
    BlockedDate::factory()->create(['facility_id' => $facility->id, 'starts_on' => '2030-01-07', 'ends_on' => '2030-01-07']);

    expect(fn () => app(CreateBlockReservation::class)->handle(blockData($facility, '09:00')))
        ->toThrow(FacilityUnavailable::class);
});

it('keeps whole-day and block facilities apart', function () {
    $day = Facility::factory()->create(['unit' => RentalUnit::Day]);
    $block = gazebo();
    $checker = app(AvailabilityChecker::class);

    expect($checker->isAvailable($block, Date::parse('2030-01-07'), Date::parse('2030-01-08')))->toBeFalse()
        ->and($checker->isBlockAvailable($day, Date::parse('2030-01-07 02:00'), Date::parse('2030-01-07 06:00')))->toBeFalse()
        ->and($checker->isBlockAvailable($block, Date::parse('2030-01-07 02:00'), Date::parse('2030-01-07 06:00')))->toBeTrue();
});

describe('on the public pages', function () {
    function blockPayload(array $overrides = []): array
    {
        return [
            'date' => '2030-01-07',
            'start_time' => '09:00',
            'blocks' => 1,
            'guests' => 5,
            'customer_name' => 'Budi Santoso',
            'customer_phone' => '081234567890',
            'payment_preference' => 'transfer',
            'terms_accepted' => '1',
            'customer_email' => 'budi@example.com',
            ...$overrides,
        ];
    }

    it('books through the form and redirects to the order', function () {
        $facility = gazebo();

        $response = $this->post(route('reservations.store', $facility), blockPayload(['blocks' => 2]));

        $order = Reservation::sole()->order;
        $response->assertRedirect(route('orders.show', $order));

        expect($order->subtotal)->toBe(200000);
    });

    it('answers a taken time with an error on the date field', function () {
        $facility = gazebo();
        app(CreateBlockReservation::class)->handle(blockData($facility, '09:00'));

        $this->post(route('reservations.store', $facility), blockPayload(['start_time' => '10:00']))
            ->assertSessionHasErrors('date');
    });

    it('validates the block fields', function () {
        $facility = gazebo();

        $this->post(route('reservations.store', $facility), blockPayload(['start_time' => '09:15', 'blocks' => 9, 'date' => null]))
            ->assertSessionHasErrors(['date', 'blocks']);

        expect(Reservation::count())->toBe(0);
    });

    it('lists the booked time ranges and the block settings on the facility page', function () {
        $facility = gazebo();
        app(CreateBlockReservation::class)->handle(blockData($facility, '09:00'));

        $this->get(route('facilities.show', $facility))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('facility.unit', 'block')
                ->where('block.hours', 4)
                ->where('block.max_blocks', 3)
                ->where('unavailable_slots.0.from', '2030-01-07 09:00')
                ->where('unavailable_slots.0.to', '2030-01-07 13:00')
                ->where('unavailable', []));
    });

    it('quotes the price and availability of the chosen time', function () {
        $facility = gazebo();
        app(CreateBlockReservation::class)->handle(blockData($facility, '09:00'));

        $this->get(route('facilities.show', $facility).'?date=2030-01-07&start_time=13:00&blocks=2')
            ->assertInertia(fn (Assert $page) => $page->reloadOnly('quote', fn (Assert $reload) => $reload
                ->where('quote.total', 200000)
                ->where('quote.hours', 8)
                ->where('quote.available', true)
                ->where('quote.too_soon', false)));

        $this->get(route('facilities.show', $facility).'?date=2030-01-07&start_time=11:00&blocks=1')
            ->assertInertia(fn (Assert $page) => $page->reloadOnly('quote', fn (Assert $reload) => $reload
                ->where('quote.available', false)));
    });

    it('gives no quote outside the opening hours', function () {
        $facility = gazebo();

        $this->get(route('facilities.show', $facility).'?date=2030-01-07&start_time=22:00&blocks=1')
            ->assertInertia(fn (Assert $page) => $page->reloadOnly('quote', fn (Assert $reload) => $reload->where('quote', null)));
    });
});
