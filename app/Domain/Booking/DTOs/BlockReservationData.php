<?php

namespace App\Domain\Booking\DTOs;

use App\Domain\Payment\DTOs\CustomerData;

/**
 * A timed rental: the date and start time are Asia/Jakarta and $blocks consecutive blocks follow. For a fixed
 * window (Full Day) only the date matters; the start time and blocks are ignored.
 */
final readonly class BlockReservationData
{
    public function __construct(
        public int $facilityId,
        public string $date,
        public string $startTime,
        public int $blocks,
        public int $guests,
        public CustomerData $customer,
        public ?string $activity = null,
        public ?string $otherFacilities = null,
        public ?string $arrivalTime = null,
        public ?string $departureTime = null,
    ) {}
}
