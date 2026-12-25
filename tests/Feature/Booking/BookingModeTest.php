<?php

use App\Domain\Catalog\Enums\BookingMode;
use App\Domain\Catalog\Models\Facility;
use App\Domain\Content\Services\SiteSettings;
use App\Domain\Event\Models\Event;
use App\Domain\Payment\Models\BankAccount;
use Inertia\Testing\AssertableInertia as Assert;

/**
 * @return array<string, mixed>
 */
function facilityBooking(): array
{
    return [
        'check_in' => now()->addDays(10)->toDateString(),
        'check_out' => now()->addDays(11)->toDateString(),
        'guests' => 2,
        'customer_name' => 'Budi Santoso',
        'customer_phone' => '081234567890',
        'payment_preference' => 'transfer',
        'terms_accepted' => '1',
    ];
}

/**
 * @return array<string, mixed>
 */
function eventRegistration(): array
{
    return [
        'customer_name' => 'Siti Aminah',
        'customer_phone' => '081234567890',
        'participants' => [['name' => 'Peserta 1']],
    ];
}

function turnOffWebBooking(): void
{
    app(SiteSettings::class)->save(['web_booking_enabled' => false]);
}

describe('facilities', function () {
    beforeEach(fn () => BankAccount::factory()->create());

    it('accepts a booking in form mode', function () {
        $facility = Facility::factory()->create(['booking_mode' => BookingMode::Form]);

        $this->post(route('reservations.store', $facility), facilityBooking())->assertSessionHasNoErrors();
    });

    it('rejects whatsapp and info-only facilities', function (BookingMode $mode) {
        $facility = Facility::factory()->create(['booking_mode' => $mode]);

        $this->post(route('reservations.store', $facility), facilityBooking())->assertNotFound();
    })->with([BookingMode::WhatsApp, BookingMode::InfoOnly]);

    it('rejects every form facility while online booking is switched off, and keeps the stored mode', function () {
        $facility = Facility::factory()->create(['booking_mode' => BookingMode::Form]);
        turnOffWebBooking();

        $this->post(route('reservations.store', $facility), facilityBooking())->assertNotFound();

        expect($facility->fresh()->booking_mode)->toBe(BookingMode::Form);
        $this->get(route('facilities.show', $facility))
            ->assertInertia(fn (Assert $page) => $page->where('facility.booking_mode', 'whatsapp'));
    });

    it('defaults new facilities to form mode', function () {
        expect((new Facility)->booking_mode)->toBe(BookingMode::Form);
    });
});

describe('events', function () {
    beforeEach(fn () => BankAccount::factory()->create());

    it('accepts a registration in form mode', function () {
        $event = Event::factory()->create(['booking_mode' => BookingMode::Form]);

        $this->post(route('events.register', $event), eventRegistration())->assertSessionHasNoErrors();
    });

    it('rejects whatsapp and info-only events', function (BookingMode $mode) {
        $event = Event::factory()->create(['booking_mode' => $mode]);

        $this->post(route('events.register', $event), eventRegistration())->assertNotFound();
        expect($event->registrations()->count())->toBe(0);
    })->with([BookingMode::WhatsApp, BookingMode::InfoOnly]);

    it('rejects every form event while online booking is switched off', function () {
        $event = Event::factory()->create(['booking_mode' => BookingMode::Form]);
        turnOffWebBooking();

        $this->post(route('events.register', $event), eventRegistration())->assertNotFound();
        $this->get(route('events.show', $event))
            ->assertInertia(fn (Assert $page) => $page->where('event.booking_mode', 'whatsapp'));
    });

    it('defaults new events to whatsapp mode', function () {
        expect((new Event)->booking_mode)->toBe(BookingMode::WhatsApp);
    });
});

it('keeps online booking on until the managers switch it off', function () {
    expect(app(SiteSettings::class)->webBookingEnabled())->toBeTrue();

    turnOffWebBooking();

    expect(app(SiteSettings::class)->webBookingEnabled())->toBeFalse();
});
