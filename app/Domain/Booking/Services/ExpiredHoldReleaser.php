<?php

namespace App\Domain\Booking\Services;

use App\Domain\Booking\Models\Reservation;
use App\Domain\Catalog\Models\Facility;
use App\Domain\Payment\Actions\TransitionOrderStatus;
use App\Domain\Payment\Enums\OrderStatus;
use App\Domain\Payment\Exceptions\InvalidOrderTransition;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;

/**
 * An unpaid booking past its payment deadline no longer holds its slot (the availability check
 * ignores it), but the PostgreSQL exclusion constraint still sees an active reservation. Before a
 * new booking is written, the expired orders in its way are expired for real, with their history,
 * so the slot is free without waiting for the scheduled orders:expire run.
 */
class ExpiredHoldReleaser
{
    public function __construct(private TransitionOrderStatus $transition) {}

    public function release(Facility $facility, CarbonInterface $startsAt, CarbonInterface $endsAt): int
    {
        $released = 0;

        Reservation::query()
            ->ofPlaceOf($facility)
            ->where('is_active', true)
            ->where('holds_slot', true)
            ->overlapping($startsAt, $endsAt)
            ->whereHas('order', fn (Builder $order) => $order
                ->where('status', OrderStatus::PendingPayment->value)
                ->where('expires_at', '<=', now()))
            ->with('order')
            ->get()
            ->each(function (Reservation $reservation) use (&$released): void {
                try {
                    $this->transition->handle($reservation->order, OrderStatus::Expired, note: 'Payment deadline passed.');
                    $released++;
                } catch (InvalidOrderTransition) {
                    // The order moved on (for example a proof was uploaded) in the meantime.
                }
            });

        return $released;
    }
}
