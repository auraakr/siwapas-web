<?php

namespace App\Domain\Booking\Services;

use App\Domain\Booking\Exceptions\FacilityUnavailable;
use Carbon\CarbonImmutable;

/**
 * The rules for facilities rented by the block (gazebos): a start time on the hour, one or more
 * consecutive blocks of block_hours each, inside the opening hours. Times are entered in the display
 * time zone (Asia/Jakarta) and handled in UTC.
 */
class BlockSchedule
{
    public function blockHours(): int
    {
        return (int) config('siwapas.block_rental.block_hours');
    }

    public function maxBlocks(): int
    {
        return (int) config('siwapas.block_rental.max_blocks');
    }

    public function openHour(): int
    {
        return (int) config('siwapas.block_rental.open_hour');
    }

    public function closeHour(): int
    {
        return (int) config('siwapas.block_rental.close_hour');
    }

    /**
     * @return array{starts_at: CarbonImmutable, ends_at: CarbonImmutable, starts_local: CarbonImmutable, ends_local: CarbonImmutable}
     *
     * @throws FacilityUnavailable when the time is not on the hour, outside opening hours or too long
     */
    public function window(string $date, string $startTime, int $blocks): array
    {
        $timezone = (string) config('siwapas.display_timezone');

        if ($blocks < 1 || $blocks > $this->maxBlocks()) {
            throw FacilityUnavailable::invalidRequest('The number of blocks is not allowed.');
        }

        if (! preg_match('/^([01]\d|2[0-3]):00$/', $startTime)) {
            throw FacilityUnavailable::invalidRequest('The start time must be on the hour.');
        }

        $start = CarbonImmutable::parse("{$date} {$startTime}", $timezone);
        $end = $start->addHours($blocks * $this->blockHours());

        $opens = $start->startOfDay()->setHour($this->openHour());
        $closes = $start->startOfDay()->setHour($this->closeHour());

        if ($start->lt($opens) || $end->gt($closes)) {
            throw FacilityUnavailable::invalidRequest('The rental must be inside the opening hours.');
        }

        return [
            'starts_at' => $start->utc(),
            'ends_at' => $end->utc(),
            'starts_local' => $start,
            'ends_local' => $end,
        ];
    }

    /**
     * The start times (HH:00) that still fit the given number of blocks before closing.
     *
     * @return list<string>
     */
    public function startTimes(int $blocks): array
    {
        $times = [];
        $last = $this->closeHour() - $blocks * $this->blockHours();

        for ($hour = $this->openHour(); $hour <= $last; $hour++) {
            $times[] = sprintf('%02d:00', $hour);
        }

        return $times;
    }
}
