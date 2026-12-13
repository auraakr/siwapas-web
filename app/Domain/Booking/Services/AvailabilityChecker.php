<?php

namespace App\Domain\Booking\Services;

use App\Domain\Booking\Models\Reservation;
use App\Domain\Catalog\Models\BlockedDate;
use App\Domain\Catalog\Models\Facility;
use App\Domain\Catalog\Services\BookingChannel;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Collection;

/**
 * Whether a facility can be booked for a time range. Every booking is a time range (a whole-day
 * rental runs midnight to midnight), and facilities that share a resource compete for the same time.
 * Facilities that do not check availability (camping, BBQ, hiking, ...) are only refused on
 * blocked dates.
 */
class AvailabilityChecker
{
    public function __construct(private BookingChannel $channel) {}

    /**
     * A stay occupies the nights from check-in up to, but excluding, check-out.
     * Blocked dates are inclusive on both ends.
     */
    public function isAvailable(Facility $facility, CarbonInterface $checkIn, CarbonInterface $checkOut): bool
    {
        if (! $facility->booking_unit->isWholeDay()) {
            return false;
        }

        $timezone = (string) config('siwapas.display_timezone');

        return $this->isSlotAvailable(
            $facility,
            CarbonImmutable::parse($checkIn->toDateString(), $timezone)->startOfDay()->utc(),
            CarbonImmutable::parse($checkOut->toDateString(), $timezone)->startOfDay()->utc(),
        );
    }

    /**
     * A timed rental occupies the time from start up to, but excluding, end. Another booking may start
     * exactly when this one ends. Blocked dates close every rental that touches them.
     */
    public function isBlockAvailable(Facility $facility, CarbonInterface $startsAt, CarbonInterface $endsAt): bool
    {
        if (! $facility->booking_unit->isTimed()) {
            return false;
        }

        return $this->isSlotAvailable($facility, $startsAt, $endsAt);
    }

    /**
     * The time ranges of the same place that are taken and not over yet, for the public schedule.
     *
     * @return Collection<int, Reservation>
     */
    public function takenFrom(Facility $facility, CarbonInterface $from): Collection
    {
        if (! $facility->checks_availability) {
            return new Collection;
        }

        return Reservation::query()
            ->holdingSlot()
            ->ofPlaceOf($facility)
            ->where('ends_at', '>', $from)
            ->orderBy('starts_at')
            ->get();
    }

    private function isSlotAvailable(Facility $facility, CarbonInterface $startsAt, CarbonInterface $endsAt): bool
    {
        if (! $facility->is_active || ! $this->channel->acceptsForm($facility)) {
            return false;
        }

        $timezone = (string) config('siwapas.display_timezone');
        $firstDay = $startsAt->toImmutable()->setTimezone($timezone)->toDateString();
        $lastDay = $endsAt->toImmutable()->subSecond()->setTimezone($timezone)->toDateString();

        $blocked = BlockedDate::query()
            ->whereIn('facility_id', $this->placeFacilityIds($facility))
            ->whereDate('starts_on', '<=', $lastDay)
            ->whereDate('ends_on', '>=', $firstDay)
            ->exists();

        if ($blocked) {
            return false;
        }

        if (! $facility->checks_availability) {
            return true;
        }

        return ! Reservation::query()
            ->holdingSlot()
            ->ofPlaceOf($facility)
            ->overlapping($startsAt, $endsAt)
            ->exists();
    }

    /**
     * The facility and the other facilities that rent the same resource.
     *
     * @return list<int>
     */
    private function placeFacilityIds(Facility $facility): array
    {
        if ($facility->resource_id === null) {
            return [$facility->id];
        }

        return array_values(Facility::query()->where('resource_id', $facility->resource_id)->pluck('id')->map(fn ($id): int => (int) $id)->all());
    }
}
