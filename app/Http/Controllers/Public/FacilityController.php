<?php

namespace App\Http\Controllers\Public;

use App\Domain\Booking\Exceptions\BookingTooSoon;
use App\Domain\Booking\Exceptions\FacilityUnavailable;
use App\Domain\Booking\Models\Reservation;
use App\Domain\Booking\Services\AvailabilityChecker;
use App\Domain\Booking\Services\BlockSchedule;
use App\Domain\Booking\Services\PaymentDeadline;
use App\Domain\Booking\Services\PriceCalculator;
use App\Domain\Catalog\Enums\RentalUnit;
use App\Domain\Catalog\Models\Facility;
use App\Domain\Catalog\Services\BookingChannel;
use App\Domain\Payment\Services\DownPaymentCalculator;
use App\Domain\Payment\Services\PaymentSettings;
use App\Http\Controllers\Controller;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class FacilityController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('public/facilities/index', [
            'facilities' => Facility::query()
                ->where('is_active', true)
                ->orderBy('sort_order')
                ->get()
                ->map(fn (Facility $facility): array => [
                    'slug' => $facility->slug,
                    'name' => $facility->name,
                    'description' => $facility->description,
                    'capacity' => $facility->capacity,
                    'base_price' => $facility->base_price,
                    'price_label' => $facility->price_label ?: null,
                    'booking_mode' => app(BookingChannel::class)->effective($facility)->value,
                    'unit' => $facility->unit->value,
                ]),
        ]);
    }

    public function show(Request $request, Facility $facility, PaymentSettings $paymentSettings, BlockSchedule $schedule): Response
    {
        abort_unless($facility->is_active, 404);

        $timezone = (string) config('siwapas.display_timezone');
        $today = now($timezone)->toDateString();
        $isBlock = $facility->unit === RentalUnit::Block;

        return Inertia::render('public/facilities/show', [
            'facility' => [
                'slug' => $facility->slug,
                'name' => $facility->name,
                'description' => $facility->description,
                'capacity' => $facility->capacity,
                'base_price' => $facility->base_price,
                'price_label' => $facility->price_label ?: null,
                'booking_mode' => app(BookingChannel::class)->effective($facility)->value,
                'unit' => $facility->unit->value,
                'rules' => $facility->rules,
            ],
            'block' => $isBlock ? [
                'hours' => $schedule->blockHours(),
                'max_blocks' => $schedule->maxBlocks(),
                'open_hour' => $schedule->openHour(),
                'close_hour' => $schedule->closeHour(),
            ] : null,
            'dp_percentage' => $paymentSettings->downPaymentPercentage(),
            'unavailable' => [
                ...Reservation::query()
                    ->where('facility_id', $facility->id)
                    ->where('is_active', true)
                    ->whereNull('starts_at')
                    ->whereDate('check_out', '>', $today)
                    ->get()
                    ->map(fn (Reservation $reservation): array => [
                        'from' => $reservation->check_in->toDateString(),
                        'to' => $reservation->check_out->toDateString(),
                    ]),
            ],
            // Block rentals: the booked time ranges (Asia/Jakarta wall-clock, 'Y-m-d H:i') that have not ended yet.
            'unavailable_slots' => $isBlock
                ? Reservation::query()
                    ->where('facility_id', $facility->id)
                    ->where('is_active', true)
                    ->where('ends_at', '>', now())
                    ->orderBy('starts_at')
                    ->get()
                    ->map(fn (Reservation $reservation): array => [
                        'from' => $reservation->starts_at?->setTimezone($timezone)->format('Y-m-d H:i'),
                        'to' => $reservation->ends_at?->setTimezone($timezone)->format('Y-m-d H:i'),
                    ])
                    ->all()
                : [],
            // Requested by the booking form (partial reload) once both dates are picked.
            'quote' => Inertia::optional(fn (): ?array => $this->quote($request, $facility, $paymentSettings)),
        ]);
    }

    /**
     * The price breakdown shown before submitting: full price, the down payment due now and the rest.
     * Block rentals are quoted from date, start_time and blocks; the others from check_in and check_out.
     *
     * @return array{nights: int, hours: int|null, total: int, dp_percentage: int, dp_amount: int, remaining_amount: int, available: bool, too_soon: bool}|null
     */
    private function quote(Request $request, Facility $facility, PaymentSettings $paymentSettings): ?array
    {
        if ($facility->unit === RentalUnit::Block) {
            return $this->blockQuote($request, $facility, $paymentSettings);
        }

        $checkIn = $request->query('check_in');
        $checkOut = $request->query('check_out');

        if (! is_string($checkIn) || ! is_string($checkOut)
            || ! preg_match('/^\d{4}-\d{2}-\d{2}$/', $checkIn) || ! preg_match('/^\d{4}-\d{2}-\d{2}$/', $checkOut)
            || $checkOut <= $checkIn) {
            return null;
        }

        $from = CarbonImmutable::parse($checkIn);
        $to = CarbonImmutable::parse($checkOut);

        // Keep the preview cheap and bounded.
        if ($from->diffInDays($to) > 60) {
            return null;
        }

        $price = app(PriceCalculator::class)->calculate($facility, $from, $to);
        $percentage = $paymentSettings->downPaymentPercentage();
        $split = app(DownPaymentCalculator::class)->split($price['total'], $percentage);

        try {
            app(PaymentDeadline::class)->forCheckIn($checkIn);
            $tooSoon = false;
        } catch (BookingTooSoon) {
            $tooSoon = true;
        }

        return [
            'nights' => count($price['breakdown']),
            'hours' => null,
            'total' => $price['total'],
            'dp_percentage' => $percentage,
            'dp_amount' => $split['dp_amount'],
            'remaining_amount' => $split['remaining_amount'],
            'available' => app(AvailabilityChecker::class)->isAvailable($facility, $from, $to),
            'too_soon' => $tooSoon,
        ];
    }

    /**
     * @return array{nights: int, hours: int|null, total: int, dp_percentage: int, dp_amount: int, remaining_amount: int, available: bool, too_soon: bool}|null
     */
    private function blockQuote(Request $request, Facility $facility, PaymentSettings $paymentSettings): ?array
    {
        $date = $request->query('date');
        $startTime = $request->query('start_time');
        $blocks = $request->query('blocks');

        if (! is_string($date) || ! preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)
            || ! is_string($startTime) || ! is_numeric($blocks)) {
            return null;
        }

        $schedule = app(BlockSchedule::class);

        try {
            $window = $schedule->window($date, $startTime, (int) $blocks);
        } catch (FacilityUnavailable) {
            return null;
        }

        $price = app(PriceCalculator::class)->calculateBlocks($facility, $window['starts_local'], (int) $blocks);
        $percentage = $paymentSettings->downPaymentPercentage();
        $split = app(DownPaymentCalculator::class)->split($price['total'], $percentage);

        try {
            app(PaymentDeadline::class)->forStart($window['starts_at']);
            $tooSoon = false;
        } catch (BookingTooSoon) {
            $tooSoon = true;
        }

        return [
            'nights' => count($price['breakdown']),
            'hours' => (int) $blocks * $schedule->blockHours(),
            'total' => $price['total'],
            'dp_percentage' => $percentage,
            'dp_amount' => $split['dp_amount'],
            'remaining_amount' => $split['remaining_amount'],
            'available' => app(AvailabilityChecker::class)->isBlockAvailable($facility, $window['starts_at'], $window['ends_at']),
            'too_soon' => $tooSoon,
        ];
    }
}
