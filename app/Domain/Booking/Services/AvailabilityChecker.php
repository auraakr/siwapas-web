<?php

namespace App\Domain\Booking\Services;

use App\Domain\Booking\Models\Reservation;
use App\Domain\Catalog\Enums\RentalUnit;
use App\Domain\Catalog\Models\BlockedDate;
use App\Domain\Catalog\Models\Facility;
use App\Domain\Catalog\Services\BookingChannel;
use Carbon\CarbonInterface;

class AvailabilityChecker
{
    /**
     * A stay occupies the nights from check-in up to, but excluding, check-out.
     * Blocked dates are inclusive on both ends.
     */
    public function isAvailable(Facility $facility, CarbonInterface $checkIn, CarbonInterface $checkOut): bool
    {
        if (! $facility->is_active || ! app(BookingChannel::class)->acceptsForm($facility) || $facility->unit !== RentalUnit::Day) {
            return false;
        }

        $lastNight = $checkOut->toImmutable()->subDay()->toDateString();

        $blocked = BlockedDate::query()
            ->where('facility_id', $facility->id)
            ->whereDate('starts_on', '<=', $lastNight)
            ->whereDate('ends_on', '>=', $checkIn->toDateString())
            ->exists();

        if ($blocked) {
            return false;
        }

        return ! Reservation::query()
            ->where('facility_id', $facility->id)
            ->where('is_active', true)
            ->whereDate('check_in', '<', $checkOut->toDateString())
            ->whereDate('check_out', '>', $checkIn->toDateString())
            ->exists();
    }

    /**
     * A block rental occupies the time from start up to, but excluding, end. Another booking may start
     * exactly when this one ends. Blocked dates close every block that touches them.
     */
    public function isBlockAvailable(Facility $facility, CarbonInterface $startsAt, CarbonInterface $endsAt): bool
    {
        if (! $facility->is_active || ! app(BookingChannel::class)->acceptsForm($facility) || $facility->unit !== RentalUnit::Block) {
            return false;
        }

        $timezone = (string) config('siwapas.display_timezone');
        $firstDay = $startsAt->toImmutable()->setTimezone($timezone)->toDateString();
        $lastDay = $endsAt->toImmutable()->subSecond()->setTimezone($timezone)->toDateString();

        $blocked = BlockedDate::query()
            ->where('facility_id', $facility->id)
            ->whereDate('starts_on', '<=', $lastDay)
            ->whereDate('ends_on', '>=', $firstDay)
            ->exists();

        if ($blocked) {
            return false;
        }

        return ! Reservation::query()
            ->where('facility_id', $facility->id)
            ->where('is_active', true)
            ->where('starts_at', '<', $endsAt->toImmutable()->utc())
            ->where('ends_at', '>', $startsAt->toImmutable()->utc())
            ->exists();
    }
}
