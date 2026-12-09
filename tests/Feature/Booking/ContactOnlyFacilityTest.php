<?php

use App\Domain\Booking\Services\AvailabilityChecker;
use App\Domain\Catalog\Models\Facility;
use Illuminate\Support\Facades\Date;
use Inertia\Testing\AssertableInertia as Assert;

it('is never available for online booking when the facility is contact only', function () {
    $facility = Facility::factory()->create(['contact_only' => true]);

    expect(app(AvailabilityChecker::class)->isAvailable($facility, Date::parse('2030-01-07'), Date::parse('2030-01-09')))->toBeFalse();
});

it('is available when the same facility is not contact only', function () {
    $facility = Facility::factory()->create(['contact_only' => false]);

    expect(app(AvailabilityChecker::class)->isAvailable($facility, Date::parse('2030-01-07'), Date::parse('2030-01-09')))->toBeTrue();
});

it('rejects a reservation for a contact only facility', function () {
    $facility = Facility::factory()->create(['contact_only' => true]);

    $this->post(route('reservations.store', $facility), [
        'check_in' => '2030-01-07',
        'check_out' => '2030-01-09',
        'guests' => 2,
        'customer_name' => 'Budi Santoso',
        'customer_phone' => '081234567890',
        'customer_email' => 'budi@example.com',
    ])->assertNotFound();
});

it('exposes the price label and the contact only flag on the public pages', function () {
    $facility = Facility::factory()->create([
        'contact_only' => true,
        'base_price' => 0,
        'price_label' => ['id' => 'Rp100.000 / 4 jam', 'en' => 'Rp100,000 / 4 hours'],
    ]);

    $this->get(route('facilities.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('facilities.0.contact_only', true)
            ->where('facilities.0.price_label', 'Rp100.000 / 4 jam'));

    $this->get(route('facilities.show', $facility))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('facility.contact_only', true)
            ->where('facility.price_label', 'Rp100.000 / 4 jam'));
});
