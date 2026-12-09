<?php

namespace App\Domain\Booking\DTOs;

use App\Domain\Payment\DTOs\CustomerData;

/**
 * A rental by the block: the date and start time are Asia/Jakarta, $blocks consecutive blocks follow.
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
    ) {}
}
