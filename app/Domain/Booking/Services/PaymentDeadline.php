<?php

namespace App\Domain\Booking\Services;

use App\Domain\Booking\Exceptions\BookingTooSoon;
use Carbon\CarbonImmutable;

class PaymentDeadline
{
    /**
     * The down payment is due at the end of the hold period, or at the start of the check-in day
     * (Asia/Jakarta) when that comes sooner. Returns the start of the check-in day in UTC, which the
     * order uses to cap its hold period.
     *
     * @throws BookingTooSoon when less than the minimum time to pay would be left
     */
    public function forCheckIn(string $checkIn): CarbonImmutable
    {
        return $this->before(CarbonImmutable::parse($checkIn, config('siwapas.display_timezone'))->startOfDay()->utc(), $checkIn);
    }

    /**
     * The same rule for a block rental: the down payment is due before the rental starts.
     *
     * @throws BookingTooSoon when less than the minimum time to pay would be left
     */
    public function forStart(CarbonImmutable $startsAt): CarbonImmutable
    {
        return $this->before($startsAt->utc(), $startsAt->setTimezone(config('siwapas.display_timezone'))->format('Y-m-d H:i'));
    }

    private function before(CarbonImmutable $cap, string $label): CarbonImmutable
    {
        $deadline = $cap->min(CarbonImmutable::now()->addHours((int) config('siwapas.payment.hold_hours')));

        if (CarbonImmutable::now()->diffInMinutes($deadline, false) < (int) config('siwapas.payment.min_payment_window_minutes')) {
            throw BookingTooSoon::forCheckIn($label);
        }

        return $cap;
    }
}
