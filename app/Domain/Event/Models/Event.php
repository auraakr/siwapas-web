<?php

namespace App\Domain\Event\Models;

use App\Domain\Catalog\Enums\BookingMode;
use App\Domain\Event\Enums\EventStatus;
use Carbon\CarbonImmutable;
use Database\Factories\EventFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\Translatable\HasTranslations;

/**
 * @property int $id
 * @property string $slug
 * @property string $title
 * @property string|null $description
 * @property string|null $organizer
 * @property string|null $location_name
 * @property string|null $address
 * @property string|null $latitude
 * @property string|null $longitude
 * @property CarbonImmutable $starts_at
 * @property CarbonImmutable|null $ends_at
 * @property int $fee
 * @property int|null $quota
 * @property string|null $requirements
 * @property CarbonImmutable|null $registration_opens_at
 * @property CarbonImmutable|null $registration_closes_at
 * @property EventStatus $status
 * @property BookingMode $booking_mode
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 */
#[Fillable(['slug', 'title', 'description', 'organizer', 'location_name', 'address', 'latitude', 'longitude', 'starts_at', 'ends_at', 'fee', 'quota', 'requirements', 'registration_opens_at', 'registration_closes_at', 'status', 'booking_mode'])]
#[UseFactory(EventFactory::class)]

class Event extends Model implements HasMedia
{
    /** @use HasFactory<EventFactory> */
    use HasFactory, HasTranslations, InteractsWithMedia;

    /**
     * @var array<string, mixed>
     */
    protected $attributes = ['booking_mode' => 'whatsapp'];

    /**
     * @var list<string>
     */
    public array $translatable = ['title', 'description', 'requirements'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'latitude' => 'decimal:7',
            'longitude' => 'decimal:7',
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'registration_opens_at' => 'datetime',
            'registration_closes_at' => 'datetime',
            'status' => EventStatus::class,
            'booking_mode' => BookingMode::class,
        ];
    }

    /**
     * @return HasMany<EventRegistration, $this>
     */
    public function registrations(): HasMany
    {
        return $this->hasMany(EventRegistration::class);
    }
}
