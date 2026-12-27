<?php

namespace App\Http\Controllers\Public;

use App\Domain\Booking\Exceptions\BookingTooSoon;
use App\Domain\Booking\Exceptions\FacilityUnavailable;
use App\Domain\Booking\Services\AvailabilityChecker;
use App\Domain\Booking\Services\BlockSchedule;
use App\Domain\Booking\Services\BookingFormSettings;
use App\Domain\Booking\Services\PaymentDeadline;
use App\Domain\Booking\Services\PriceCalculator;
use App\Domain\Catalog\Actions\ListBusinessUnits;
use App\Domain\Catalog\Enums\BookingUnit;
use App\Domain\Catalog\Models\Facility;
use App\Domain\Catalog\Services\BookingChannel;
use App\Domain\Catalog\Services\FacilityPresenter;
use App\Domain\Payment\Services\DownPaymentCalculator;
use App\Domain\Payment\Services\PaymentSettings;
use App\Http\Controllers\Controller;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class FacilityController extends Controller
{
    /**
     * Rentable facilities and the supporting business units share one page; `?tab=unit-usaha` opens
     * the business units tab directly.
     */
    public function index(Request $request, FacilityPresenter $presenter, ListBusinessUnits $listBusinessUnits): Response
    {
        return Inertia::render('public/facilities/index', [
            'tab' => $request->query('tab') === 'unit-usaha' ? 'unit-usaha' : 'fasilitas',
            'business_units' => $listBusinessUnits->handle(),
            'facilities' => Facility::query()
                ->with('media')
                ->where('is_active', true)
                ->orderBy('sort_order')
                ->orderBy('id')
                ->get()
                ->map(fn (Facility $facility): array => $presenter->card($facility))
                ->values(),
        ]);
    }

    public function show(Request $request, Facility $facility, PaymentSettings $paymentSettings, BlockSchedule $schedule, AvailabilityChecker $availability, FacilityPresenter $presenter): Response
    {
        abort_unless($facility->is_active, 404);

        $timezone = (string) config('siwapas.display_timezone');
        $parts = $presenter->describe($facility->description);
        $unit = $facility->booking_unit;
        $taken = $availability->takenFrom($facility, now());

        return Inertia::render('public/facilities/show', [
            'facility' => [
                'slug' => $facility->slug,
                'name' => $facility->name,
                'description' => $parts['intro'],
                'details' => $parts['details'],
                'images' => $presenter->images($facility),
                'capacity' => $facility->capacity,
                'base_price' => $facility->base_price,
                'price_label' => $facility->price_label ?: null,
                'booking_mode' => app(BookingChannel::class)->effective($facility)->value,
                'unit' => $facility->unit->value,
                'booking_unit' => $unit->value,
                'block_hours' => $facility->blockHours(),
                'checks_availability' => $facility->checks_availability,
                'requires_activity' => $facility->requires_activity,
                'rules' => $facility->rules,
            ],
            'block' => $unit === BookingUnit::PerBlock ? [
                'hours' => $facility->blockHours(),
                'max_blocks' => $facility->maxBlocks(),
                'open_hour' => $facility->openHour(),
                'close_hour' => $facility->closeHour(),
                'step_minutes' => $schedule->stepMinutes(),
                'start_times' => $schedule->startTimes($facility, 1),
            ] : null,
            'window' => $unit === BookingUnit::FixedWindow ? [
                'open_hour' => $facility->openHour(),
                'close_hour' => $facility->closeHour(),
            ] : null,
            'dp_percentage' => $paymentSettings->downPaymentPercentage(),
            'booking_form' => [
                'fields' => app(BookingFormSettings::class)->fields(),
                'terms' => app(BookingFormSettings::class)->terms(app()->getLocale()),
            ],
            // Whole-day reservations as date ranges (check-out exclusive).
            'unavailable' => $taken
                ->filter(fn ($reservation): bool => $reservation->is_all_day)
                ->map(fn ($reservation): array => [
                    'from' => $reservation->check_in->toDateString(),
                    'to' => $reservation->check_out->toDateString(),
                ])
                ->values(),
            // Timed reservations: the booked ranges (Asia/Jakarta wall-clock, 'Y-m-d H:i') that have not ended yet.
            'unavailable_slots' => $taken
                ->reject(fn ($reservation): bool => $reservation->is_all_day)
                ->map(fn ($reservation): array => [
                    'from' => $reservation->starts_at?->setTimezone($timezone)->format('Y-m-d H:i'),
                    'to' => $reservation->ends_at?->setTimezone($timezone)->format('Y-m-d H:i'),
                ])
                ->values()
                ->all(),
            // Requested by the booking form (partial reload) once the schedule is picked.
            'quote' => Inertia::optional(fn (): ?array => $this->quote($request, $facility, $paymentSettings)),
        ]);
    }

    /**
     * The price breakdown shown before submitting: full price, the down payment due now and the rest.
     * Timed rentals are quoted from date, start_time and blocks; per-day and per-person rentals from
     * check_in and check_out, or from date and days.
     *
     * @return array{nights: int, hours: int|null, total: int, dp_percentage: int, dp_amount: int, remaining_amount: int, available: bool, too_soon: bool}|null
     */
    private function quote(Request $request, Facility $facility, PaymentSettings $paymentSettings): ?array
    {
        if ($facility->booking_unit->isTimed()) {
            return $this->timedQuote($request, $facility, $paymentSettings);
        }

        $range = $this->dayRange($request, $facility);

        if ($range === null) {
            return null;
        }

        [$from, $to] = $range;

        // Keep the preview cheap and bounded.
        if ($from->diffInDays($to) > 60) {
            return null;
        }

        $guests = max(1, (int) $request->query('guests', 1));
        $price = $facility->booking_unit === BookingUnit::PerPerson
            ? app(PriceCalculator::class)->calculatePerPerson($facility, $from, $to, $guests)
            : app(PriceCalculator::class)->calculate($facility, $from, $to);

        try {
            app(PaymentDeadline::class)->forCheckIn($from->toDateString());
            $tooSoon = false;
        } catch (BookingTooSoon) {
            $tooSoon = true;
        }

        return $this->quoteResult(
            $price['total'],
            $paymentSettings,
            count($price['breakdown']),
            null,
            app(AvailabilityChecker::class)->isAvailable($facility, $from, $to),
            $tooSoon,
        );
    }

    /**
     * @return array{0: CarbonImmutable, 1: CarbonImmutable}|null
     */
    private function dayRange(Request $request, Facility $facility): ?array
    {
        $usesDays = $facility->booking_unit === BookingUnit::PerPerson
            || ! $facility->checks_availability;
        $pattern = '/^\d{4}-\d{2}-\d{2}$/';

        if ($usesDays) {
            $date = $request->query('date');

            if (! is_string($date) || ! preg_match($pattern, $date)) {
                return null;
            }

            $from = CarbonImmutable::parse($date);

            return [$from, $from->addDays(max(1, min(60, (int) $request->query('days', 1))))];
        }

        $checkIn = $request->query('check_in');
        $checkOut = $request->query('check_out');

        if (! is_string($checkIn) || ! is_string($checkOut)
            || ! preg_match($pattern, $checkIn) || ! preg_match($pattern, $checkOut)
            || $checkOut <= $checkIn) {
            return null;
        }

        return [CarbonImmutable::parse($checkIn), CarbonImmutable::parse($checkOut)];
    }

    /**
     * @return array{nights: int, hours: int|null, total: int, dp_percentage: int, dp_amount: int, remaining_amount: int, available: bool, too_soon: bool}|null
     */
    private function timedQuote(Request $request, Facility $facility, PaymentSettings $paymentSettings): ?array
    {
        $date = $request->query('date');
        $startTime = $request->query('start_time');
        $blocks = $request->query('blocks');

        if (! is_string($date) || ! preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
            return null;
        }

        $fixed = $facility->booking_unit === BookingUnit::FixedWindow;

        if (! $fixed && (! is_string($startTime) || ! is_numeric($blocks))) {
            return null;
        }

        $schedule = app(BlockSchedule::class);

        try {
            $window = $fixed
                ? $schedule->fixedWindow($facility, $date)
                : $schedule->window($facility, $date, (string) $startTime, (int) $blocks);
        } catch (FacilityUnavailable) {
            return null;
        }

        $price = $fixed
            ? app(PriceCalculator::class)->calculateFixedWindow($facility, $window['starts_local']->startOfDay())
            : app(PriceCalculator::class)->calculateBlocks($facility, $window['starts_local'], (int) $blocks);

        try {
            app(PaymentDeadline::class)->forStart($window['starts_at']);
            $tooSoon = false;
        } catch (BookingTooSoon) {
            $tooSoon = true;
        }

        return $this->quoteResult(
            $price['total'],
            $paymentSettings,
            count($price['breakdown']),
            (int) $window['starts_at']->diffInHours($window['ends_at']),
            app(AvailabilityChecker::class)->isBlockAvailable($facility, $window['starts_at'], $window['ends_at']),
            $tooSoon,
        );
    }

    /**
     * @return array{nights: int, hours: int|null, total: int, dp_percentage: int, dp_amount: int, remaining_amount: int, available: bool, too_soon: bool}
     */
    private function quoteResult(int $total, PaymentSettings $paymentSettings, int $nights, ?int $hours, bool $available, bool $tooSoon): array
    {
        $percentage = $paymentSettings->downPaymentPercentage();
        $split = app(DownPaymentCalculator::class)->split($total, $percentage);

        return [
            'nights' => $nights,
            'hours' => $hours,
            'total' => $total,
            'dp_percentage' => $percentage,
            'dp_amount' => $split['dp_amount'],
            'remaining_amount' => $split['remaining_amount'],
            'available' => $available,
            'too_soon' => $tooSoon,
        ];
    }
}
