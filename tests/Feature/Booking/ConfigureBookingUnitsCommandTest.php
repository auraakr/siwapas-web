<?php

use App\Console\Commands\ConfigureBookingUnitsCommand;
use App\Domain\Booking\Models\Reservation;
use App\Domain\Catalog\Enums\BookingMode;
use App\Domain\Catalog\Enums\BookingUnit;
use App\Domain\Catalog\Enums\RentalUnit;
use App\Domain\Catalog\Models\Facility;

function seedAgreedFacilities(): void
{
    foreach (array_keys(ConfigureBookingUnitsCommand::plan()) as $slug) {
        Facility::factory()->create(['slug' => $slug, 'booking_mode' => BookingMode::WhatsApp, 'base_price' => 100000]);
    }
}

it('only reports in a dry run', function () {
    seedAgreedFacilities();
    $before = DB::table('facilities')->orderBy('id')->get()->all();

    $this->artisan('siwapas:configure-booking-units')
        ->expectsOutputToContain('Dry run')
        ->assertSuccessful();

    expect(DB::table('facilities')->orderBy('id')->get()->all())->toEqual($before);
});

it('applies the agreed values with --force and leaves the legacy unit alone', function () {
    seedAgreedFacilities();

    $this->artisan('siwapas:configure-booking-units', ['--force' => true])->assertSuccessful();

    $half = Facility::where('slug', 'stage-area-half-day')->sole();
    $full = Facility::where('slug', 'stage-area-full-day')->sole();
    $camping = Facility::where('slug', 'paket-camping-pemula-2')->sole();
    $mandiri = Facility::where('slug', 'camping-mandiri')->sole();

    expect($half->booking_mode)->toBe(BookingMode::Form)
        ->and($half->booking_unit)->toBe(BookingUnit::PerBlock)
        ->and([$half->block_hours, $half->max_blocks, $half->requires_activity])->toBe([5, 1, true])
        ->and([$half->window_start_hour, $half->window_end_hour])->toBe([8, 23])
        ->and($full->booking_unit)->toBe(BookingUnit::FixedWindow)
        ->and([$full->window_start_hour, $full->window_end_hour])->toBe([8, 18])
        ->and($camping->checks_availability)->toBeFalse()
        ->and($mandiri->booking_unit)->toBe(BookingUnit::PerPerson)
        ->and(Facility::where('slug', 'saung-bunga')->sole()->max_blocks)->toBe(2)
        // Other facilities keep the general opening hours (09:00 to 23:00).
        ->and(Facility::where('slug', 'saung-bunga')->sole()->openHour())->toBe(9)
        ->and(Facility::where('slug', 'saung-bunga')->sole()->closeHour())->toBe(23);

    // The old code still reads `unit`, so it must stay as it was.
    expect(DB::table('facilities')->pluck('unit')->unique()->all())->toBe(['day'])
        ->and(Facility::where('slug', 'saung-bunga')->sole()->unit)->toBe(RentalUnit::Day);
});

it('does nothing the second time', function () {
    seedAgreedFacilities();
    $this->artisan('siwapas:configure-booking-units', ['--force' => true])->assertSuccessful();
    $after = DB::table('facilities')->orderBy('id')->get()->all();

    $this->artisan('siwapas:configure-booking-units', ['--force' => true])
        ->expectsOutputToContain('0 of')
        ->assertSuccessful();

    expect(DB::table('facilities')->orderBy('id')->get()->all())->toEqual($after)
        ->and(Reservation::count())->toBe(0);
});

it('stops without changing anything when an expected slug is missing', function () {
    seedAgreedFacilities();
    Facility::where('slug', 'camping-mandiri')->delete();
    $before = DB::table('facilities')->orderBy('id')->get()->all();

    $this->artisan('siwapas:configure-booking-units', ['--force' => true])
        ->expectsOutputToContain('camping-mandiri')
        ->assertFailed();

    expect(DB::table('facilities')->orderBy('id')->get()->all())->toEqual($before);
});
