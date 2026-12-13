<?php

use App\Domain\Catalog\Models\Facility;
use App\Domain\Content\Enums\DestinationType;
use App\Domain\Content\Enums\PublishStatus;
use App\Domain\Content\Models\Destination;
use App\Domain\Content\Models\GalleryItem;
use App\Domain\Content\Models\LocalProduct;
use App\Domain\Content\Models\Poster;
use App\Domain\Event\Enums\EventStatus;
use App\Domain\Event\Models\Event;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Spatie\MediaLibrary\HasMedia;

beforeEach(function () {
    Storage::fake('public');
    config(['media-library.disk_name' => 'public']);
});

/**
 * @param  Model&HasMedia  $record
 */
function withPhotos(Model $record, int $count = 1): Model
{
    foreach (range(1, $count) as $number) {
        $record->addMedia(UploadedFile::fake()->image("foto-{$number}.jpg"))->toMediaCollection('default');
    }

    return $record;
}

it('tags every photo by what it shows', function () {
    withPhotos(Destination::factory()->create(['type' => DestinationType::Destination]));
    withPhotos(Destination::factory()->create(['type' => DestinationType::Activity]));
    withPhotos(Facility::factory()->create(['is_active' => true]), 2);
    withPhotos(Event::factory()->create(['status' => EventStatus::Published]));
    withPhotos(Poster::factory()->create(['is_published' => true]));
    withPhotos(LocalProduct::factory()->create(['is_published' => true]));

    $this->get(route('gallery.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('site/gallery')
            ->has('items', 7)
            ->where('items', fn ($items) => collect($items)->pluck('source')->countBy()->all() === [
                'destination' => 1,
                'activity' => 1,
                'facility' => 2,
                'event' => 1,
                'poster' => 1,
                'product' => 1,
            ]));
});

it('titles a photo with the name of what it belongs to', function () {
    $facility = withPhotos(Facility::factory()->create(['name' => ['id' => 'Saung Kecil', 'en' => 'Small Gazebo'], 'is_active' => true]));

    $this->get(route('gallery.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('items.0.title', 'Saung Kecil')
            ->where('items.0.source', 'facility')
            ->where('items.0.category', null)
            ->where('items.0.image', $facility->getFirstMediaUrl('default')));
});

it('keeps unpublished, inactive and cancelled records out', function () {
    withPhotos(Destination::factory()->create(['status' => PublishStatus::Draft]));
    withPhotos(Facility::factory()->create(['is_active' => false]));
    withPhotos(Event::factory()->create(['status' => EventStatus::Draft]));
    withPhotos(Poster::factory()->create(['is_published' => false]));
    withPhotos(LocalProduct::factory()->create(['is_published' => false]));

    $this->get(route('gallery.index'))->assertInertia(fn (Assert $page) => $page->has('items', 0));
});

it('lists the curated gallery items first and keeps their own category', function () {
    withPhotos(Facility::factory()->create(['is_active' => true]));
    $item = withPhotos(GalleryItem::factory()->create(['is_published' => true, 'category' => 'Alam', 'youtube_url' => null]));

    $this->get(route('gallery.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->has('items', 2)
            ->where('items.0.source', 'gallery')
            ->where('items.0.category', 'Alam')
            ->where('items.0.id', "gallery-{$item->id}")
            ->where('items.1.source', 'facility'));
});
