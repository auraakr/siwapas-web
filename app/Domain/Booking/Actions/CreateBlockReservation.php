<?php

namespace App\Domain\Booking\Actions;

use App\Domain\Booking\DTOs\BlockReservationData;
use App\Domain\Booking\Exceptions\BookingTooSoon;
use App\Domain\Booking\Exceptions\FacilityUnavailable;
use App\Domain\Booking\Models\Reservation;
use App\Domain\Booking\Services\AvailabilityChecker;
use App\Domain\Booking\Services\BlockSchedule;
use App\Domain\Booking\Services\PaymentDeadline;
use App\Domain\Booking\Services\PriceCalculator;
use App\Domain\Catalog\Models\Facility;
use App\Domain\Payment\Actions\CreateOrder;
use App\Domain\Payment\Enums\OrderKind;
use App\Domain\Payment\Exceptions\PaymentNotPossible;
use App\Domain\Payment\Models\Order;
use App\Domain\Payment\Services\PaymentSettings;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

/**
 * Books a facility by the block (gazebos). Same flow as CreateReservation: availability is checked
 * under a row lock on the facility, and the PostgreSQL time-range exclusion constraint is the safety net.
 */
class CreateBlockReservation
{
    private const EXCLUSION_VIOLATION = '23P01';

    public function __construct(
        private AvailabilityChecker $availability,
        private BlockSchedule $schedule,
        private PriceCalculator $prices,
        private CreateOrder $createOrder,
        private PaymentSettings $paymentSettings,
        private PaymentDeadline $paymentDeadline,
    ) {}

    /**
     * @throws BookingTooSoon when too little time is left to pay the down payment
     * @throws FacilityUnavailable when the time is invalid or already taken
     * @throws PaymentNotPossible when no payment method is configured
     */
    public function handle(BlockReservationData $data): Order
    {
        $window = $this->schedule->window($data->date, $data->startTime, $data->blocks);
        $payBefore = $this->paymentDeadline->forStart($window['starts_at']);

        try {
            return DB::transaction(function () use ($data, $window, $payBefore): Order {
                $facility = Facility::query()->whereKey($data->facilityId)->lockForUpdate()->firstOrFail();

                if ($facility->capacity !== null && $data->guests > $facility->capacity) {
                    throw FacilityUnavailable::invalidRequest('Guest count exceeds the facility capacity.');
                }

                if (! $this->availability->isBlockAvailable($facility, $window['starts_at'], $window['ends_at'])) {
                    throw FacilityUnavailable::forDates();
                }

                $price = $this->prices->calculateBlocks($facility, $window['starts_local'], $data->blocks);

                $order = $this->createOrder->handle(
                    OrderKind::Reservation,
                    $data->customer,
                    $price['total'],
                    $this->paymentSettings->downPaymentPercentage(),
                    $payBefore,
                );

                $day = $window['starts_local']->startOfDay();

                Reservation::create([
                    'order_id' => $order->id,
                    'facility_id' => $facility->id,
                    'check_in' => $day->toDateString(),
                    'check_out' => $day->addDay()->toDateString(),
                    'starts_at' => $window['starts_at'],
                    'ends_at' => $window['ends_at'],
                    'guests' => $data->guests,
                    'price_breakdown' => $price['breakdown'],
                    'is_active' => true,
                ]);

                return $order;
            });
        } catch (QueryException $e) {
            if ($e->getCode() === self::EXCLUSION_VIOLATION) {
                throw FacilityUnavailable::forDates();
            }

            throw $e;
        }
    }
}
