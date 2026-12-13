<?php

namespace App\Domain\Content\Actions;

use App\Domain\Catalog\Models\Facility;
use App\Domain\Content\Enums\DestinationType;
use App\Domain\Content\Enums\PublishStatus;
use App\Domain\Content\Models\Destination;
use App\Domain\Content\Models\GalleryItem;
use App\Domain\Content\Models\LocalProduct;
use App\Domain\Content\Models\Poster;
use App\Domain\Content\Services\YoutubeUrl;
use App\Domain\Event\Enums\EventStatus;
use App\Domain\Event\Models\Event;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Spatie\MediaLibrary\HasMedia;

/**
 * Every photo that is public on the site, tagged by what it shows: the curated gallery items first (with
 * their own category when the managers set one), then the photos of destinations, activities, facilities,
 * events, posters and local products. Unpublished or inactive records and private files stay out.
 */
class GetGalleryPhotos
{
    /**
     * @return list<array{id: string, title: string|null, source: string, category: string|null, image: string, youtube_id: string|null}>
     */
    public function handle(): array
    {
        return [
            ...$this->galleryItems(),
            ...$this->photosOf('destination', Destination::query()->where('status', PublishStatus::Published)->where('type', DestinationType::Destination)->orderBy('sort_order')->get()),
            ...$this->photosOf('activity', Destination::query()->where('status', PublishStatus::Published)->where('type', DestinationType::Activity)->orderBy('sort_order')->get()),
            ...$this->photosOf('facility', Facility::query()->where('is_active', true)->orderBy('sort_order')->get()),
            ...$this->photosOf('event', Event::query()->where('status', EventStatus::Published)->orderByDesc('starts_at')->get()),
            ...$this->photosOf('poster', Poster::query()->where('is_published', true)->orderBy('sort_order')->orderByDesc('id')->get()),
            ...$this->photosOf('product', LocalProduct::query()->where('is_published', true)->orderBy('sort_order')->get()),
        ];
    }

    /**
     * @return list<array{id: string, title: string|null, source: string, category: string|null, image: string, youtube_id: string|null}>
     */
    private function galleryItems(): array
    {
        $entries = [];

        $items = GalleryItem::query()
            ->with('media')
            ->where('is_published', true)
            ->orderBy('sort_order')
            ->orderByDesc('id')
            ->get();

        foreach ($items as $item) {
            $youtubeId = YoutubeUrl::idFrom($item->youtube_url);

            // An uploaded photo wins; a video without a cover falls back to YouTube's thumbnail.
            $image = $item->getFirstMediaUrl('default')
                ?: ($youtubeId !== null ? "https://i.ytimg.com/vi/{$youtubeId}/hqdefault.jpg" : null);

            if ($image === null) {
                continue;
            }

            $entries[] = [
                'id' => "gallery-{$item->id}",
                'title' => $item->title ?: null,
                'source' => 'gallery',
                'category' => $item->category ?: null,
                'image' => $image,
                'youtube_id' => $youtubeId,
            ];
        }

        return $entries;
    }

    /**
     * @template TModel of Model&HasMedia
     *
     * @param  Collection<int, TModel>  $records
     * @return list<array{id: string, title: string|null, source: string, category: string|null, image: string, youtube_id: string|null}>
     */
    private function photosOf(string $source, Collection $records): array
    {
        $entries = [];

        // One query for all the photos instead of one per record.
        $records->load('media');

        foreach ($records as $record) {
            $title = $record->getAttribute('title') ?? $record->getAttribute('name');

            foreach ($record->getMedia('default') as $media) {
                $entries[] = [
                    'id' => "{$source}-{$media->id}",
                    'title' => is_string($title) && $title !== '' ? $title : null,
                    'source' => $source,
                    'category' => null,
                    'image' => $media->getUrl(),
                    'youtube_id' => null,
                ];
            }
        }

        return $entries;
    }
}
