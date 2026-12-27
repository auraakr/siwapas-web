<?php

namespace App\Domain\Booking\Actions;

use App\Domain\Booking\DTOs\BlockReservationData;
use App\Domain\Booking\Exceptions\BookingTooSoon;
use App\Domain\Booking\Exceptions\FacilityUnavailable;
use App\Domain\Booking\Models\Reservation;
use App\Domain\Booking\Services\AvailabilityChecker;
use App\Domain\Booking\Services\BlockSchedule;
use App\Domain\Booking\Services\ExpiredHoldReleaser;
use App\Domain\Booking\Services\PaymentDeadline;
use App\Domain\Booking\Services\PlaceLock;
use App\Domain\Booking\Services\PriceCalculator;
use App\Domain\Catalog\Enums\BookingUnit;
use App\Domain\Catalog\Models\Facility;
use App\Domain\Payment\Actions\CreateOrder;
use App\Domain\Payment\Enums\OrderKind;
use App\Domain\Payment\Exceptions\PaymentNotPossible;
use App\Domain\Payment\Models\Order;
use App\Domain\Payment\Services\PaymentSettings;
use Carbon\CarbonImmutable;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

/**
 * Books a facility by time: by the block (gazebos, Half Day) or as one fixed window (Full Day).
 * Availability is checked under a lock on the place (its resource, shared by every facility that
 * rents it), and the PostgreSQL time-range exclusion constraints are the safety net.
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
        private PlaceLock $placeLock,
        private ExpiredHoldReleaser $releaser,
    ) {}

    /**
     * @throws BookingTooSoon when too little time is left to pay the down payment
     * @throws FacilityUnavailable when the time is invalid or already taken
     * @throws PaymentNotPossible when no payment method is configured
     */
    public function handle(BlockReservationData $data): Order
    {
        $facility = Facility::query()->findOrFail($data->facilityId);

        if (! $facility->booking_unit->isTimed()) {
            throw FacilityUnavailable::invalidRequest('This facility is not rented by time.');
        }

        $window = $this->windowFor($facility, $data);
        $payBefore = $this->paymentDeadline->forStart($window['starts_at']);

        try {
            return DB::transaction(function () use ($data, $window, $payBefore): Order {
                $facility = $this->placeLock->lock($data->facilityId);

                if ($facility->capacity !== null && $data->guests > $facility->capacity) {
                    throw FacilityUnavailable::invalidRequest('Guest count exceeds the facility capacity.');
                }

                if ($facility->checks_availability) {
                    $this->releaser->release($facility, $window['starts_at'], $window['ends_at']);
                }

                if (! $this->availability->isBlockAvailable($facility, $window['starts_at'], $window['ends_at'])) {
                    throw FacilityUnavailable::forDates();
                }

                $price = $facility->booking_unit === BookingUnit::FixedWindow
                    ? $this->prices->calculateFixedWindow($facility, $window['starts_local']->startOfDay())
                    : $this->prices->calculateBlocks($facility, $window['starts_local'], $data->blocks);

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
                    'resource_id' => $facility->resource_id,
                    'holds_slot' => $facility->checks_availability,
                    'is_all_day' => false,
                    'activity' => $data->activity,
                    'other_facilities' => $data->otherFacilities,
                    'arrival_time' => $data->arrivalTime,
                    'departure_time' => $data->departureTime,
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

    /**
     * @return array{starts_at: CarbonImmutable, ends_at: CarbonImmutable, starts_local: CarbonImmutable, ends_local: CarbonImmutable}
     */
    private function windowFor(Facility $facility, BlockReservationData $data): array
    {
        return $facility->booking_unit === BookingUnit::FixedWindow
            ? $this->schedule->fixedWindow($facility, $data->date)
            : $this->schedule->window($facility, $data->date, $data->startTime, $data->blocks);
    }
}
