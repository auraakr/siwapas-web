<?php

namespace App\Domain\Booking\Models;

use App\Domain\Catalog\Models\BookableResource;
use App\Domain\Catalog\Models\Facility;
use App\Domain\Payment\Enums\OrderStatus;
use App\Domain\Payment\Models\Order;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Database\Factories\ReservationFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $order_id
 * @property int $facility_id
 * @property CarbonImmutable $check_in
 * @property CarbonImmutable $check_out
 * @property CarbonImmutable|null $starts_at
 * @property CarbonImmutable|null $ends_at
 * @property int $guests
 * @property array<int, array<string, mixed>>|null $price_breakdown
 * @property bool $is_active
 * @property int|null $resource_id
 * @property bool $holds_slot
 * @property bool $is_all_day
 * @property string|null $activity
 * @property string|null $other_facilities
 * @property string|null $arrival_time
 * @property string|null $departure_time
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 */
#[Fillable(['order_id', 'facility_id', 'check_in', 'check_out', 'starts_at', 'ends_at', 'guests', 'price_breakdown', 'is_active', 'resource_id', 'holds_slot', 'is_all_day', 'activity', 'other_facilities', 'arrival_time', 'departure_time'])]
#[UseFactory(ReservationFactory::class)]

class Reservation extends Model
{
    /** @use HasFactory<ReservationFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'check_in' => 'date',
            'check_out' => 'date',
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'price_breakdown' => 'array',
            'is_active' => 'boolean',
            'holds_slot' => 'boolean',
            'is_all_day' => 'boolean',
        ];
    }

    /**
     * Reservations written with only check_in and check_out (the whole-day way) get the same range as
     * a start and an end, and the resource of their facility, so every reservation is comparable by time.
     */
    protected static function booted(): void
    {
        static::saving(function (Reservation $reservation): void {
            if ($reservation->starts_at === null) {
                $timezone = (string) config('siwapas.display_timezone');

                $reservation->starts_at = CarbonImmutable::parse($reservation->check_in->toDateString(), $timezone)->startOfDay()->utc();
                $reservation->ends_at = CarbonImmutable::parse($reservation->check_out->toDateString(), $timezone)->startOfDay()->utc();
                $reservation->is_all_day = true;
            }

            if ($reservation->resource_id === null) {
                $reservation->resource_id = Facility::query()->whereKey($reservation->facility_id)->value('resource_id');
            }
        });
    }

    /**
     * Active reservations that keep their time taken. A booking that still waits for its first payment
     * after the payment deadline no longer holds the slot, even before the expiry job has run.
     *
     * @param  Builder<Reservation>  $query
     */
    public function scopeHoldingSlot(Builder $query): void
    {
        $query->where('is_active', true)
            ->where('holds_slot', true)
            ->whereHas('order', fn (Builder $order) => $order->where(
                fn (Builder $open) => $open
                    ->where('status', '!=', OrderStatus::PendingPayment->value)
                    ->orWhereNull('expires_at')
                    ->orWhere('expires_at', '>', now()),
            ));
    }

    /**
     * Active reservations whose order is secured (down payment or full payment verified).
     *
     * @param  Builder<Reservation>  $query
     */
    public function scopeBooked(Builder $query): void
    {
        $statuses = array_map(
            fn (OrderStatus $status): string => $status->value,
            array_filter(OrderStatus::cases(), fn (OrderStatus $status): bool => $status->isBooked()),
        );

        $query->where('is_active', true)
            ->whereHas('order', fn (Builder $order) => $order->whereIn('status', $statuses));
    }

    /**
     * Reservations that start on the given day (Y-m-d, local) or later.
     *
     * @param  Builder<Reservation>  $query
     */
    public function scopeStartingFrom(Builder $query, string $date): void
    {
        $query->whereDate('check_in', '>=', $date);
    }

    /**
     * Reservations that began before the given day and end after it: the guests are on site.
     *
     * @param  Builder<Reservation>  $query
     */
    public function scopeInProgressOn(Builder $query, string $date): void
    {
        $query->whereDate('check_in', '<', $date)->whereDate('check_out', '>', $date);
    }

    /**
     * Reservations of the same bookable place as the facility: its resource, or the facility alone
     * while it has no resource.
     *
     * @param  Builder<Reservation>  $query
     */
    public function scopeOfPlaceOf(Builder $query, Facility $facility): void
    {
        if ($facility->resource_id !== null) {
            $query->where('resource_id', $facility->resource_id);

            return;
        }

        $query->where('facility_id', $facility->id)->whereNull('resource_id');
    }

    /**
     * Reservations whose time runs into the given range (a booking may start when another ends).
     *
     * @param  Builder<Reservation>  $query
     */
    public function scopeOverlapping(Builder $query, CarbonInterface $startsAt, CarbonInterface $endsAt): void
    {
        $query->where('starts_at', '<', $endsAt)->where('ends_at', '>', $startsAt);
    }

    /**
     * @return BelongsTo<BookableResource, $this>
     */
    public function resource(): BelongsTo
    {
        return $this->belongsTo(BookableResource::class, 'resource_id');
    }

    /**
     * Block rentals (gazebos) carry the exact start and end; whole-day rentals only the dates.
     */
    public function isBlock(): bool
    {
        return ! $this->is_all_day && $this->starts_at !== null;
    }

    /**
     * The booked time for the admin: dates for whole-day rentals, date and hours (Asia/Jakarta) for blocks.
     */
    public function scheduleLabel(): string
    {
        if ($this->starts_at === null || $this->ends_at === null) {
            return $this->check_in->format('d M Y').' – '.$this->check_out->format('d M Y');
        }

        $timezone = (string) config('siwapas.display_timezone');
        $start = $this->starts_at->setTimezone($timezone);
        $end = $this->ends_at->setTimezone($timezone);

        return $start->format('d M Y H:i').' – '.$end->format($start->isSameDay($end) ? 'H:i' : 'd M Y H:i').' WIB';
    }

    /**
     * @return BelongsTo<Order, $this>
     */
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    /**
     * @return BelongsTo<Facility, $this>
     */
    public function facility(): BelongsTo
    {
        return $this->belongsTo(Facility::class);
    }
}
