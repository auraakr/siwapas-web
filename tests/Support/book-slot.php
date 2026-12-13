<?php

/**
 * Helper for the PostgreSQL concurrency test: boots the app and books one Half Day, then prints
 * "ok" or "taken". Arguments: facility id, date, start time.
 */

use App\Domain\Booking\Actions\CreateBlockReservation;
use App\Domain\Booking\DTOs\BlockReservationData;
use App\Domain\Booking\Exceptions\FacilityUnavailable;
use App\Domain\Payment\DTOs\CustomerData;
use Illuminate\Contracts\Console\Kernel;

require __DIR__.'/../../vendor/autoload.php';

$app = require __DIR__.'/../../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

[, $facilityId, $date, $startTime] = $argv;

try {
    $app->make(CreateBlockReservation::class)->handle(new BlockReservationData(
        facilityId: (int) $facilityId,
        date: $date,
        startTime: $startTime,
        blocks: 1,
        guests: 5,
        customer: new CustomerData('Parallel', '081234567890', null),
    ));

    echo 'ok';
} catch (FacilityUnavailable) {
    echo 'taken';
}
