<?php

namespace App\Domain\Catalog\Models;

use App\Domain\Booking\Models\Reservation;
use App\Domain\Catalog\Enums\BookingMode;
use App\Domain\Catalog\Enums\BookingUnit;
use App\Domain\Catalog\Enums\RentalUnit;
use Carbon\CarbonImmutable;
use Database\Factories\FacilityFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\Translatable\HasTranslations;

/**
 * @property int $id
 * @property string $slug
 * @property string $name
 * @property string|null $description
 * @property int|null $capacity
 * @property RentalUnit $unit
 * @property BookingUnit $booking_unit
 * @property int|null $resource_id
 * @property bool $checks_availability
 * @property bool $requires_activity
 * @property int|null $block_hours
 * @property int|null $max_blocks
 * @property int|null $window_start_hour
 * @property int|null $window_end_hour
 * @property int $base_price
 * @property string|null $price_label
 * @property array<int, string>|null $rules
 * @property bool $is_active
 * @property BookingMode $booking_mode
 * @property int $sort_order
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 */
#[Fillable(['slug', 'name', 'description', 'capacity', 'unit', 'base_price', 'price_label', 'rules', 'is_active', 'booking_mode', 'sort_order', 'resource_id', 'booking_unit', 'checks_availability', 'requires_activity', 'block_hours', 'max_blocks', 'window_start_hour', 'window_end_hour'])]
#[UseFactory(FacilityFactory::class)]

class Facility extends Model implements HasMedia
{
    /** @use HasFactory<FacilityFactory> */
    use HasFactory, HasTranslations, InteractsWithMedia;

    /**
     * @var array<string, mixed>
     */
    protected $attributes = ['booking_mode' => 'form'];

    /**
     * @var list<string>
     */
    public array $translatable = ['name', 'description', 'price_label', 'rules'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'unit' => RentalUnit::class,
            'is_active' => 'boolean',
            'booking_mode' => BookingMode::class,
            'booking_unit' => BookingUnit::class,
            'checks_availability' => 'boolean',
            'requires_activity' => 'boolean',
        ];
    }

    /**
     * Keeps the old unit column and the new booking_unit in step: whichever one is set decides the
     * other, so older code and tests that only know "day" or "block" keep working.
     */
    protected static function booted(): void
    {
        static::saving(function (Facility $facility): void {
            $unitChanged = $facility->isDirty('unit');
            $bookingUnitChanged = $facility->isDirty('booking_unit');
            $current = $facility->getAttributes()['booking_unit'] ?? null;

            if ($bookingUnitChanged && $current !== null) {
                $facility->unit = $facility->booking_unit === BookingUnit::PerBlock ? RentalUnit::Block : RentalUnit::Day;
            } elseif ($unitChanged || $current === null) {
                $isBlock = ($facility->getAttributes()['unit'] ?? null) === RentalUnit::Block->value
                    || $facility->unit === RentalUnit::Block;

                if ($isBlock) {
                    $facility->booking_unit = BookingUnit::PerBlock;
                } elseif ($current === null || $facility->booking_unit === BookingUnit::PerBlock) {
                    $facility->booking_unit = BookingUnit::PerDay;
                }
            }
        });
    }

    public function blockHours(): int
    {
        return $this->block_hours ?? (int) config('siwapas.block_rental.block_hours');
    }

    public function maxBlocks(): int
    {
        return $this->max_blocks ?? (int) config('siwapas.block_rental.max_blocks');
    }

    public function openHour(): int
    {
        return $this->window_start_hour ?? (int) config('siwapas.block_rental.open_hour');
    }

    public function closeHour(): int
    {
        return $this->window_end_hour ?? (int) config('siwapas.block_rental.close_hour');
    }

    /**
     * @return BelongsTo<BookableResource, $this>
     */
    public function resource(): BelongsTo
    {
        return $this->belongsTo(BookableResource::class, 'resource_id');
    }

    /**
     * @return HasMany<PricingRule, $this>
     */
    public function pricingRules(): HasMany
    {
        return $this->hasMany(PricingRule::class);
    }

    /**
     * @return HasMany<BlockedDate, $this>
     */
    public function blockedDates(): HasMany
    {
        return $this->hasMany(BlockedDate::class);
    }

    /**
     * @return HasMany<Reservation, $this>
     */
    public function reservations(): HasMany
    {
        return $this->hasMany(Reservation::class);
    }
}
