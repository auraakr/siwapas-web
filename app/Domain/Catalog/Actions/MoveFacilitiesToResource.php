<?php

namespace App\Domain\Catalog\Actions;

use App\Domain\Booking\Models\Reservation;
use App\Domain\Catalog\Exceptions\ResourceMoveConflict;
use App\Domain\Catalog\Models\BookableResource;
use App\Domain\Catalog\Models\Facility;
use Illuminate\Support\Facades\DB;

/**
 * Moves facilities to another bookable resource and keeps reservations.resource_id in step, in one
 * transaction. Nothing moves when an active reservation of a moving facility overlaps one already in
 * the target (expired unpaid holds and non-blocking reservations are ignored).
 */
class MoveFacilitiesToResource
{
    /**
     * Reservations that would overlap after the move, without changing anything.
     *
     * @param  list<int>  $facilityIds
     * @return list<string>
     */
    public function conflicts(array $facilityIds, ?BookableResource $target): array
    {
        if ($target === null || $facilityIds === []) {
            return [];
        }

        $moving = Reservation::query()->holdingSlot()->whereIn('facility_id', $facilityIds)->orderBy('starts_at')->get();
        $existing = Reservation::query()->holdingSlot()->where('resource_id', $target->id)
            ->whereNotIn('facility_id', $facilityIds)->orderBy('starts_at')->get();

        $conflicts = [];

        foreach ($moving as $mine) {
            foreach ($existing as $theirs) {
                if ($mine->starts_at !== null && $mine->ends_at !== null && $theirs->starts_at !== null && $theirs->ends_at !== null
                    && $mine->starts_at < $theirs->ends_at && $mine->ends_at > $theirs->starts_at) {
                    $conflicts[] = "reservation #{$mine->id} overlaps reservation #{$theirs->id} ({$mine->starts_at->toDateTimeString()} UTC)";
                }
            }
        }

        return $conflicts;
    }

    /**
     * @param  list<int>  $facilityIds
     * @return int Number of reservations moved with the facilities.
     *
     * @throws ResourceMoveConflict
     */
    public function handle(array $facilityIds, ?BookableResource $target): int
    {
        return DB::transaction(function () use ($facilityIds, $target): int {
            if ($target !== null) {
                BookableResource::query()->whereKey($target->id)->lockForUpdate()->first();
            }

            Facility::query()->whereIn('id', $facilityIds)->lockForUpdate()->get();

            $conflicts = $this->conflicts($facilityIds, $target);

            if ($conflicts !== []) {
                throw new ResourceMoveConflict($conflicts);
            }

            Facility::query()->whereIn('id', $facilityIds)->update(['resource_id' => $target?->id]);

            return Reservation::query()->whereIn('facility_id', $facilityIds)->update(['resource_id' => $target?->id]);
        });
    }
}
