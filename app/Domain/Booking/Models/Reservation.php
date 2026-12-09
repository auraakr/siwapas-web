<?php

namespace App\Domain\Booking\Models;

use App\Domain\Catalog\Models\Facility;
use App\Domain\Payment\Models\Order;
use Carbon\CarbonImmutable;
use Database\Factories\ReservationFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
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
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 */
#[Fillable(['order_id', 'facility_id', 'check_in', 'check_out', 'starts_at', 'ends_at', 'guests', 'price_breakdown', 'is_active'])]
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
        ];
    }

    /**
     * Block rentals (gazebos) carry the exact start and end; whole-day rentals only the dates.
     */
    public function isBlock(): bool
    {
        return $this->starts_at !== null;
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
