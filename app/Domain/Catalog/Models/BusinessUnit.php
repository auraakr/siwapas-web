<?php

namespace App\Domain\Catalog\Models;

use Carbon\CarbonImmutable;
use Database\Factories\BusinessUnitFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\Translatable\HasTranslations;

/**
 * A supporting facility of the village that visitors use but cannot rent, such as the children's
 * playground, the prayer room or the toilets. Shown with photos on the "Unit Usaha" tab of /fasilitas.
 *
 * @property int $id
 * @property string $name
 * @property string|null $description
 * @property int $sort_order
 * @property bool $is_published
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 */
#[Fillable(['name', 'description', 'sort_order', 'is_published'])]
#[UseFactory(BusinessUnitFactory::class)]

class BusinessUnit extends Model implements HasMedia
{
    /** @use HasFactory<BusinessUnitFactory> */
    use HasFactory, HasTranslations, InteractsWithMedia;

    /**
     * @var list<string>
     */
    public array $translatable = ['name', 'description'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_published' => 'boolean',
        ];
    }
}
