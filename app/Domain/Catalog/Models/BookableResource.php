<?php

namespace App\Domain\Catalog\Models;

use App\Domain\Booking\Models\Reservation;
use Carbon\CarbonImmutable;
use Database\Factories\BookableResourceFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Translatable\HasTranslations;

/**
 * A physical place that can be rented, such as the Stage Area. Several facilities (packages) can use
 * the same resource, and a booking conflicts with any other booking of the same resource.
 *
 * @property int $id
 * @property string $slug
 * @property string $name
 * @property bool $is_active
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 */
#[Fillable(['slug', 'name', 'is_active'])]
#[UseFactory(BookableResourceFactory::class)]
class BookableResource extends Model
{
    /** @use HasFactory<BookableResourceFactory> */
    use HasFactory, HasTranslations;

    /**
     * @var list<string>
     */
    public array $translatable = ['name'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    /**
     * @return HasMany<Facility, $this>
     */
    public function facilities(): HasMany
    {
        return $this->hasMany(Facility::class, 'resource_id');
    }

    /**
     * @return HasMany<Reservation, $this>
     */
    public function reservations(): HasMany
    {
        return $this->hasMany(Reservation::class, 'resource_id');
    }
}
