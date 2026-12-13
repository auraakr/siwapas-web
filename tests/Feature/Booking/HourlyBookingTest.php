<?php

use App\Domain\Booking\Actions\CreateBlockReservation;
use App\Domain\Booking\Actions\CreateReservation;
use App\Domain\Booking\DTOs\BlockReservationData;
use App\Domain\Booking\DTOs\ReservationData;
use App\Domain\Booking\Exceptions\FacilityUnavailable;
use App\Domain\Booking\Models\Reservation;
use App\Domain\Catalog\Enums\BookingUnit;
use App\Domain\Catalog\Enums\RentalUnit;
use App\Domain\Catalog\Models\BookableResource;
use App\Domain\Catalog\Models\Facility;
use App\Domain\Payment\DTOs\CustomerData;
use App\Domain\Payment\Enums\OrderStatus;
use App\Domain\Payment\Models\BankAccount;
use Illuminate\Support\Facades\Date;

function stageBlock(string $startTime, Facility $facility, string $name = 'Budi', string $date = '2030-01-07'): BlockReservationData
{
    return new BlockReservationData(
        facilityId: $facility->id,
        date: $date,
        startTime: $startTime,
        blocks: 1,
        guests: 10,
        customer: new CustomerData($name, '081234567890', null),
        activity: 'Konser',
    );
}

function stageResource(): array
{
    $resource = BookableResource::factory()->create(['slug' => 'stage-area']);

    return [
        Facility::factory()->perBlock(blockHours: 7, maxBlocks: 1)->create(['resource_id' => $resource->id, 'base_price' => 750000, 'capacity' => 500, 'requires_activity' => true]),
        Facility::factory()->fixedWindow()->create(['resource_id' => $resource->id, 'base_price' => 1500000, 'capacity' => 500, 'requires_activity' => true]),
        $resource,
    ];
}

function dayData(Facility $facility, string $checkIn = '2030-01-07', string $checkOut = '2030-01-08', int $guests = 2, string $name = 'Budi'): ReservationData
{
    return new ReservationData(
        facilityId: $facility->id,
        checkIn: Date::parse($checkIn),
        checkOut: Date::parse($checkOut),
        guests: $guests,
        customer: new CustomerData($name, '081234567890', null),
    );
}

beforeEach(function () {
    $this->travelTo('2026-11-15 03:00:00');
    BankAccount::factory()->create();
});

it('books two Half Days on the same stage and day for different people', function () {
    [$half] = stageResource();
    $create = app(CreateBlockReservation::class);

    $create->handle(stageBlock('09:00', $half, 'Ani'));
    $create->handle(stageBlock('16:00', $half, 'Budi'));

    $times = Reservation::orderBy('starts_at')->get();

    expect($times)->toHaveCount(2)
        ->and($times[0]->ends_at->toIso8601String())->toBe('2030-01-07T09:00:00+00:00')
        ->and($times[1]->starts_at->toIso8601String())->toBe('2030-01-07T09:00:00+00:00')
        ->and($times[1]->ends_at->toIso8601String())->toBe('2030-01-07T16:00:00+00:00')
        ->and($times[0]->activity)->toBe('Konser');

    expect(fn () => $create->handle(stageBlock('12:00', $half)))->toThrow(FacilityUnavailable::class);
});

it('refuses a Half Day that would end after 23:00', function () {
    [$half] = stageResource();

    expect(fn () => app(CreateBlockReservation::class)->handle(stageBlock('17:00', $half)))->toThrow(FacilityUnavailable::class);
});

it('lets Full Day close the whole day for Half Day on the same stage and the other way round', function () {
    [$half, $full] = stageResource();
    $create = app(CreateBlockReservation::class);

    $order = $create->handle(stageBlock('09:00', $full));
    expect($order->subtotal)->toBe(1500000)
        ->and(fn () => $create->handle(stageBlock('09:00', $half)))->toThrow(FacilityUnavailable::class)
        ->and(fn () => $create->handle(stageBlock('16:00', $half)))->toThrow(FacilityUnavailable::class);

    // The next day is free, and a Half Day blocks a Full Day on its own day.
    $create->handle(stageBlock('09:00', $half, date: '2030-01-08'));
    expect(fn () => $create->handle(stageBlock('09:00', $full, date: '2030-01-08')))->toThrow(FacilityUnavailable::class);
});

it('stores the resource on reservations of resource facilities only', function () {
    [$half, , $resource] = stageResource();
    $other = Facility::factory()->perBlock()->create();

    app(CreateBlockReservation::class)->handle(stageBlock('09:00', $half));
    app(CreateBlockReservation::class)->handle(stageBlock('09:00', $other));

    expect(Reservation::where('facility_id', $half->id)->sole()->resource_id)->toBe($resource->id)
        ->and(Reservation::where('facility_id', $other->id)->sole()->resource_id)->toBeNull();
});

it('does not check availability for camping style packages and never blocks the slot', function () {
    $camping = Facility::factory()->withoutAvailabilityCheck()->create(['base_price' => 100000, 'capacity' => null]);
    $create = app(CreateReservation::class);

    $create->handle(dayData($camping, name: 'Ani'));
    $create->handle(dayData($camping, name: 'Budi'));

    expect(Reservation::count())->toBe(2)
        ->and(Reservation::where('holds_slot', false)->count())->toBe(2);
});

it('prices per person times the number of days', function () {
    $camping = Facility::factory()->perPerson()->create(['base_price' => 15000, 'capacity' => null]);

    $order = app(CreateReservation::class)->handle(dayData($camping, '2030-01-07', '2030-01-09', guests: 4));

    expect($order->subtotal)->toBe(15000 * 4 * 2);
});

it('keeps an expired unpaid hold from blocking the slot even before orders:expire runs', function () {
    $facility = Facility::factory()->perBlock()->create(['base_price' => 100000, 'capacity' => 20]);
    $create = app(CreateBlockReservation::class);

    $first = $create->handle(stageBlock('09:00', $facility, 'Ani', '2026-12-20'));

    $this->travelTo($first->expires_at->addMinute());

    $second = $create->handle(stageBlock('09:00', $facility, 'Budi', '2026-12-20'));

    expect($second->exists)->toBeTrue()
        ->and($first->fresh()->status)->toBe(OrderStatus::Expired)
        ->and(Reservation::where('is_active', true)->count())->toBe(1);
});

it('keeps unit and booking unit in step on the facility', function () {
    $block = Facility::factory()->create(['unit' => RentalUnit::Block]);
    $perBlock = Facility::factory()->perBlock()->create();
    $day = Facility::factory()->create();

    expect($block->fresh()->booking_unit)->toBe(BookingUnit::PerBlock)
        ->and($perBlock->fresh()->unit)->toBe(RentalUnit::Block)
        ->and($day->fresh()->booking_unit)->toBe(BookingUnit::PerDay);
});
