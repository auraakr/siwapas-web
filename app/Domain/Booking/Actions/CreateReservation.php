<?php

namespace App\Domain\Booking\Actions;

use App\Domain\Booking\DTOs\ReservationData;
use App\Domain\Booking\Exceptions\FacilityUnavailable;
use App\Domain\Booking\Models\Reservation;
use App\Domain\Booking\Services\AvailabilityChecker;
use App\Domain\Booking\Services\ExpiredHoldReleaser;
use App\Domain\Booking\Services\PaymentDeadline;
use App\Domain\Booking\Services\PlaceLock;
use App\Domain\Booking\Services\PriceCalculator;
use App\Domain\Catalog\Enums\BookingUnit;
use App\Domain\Catalog\Models\Facility;
use App\Domain\Payment\Actions\CreateOrder;
use App\Domain\Payment\Enums\OrderKind;
use App\Domain\Payment\Models\Order;
use App\Domain\Payment\Services\PaymentSettings;
use Carbon\CarbonImmutable;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

class CreateReservation
{
    private const EXCLUSION_VIOLATION = '23P01';

    public function __construct(
        private AvailabilityChecker $availability,
        private PriceCalculator $prices,
        private CreateOrder $createOrder,
        private PaymentSettings $paymentSettings,
        private PaymentDeadline $paymentDeadline,
        private PlaceLock $placeLock,
        private ExpiredHoldReleaser $releaser,
    ) {}

    /**
     * Books whole days (per day or per person). Availability is checked under a lock on the place (its
     * resource, shared by every facility that rents it); the PostgreSQL exclusion constraints are the
     * final safety net. Facilities that do not check availability are never refused for overlapping.

     *
     * The order asks for a down payment (percentage from the payment settings, snapshotted on the
     * order) that is due within the hold period but no later than the start of the check-in day.
     */
    public function handle(ReservationData $data): Order
    {
        $today = now(config('siwapas.display_timezone'))->toDateString();

        if ($data->checkIn->toDateString() < $today) {
            throw FacilityUnavailable::invalidRequest('Check-in date is in the past.');
        }

        if ($data->checkOut->toDateString() <= $data->checkIn->toDateString()) {
            throw FacilityUnavailable::invalidRequest('Check-out must be after check-in.');
        }

        $payBefore = $this->paymentDeadline->forCheckIn($data->checkIn->toDateString());

        try {
            return DB::transaction(function () use ($data, $payBefore): Order {
                $facility = $this->placeLock->lock($data->facilityId);

                if (! $facility->booking_unit->isWholeDay()) {
                    throw FacilityUnavailable::invalidRequest('This facility is not rented by the day.');
                }

                if ($facility->capacity !== null && $data->guests > $facility->capacity) {
                    throw FacilityUnavailable::invalidRequest('Guest count exceeds the facility capacity.');
                }

                $timezone = (string) config('siwapas.display_timezone');
                $startsAt = CarbonImmutable::parse($data->checkIn->toDateString(), $timezone)->startOfDay()->utc();
                $endsAt = CarbonImmutable::parse($data->checkOut->toDateString(), $timezone)->startOfDay()->utc();

                if ($facility->checks_availability) {
                    $this->releaser->release($facility, $startsAt, $endsAt);
                }

                if (! $this->availability->isAvailable($facility, $data->checkIn, $data->checkOut)) {
                    throw FacilityUnavailable::forDates();
                }

                $price = $facility->booking_unit === BookingUnit::PerPerson
                    ? $this->prices->calculatePerPerson($facility, $data->checkIn, $data->checkOut, $data->guests)
                    : $this->prices->calculate($facility, $data->checkIn, $data->checkOut);

                $order = $this->createOrder->handle(
                    OrderKind::Reservation,
                    $data->customer,
                    $price['total'],
                    $this->paymentSettings->downPaymentPercentage(),
                    $payBefore,
                );

                Reservation::create([
                    'order_id' => $order->id,
                    'facility_id' => $facility->id,
                    'resource_id' => $facility->resource_id,
                    'holds_slot' => $facility->checks_availability,
                    'is_all_day' => true,
                    'activity' => $data->activity,
                    'other_facilities' => $data->otherFacilities,
                    'arrival_time' => $data->arrivalTime,
                    'departure_time' => $data->departureTime,
                    'check_in' => $data->checkIn->toDateString(),
                    'check_out' => $data->checkOut->toDateString(),
                    'starts_at' => $startsAt,
                    'ends_at' => $endsAt,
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
