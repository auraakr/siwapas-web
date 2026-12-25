<?php

use App\Domain\Booking\Models\Reservation;
use App\Domain\Catalog\Models\BookableResource;
use App\Domain\Catalog\Models\Facility;
use App\Domain\Payment\Models\BankAccount;

beforeEach(function () {
    $this->travelTo('2026-11-15 03:00:00');
    BankAccount::factory()->create();
});

/**
 * @return array{0: Facility, 1: Facility}
 */
function agreedStage(): array
{
    $resource = BookableResource::factory()->create();
    $shared = ['resource_id' => $resource->id, 'capacity' => 500, 'window_start_hour' => 8];

    return [
        Facility::factory()->perBlock(5, 1)->create([...$shared, 'window_end_hour' => 23]),
        Facility::factory()->fixedWindow()->create([...$shared, 'window_end_hour' => 18]),
    ];
}

/**
 * @return array<string, mixed>
 */
function stagePayload(array $overrides = []): array
{
    return [
        'date' => '2030-01-07',
        'blocks' => 1,
        'guests' => 10,
        'customer_name' => 'Budi',
        'customer_phone' => '081234567890',
        'payment_preference' => 'transfer',
        'terms_accepted' => '1',
        ...$overrides,
    ];
}

it('lets two renters take back to back Half Days and then closes them to a Full Day', function () {
    [$half, $full] = agreedStage();

    $this->post(route('reservations.store', $half), stagePayload(['start_time' => '08:00']))->assertSessionHasNoErrors();
    $this->post(route('reservations.store', $half), stagePayload(['start_time' => '13:00', 'customer_name' => 'Ani']))->assertSessionHasNoErrors();

    expect(Reservation::orderBy('starts_at')->get()->map(fn ($r) => $r->starts_at->toIso8601String())->all())
        ->toBe(['2030-01-07T01:00:00+00:00', '2030-01-07T06:00:00+00:00']);

    $this->post(route('reservations.store', $full), stagePayload())->assertSessionHasErrors('date');

    expect(Reservation::count())->toBe(2);
});

it('refuses either Half Day once a Full Day holds 08:00 to 18:00 but accepts the evening', function () {
    [$half, $full] = agreedStage();

    $this->post(route('reservations.store', $full), stagePayload())->assertSessionHasNoErrors();
    expect(Reservation::sole()->ends_at->toIso8601String())->toBe('2030-01-07T11:00:00+00:00');

    foreach (['08:00', '13:00'] as $start) {
        $this->post(route('reservations.store', $half), stagePayload(['start_time' => $start]))->assertSessionHasErrors('date');
    }

    $this->post(route('reservations.store', $half), stagePayload(['start_time' => '18:00']))->assertSessionHasNoErrors();

    expect(Reservation::count())->toBe(2);
});

it('refuses a start outside the facility window and names its hours', function (string $start) {
    [$half] = agreedStage();

    $this->post(route('reservations.store', $half), stagePayload(['start_time' => $start]))
        ->assertSessionHasErrors(['start_time' => 'Pilih jam mulai antara 08:00 dan 18:00 (kelipatan 30 menit). Sewa harus selesai paling lambat pukul 23:00 WIB.']);

    expect(Reservation::count())->toBe(0);
})->with(['before the stage opens' => '07:30', 'ending after the window' => '18:30']);

it('follows the window end set on the facility', function () {
    [$half] = agreedStage();
    $half->update(['window_end_hour' => 20]);

    $this->post(route('reservations.store', $half), stagePayload(['start_time' => '15:30']))->assertSessionHasErrors('start_time');
    $this->post(route('reservations.store', $half), stagePayload(['start_time' => '15:00']))->assertSessionHasNoErrors();
});

it('keeps the general opening hours for facilities without their own window', function () {
    $gazebo = Facility::factory()->perBlock()->create(['capacity' => 20]);

    $this->post(route('reservations.store', $gazebo), stagePayload(['start_time' => '08:00']))->assertSessionHasErrors('start_time');
    $this->post(route('reservations.store', $gazebo), stagePayload(['start_time' => '09:00']))->assertSessionHasNoErrors();
});
