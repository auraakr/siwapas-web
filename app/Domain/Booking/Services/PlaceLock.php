<?php

namespace App\Domain\Booking\Services;

use App\Domain\Catalog\Models\BookableResource;
use App\Domain\Catalog\Models\Facility;

/**
 * Serialises bookings of the same place. Must run inside a transaction: it locks the resource row
 * (shared by every facility that rents the same place) and then the facility row, so two requests
 * can never check and book the same time at once. The lock works on PostgreSQL and MySQL alike.
 */
class PlaceLock
{
    public function lock(int $facilityId): Facility
    {
        $resourceId = Facility::query()->whereKey($facilityId)->value('resource_id');

        if ($resourceId !== null) {
            BookableResource::query()->whereKey($resourceId)->lockForUpdate()->first();
        }

        return Facility::query()->whereKey($facilityId)->lockForUpdate()->firstOrFail();
    }
}
