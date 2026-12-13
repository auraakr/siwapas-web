<?php

use App\Domain\Booking\Models\Reservation;
use App\Domain\Catalog\Models\BookableResource;
use App\Domain\Catalog\Models\Facility;
use App\Domain\Payment\Models\BankAccount;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Process;

beforeEach(function () {
    $database = (string) config('database.connections.'.config('database.default').'.database');

    if (DB::getDriverName() !== 'pgsql' || ! str_contains($database, 'test')) {
        $this->markTestSkipped('Requires a PostgreSQL database whose name contains "test".');
    }
});

function timedReservation(Facility $facility, string $from, string $to, bool $holds = true): Reservation
{
    return Reservation::factory()->block()->create([
        'facility_id' => $facility->id,
        'resource_id' => $facility->resource_id,
        'holds_slot' => $holds,
        'starts_at' => $from,
        'ends_at' => $to,
    ]);
}

test('two facilities of one resource cannot overlap in time', function () {
    $resource = BookableResource::factory()->create();
    $half = Facility::factory()->perBlock(7, 1)->create(['resource_id' => $resource->id]);
    $full = Facility::factory()->fixedWindow()->create(['resource_id' => $resource->id]);

    timedReservation($half, '2030-01-07 02:00:00', '2030-01-07 09:00:00');

    expect(fn () => timedReservation($full, '2030-01-07 02:00:00', '2030-01-07 16:00:00'))->toThrow(QueryException::class);
});

test('two camping reservations on the same date pass because they do not hold the slot', function () {
    $camping = Facility::factory()->withoutAvailabilityCheck()->create();

    timedReservation($camping, '2030-01-06 17:00:00', '2030-01-07 17:00:00', holds: false);

    expect(timedReservation($camping, '2030-01-06 17:00:00', '2030-01-07 17:00:00', holds: false)->exists)->toBeTrue();
});

test('parallel bookings of the same time book it only once', function () {
    // The helper processes only see committed rows, so leave the test transaction and rebuild the
    // (test-only) database afterwards.
    BankAccount::factory()->create();
    $half = Facility::factory()->perBlock(7, 1)->create(['base_price' => 750000, 'capacity' => 100]);
    $date = now('Asia/Jakarta')->addDays(10)->toDateString();

    DB::commit();

    try {
        $processes = collect(range(1, 4))->map(fn () => Process::start([
            PHP_BINARY, base_path('tests/Support/book-slot.php'), (string) $half->id, $date, '09:00',
        ]));

        $results = $processes->map(fn ($process) => $process->wait()->output())->countBy();

        expect($results->get('ok'))->toBe(1)
            ->and(Reservation::where('facility_id', $half->id)->count())->toBe(1);
    } finally {
        Artisan::call('migrate:fresh', ['--force' => true]);
    }
});
