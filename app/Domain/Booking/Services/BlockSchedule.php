<?php

namespace App\Domain\Booking\Services;

use App\Domain\Booking\Exceptions\FacilityUnavailable;
use App\Domain\Catalog\Models\Facility;
use Carbon\CarbonImmutable;

/**
 * The rules for facilities rented by time: a start time on a step of start_step_minutes (30 by
 * default), one or more consecutive blocks of the facility's block_hours, or one fixed window, all
 * inside the opening hours and ending by closing time (23.00 WIB). Times are entered in the display
 * time zone (Asia/Jakarta) and handled in UTC. Hours per block, maximum blocks and opening hours
 * come from the facility and fall back to config/siwapas.php.
 */
class BlockSchedule
{
    public function stepMinutes(): int
    {
        return max(1, (int) config('siwapas.block_rental.start_step_minutes'));
    }

    /**
     * @return array{starts_at: CarbonImmutable, ends_at: CarbonImmutable, starts_local: CarbonImmutable, ends_local: CarbonImmutable}
     *
     * @throws FacilityUnavailable when the time is off the step, outside opening hours or too long
     */
    public function window(Facility $facility, string $date, string $startTime, int $blocks): array
    {
        $timezone = (string) config('siwapas.display_timezone');

        if ($blocks < 1 || $blocks > $facility->maxBlocks()) {
            throw FacilityUnavailable::invalidRequest('The number of blocks is not allowed.');
        }

        if (! preg_match('/^([01]\d|2[0-3]):([0-5]\d)$/', $startTime, $match) || ((int) $match[1] * 60 + (int) $match[2]) % $this->stepMinutes() !== 0) {
            throw FacilityUnavailable::invalidRequest('The start time is not one of the offered times.');
        }

        $start = CarbonImmutable::parse("{$date} {$startTime}", $timezone);
        $end = $start->addHours($blocks * $facility->blockHours());

        return $this->inside($facility, $start, $end);
    }

    /**
     * One fixed window across the facility's own booking hours (Full Day stage: 08:00 to 18:00).
     *
     * @return array{starts_at: CarbonImmutable, ends_at: CarbonImmutable, starts_local: CarbonImmutable, ends_local: CarbonImmutable}
     */
    public function fixedWindow(Facility $facility, string $date): array
    {
        $timezone = (string) config('siwapas.display_timezone');
        $day = CarbonImmutable::parse($date, $timezone)->startOfDay();

        return $this->inside($facility, $day->setHour($facility->openHour()), $day->setHour($facility->closeHour()));
    }

    /**
     * The start times (HH:MM) that still fit the given number of blocks before closing.
     *
     * @return list<string>
     */
    public function startTimes(Facility $facility, int $blocks): array
    {
        $times = [];
        $last = $facility->closeHour() * 60 - $blocks * $facility->blockHours() * 60;

        for ($minute = $facility->openHour() * 60; $minute <= $last; $minute += $this->stepMinutes()) {
            $times[] = sprintf('%02d:%02d', intdiv($minute, 60), $minute % 60);
        }

        return $times;
    }

    /**
     * @return array{starts_at: CarbonImmutable, ends_at: CarbonImmutable, starts_local: CarbonImmutable, ends_local: CarbonImmutable}
     */
    private function inside(Facility $facility, CarbonImmutable $start, CarbonImmutable $end): array
    {
        $opens = $start->startOfDay()->setHour($facility->openHour());
        $closes = $start->startOfDay()->setHour($facility->closeHour());

        if ($start->lt($opens) || $end->gt($closes) || $end->lte($start)) {
            throw FacilityUnavailable::invalidRequest('The rental must be inside the opening hours.');
        }

        return [
            'starts_at' => $start->utc(),
            'ends_at' => $end->utc(),
            'starts_local' => $start,
            'ends_local' => $end,
        ];
    }
}
