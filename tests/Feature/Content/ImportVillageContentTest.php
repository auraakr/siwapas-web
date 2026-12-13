<?php

use App\Domain\Catalog\Enums\BookingMode;
use App\Domain\Catalog\Enums\RentalUnit;
use App\Domain\Catalog\Models\Facility;
use App\Domain\Content\Actions\ImportVillageContent;
use App\Domain\Content\Models\Destination;
use App\Domain\Content\Models\LocalProduct;
use App\Domain\Content\Models\Page;
use App\Domain\Content\Models\Poster;
use App\Domain\Content\Services\SiteSettings;
use App\Domain\Event\Enums\EventStatus;
use App\Domain\Event\Models\Event;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

beforeEach(function () {
    Storage::fake('public');
    config(['media-library.disk_name' => 'public']);

    $this->photos = sys_get_temp_dir().DIRECTORY_SEPARATOR.'siwapas-import-'.uniqid();
    $png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg==');

    foreach (['DESTINASI/Citylight.png', 'FASILITAS/Saung Kecil 🌿.png', 'UMKM/Warung Bi Utih.png', 'EVENT/Live Music.png', 'FASILITAS/Foto Tak Dikenal.png'] as $file) {
        File::ensureDirectoryExists(dirname($this->photos.'/'.$file));
        file_put_contents($this->photos.'/'.$file, $png);
    }
});

afterEach(fn () => File::deleteDirectory($this->photos));

it('writes nothing when it only builds the plan', function () {
    $plan = app(ImportVillageContent::class)->plan($this->photos);

    expect($plan['entries'])->not->toBeEmpty()
        ->and(Facility::count())->toBe(0)
        ->and(Page::count())->toBe(0)
        ->and(Media::count())->toBe(0);
});

it('lists the photos it could not match to any record', function () {
    $plan = app(ImportVillageContent::class)->plan($this->photos);

    expect($plan['unused'])->toHaveCount(1)
        ->and(basename($plan['unused'][0]))->toBe('Foto Tak Dikenal.png');
});

it('imports gazebos as bookable by the block and the facilities that need the admin as contact only', function () {
    $import = app(ImportVillageContent::class);
    $import->apply($import->plan($this->photos));

    $saung = Facility::where('slug', 'saung-kecil')->sole();
    $hiking = Facility::where('slug', 'paket-hiking-pemula')->sole();
    $wedding = Facility::where('slug', 'wedding-venue')->sole();

    expect($saung->booking_mode)->toBe(BookingMode::Form)
        ->and($saung->unit)->toBe(RentalUnit::Block)
        ->and($saung->base_price)->toBe(50000)
        ->and($wedding->booking_mode)->toBe(BookingMode::WhatsApp)
        ->and($wedding->unit)->toBe(RentalUnit::Day)
        ->and($hiking->unit)->toBe(RentalUnit::Day)
        ->and($hiking->booking_mode)->toBe(BookingMode::Form)
        ->and($hiking->base_price)->toBe(75000)
        ->and($saung->getMedia('default'))->toHaveCount(1)
        ->and(Destination::where('slug', 'citylight')->sole()->getMedia('default'))->toHaveCount(1)
        ->and(Poster::count())->toBe(5)
        ->and(LocalProduct::count())->toBe(5)
        ->and(Page::count())->toBe(8);
});

it('does not duplicate records or photos when it runs twice', function () {
    $import = app(ImportVillageContent::class);

    $import->apply($import->plan($this->photos));
    $counts = [Facility::count(), Destination::count(), Poster::count(), LocalProduct::count(), Page::count(), Media::count()];

    $import->apply($import->plan($this->photos));

    expect([Facility::count(), Destination::count(), Poster::count(), LocalProduct::count(), Page::count(), Media::count()])->toBe($counts)
        ->and(Media::count())->toBe(5);
});

it('does not touch the database from the dry run command', function () {
    $this->artisan('siwapas:import-village-content', ['photos' => $this->photos])
        ->expectsOutputToContain('Dry run')
        ->assertSuccessful();

    expect(Facility::count())->toBe(0);
});

it('imports from the command with --force', function () {
    $this->artisan('siwapas:import-village-content', ['photos' => $this->photos, '--force' => true])->assertSuccessful();

    expect(Facility::where('slug', 'saung-kecil')->exists())->toBeTrue();
});

it('fails when the photo folder does not exist', function () {
    $this->artisan('siwapas:import-village-content', ['photos' => $this->photos.'-missing'])->assertFailed();
});

it('imports the flyers as draft events booked through WhatsApp that share the poster photos', function () {
    $import = app(ImportVillageContent::class);
    $import->apply($import->plan($this->photos));

    $live = Event::where('slug', 'live-music')->sole();

    expect(Event::count())->toBe(4)
        ->and(Event::where('status', EventStatus::Draft)->count())->toBe(4)
        ->and($live->booking_mode)->toBe(BookingMode::WhatsApp)
        ->and($live->starts_at->isFuture())->toBeTrue()
        ->and($live->getMedia('default'))->toHaveCount(1)
        ->and(Poster::where('alt->id', 'Poster live music setiap malam Minggu')->sole()->getMedia('default'))->toHaveCount(1);
});

it('adds only the events when asked and leaves everything else alone', function () {
    app(SiteSettings::class)->save(['contact' => ['whatsapp' => '6200000000']]);

    $this->artisan('siwapas:import-village-content', ['photos' => $this->photos, '--force' => true, '--only' => ['event']])->assertSuccessful();

    expect(Event::count())->toBe(4)
        ->and(Facility::count())->toBe(0)
        ->and(Page::count())->toBe(0)
        ->and(Poster::count())->toBe(0)
        ->and(app(SiteSettings::class)->contact()['whatsapp'])->toBe('6200000000');
});

it('does not overwrite an event the managers already edited', function () {
    Event::factory()->create(['slug' => 'live-music', 'status' => EventStatus::Published, 'starts_at' => '2031-05-01 12:00:00']);

    $import = app(ImportVillageContent::class);
    $import->apply($import->plan($this->photos), ['event']);

    $live = Event::where('slug', 'live-music')->sole();

    expect($live->status)->toBe(EventStatus::Published)
        ->and($live->starts_at->toDateString())->toBe('2031-05-01')
        ->and(Event::count())->toBe(4);
});
