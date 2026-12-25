<?php

namespace App\Domain\Catalog\Actions;

use App\Domain\Catalog\Models\BusinessUnit;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

class ListBusinessUnits
{
    /**
     * Published business units in the order the manager set, ready for the cards.
     *
     * @return array<int, array{id: int, name: string, description: ?string, images: array<int, string>}>
     */
    public function handle(): array
    {
        return BusinessUnit::query()
            ->with('media')
            ->where('is_published', true)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get()
            ->map(fn (BusinessUnit $unit): array => [
                'id' => $unit->id,
                'name' => $unit->name,
                'description' => $unit->description ?: null,
                'images' => $unit->getMedia('default')
                    ->map(fn (Media $media): string => $media->getUrl())
                    ->values()
                    ->all(),
            ])
            ->values()
            ->all();
    }
}
