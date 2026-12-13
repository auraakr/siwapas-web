<?php

namespace App\Domain\Content\Actions;

use App\Domain\Catalog\Enums\BookingMode;
use App\Domain\Catalog\Enums\RentalUnit;
use App\Domain\Catalog\Models\Facility;
use App\Domain\Content\Enums\DestinationType;
use App\Domain\Content\Enums\PublishStatus;
use App\Domain\Content\Models\Destination;
use App\Domain\Content\Models\LocalProduct;
use App\Domain\Content\Models\Page;
use App\Domain\Content\Models\Poster;
use App\Domain\Content\Services\SiteSettings;
use App\Domain\Event\Enums\EventStatus;
use App\Domain\Event\Models\Event;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;
use InvalidArgumentException;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/**
 * Loads the content from the managers' "Revisi Informasi Website" document (and its photo folder) into
 * the database. Records are matched by slug or title, so running it again updates instead of duplicating.
 * Photos are matched to records by file name inside the DESTINASI, FASILITAS, EVENT and UMKM folders.
 */
class ImportVillageContent
{
    private const WHATSAPP = '6282117319996';

    public function __construct(private SiteSettings $siteSettings) {}

    /**
     * What would be written: one entry per record with the photo files it will receive.
     *
     * @return array{entries: list<array{kind: string, key: string, label: string, photos: list<string>, attributes: array<string, mixed>}>, unused: list<string>}
     */
    public function plan(string $photosDirectory): array
    {
        $files = $this->photoFiles($photosDirectory);
        $used = [];
        $entries = [];

        $add = function (string $kind, string $key, string $label, array $attributes, string $folder = '', array $prefixes = [], bool $shared = false) use (&$entries, &$used, $files): void {
            $photos = [];

            foreach ($prefixes as $prefix) {
                foreach ($files[$folder] ?? [] as $normalized => $paths) {
                    if (str_starts_with($normalized, $prefix)) {
                        foreach ($paths as $path) {
                            if ($shared || ! in_array($path, $used, true)) {
                                $photos[] = $path;
                                $shared || $used[] = $path;
                            }
                        }
                    }
                }
            }

            $entries[] = ['kind' => $kind, 'key' => $key, 'label' => $label, 'photos' => $photos, 'attributes' => $attributes];
        };

        foreach ($this->destinations() as $position => [$slug, $name, $description, $folder, $prefixes]) {
            $add('destination', $slug, $name['id'], [
                'type' => DestinationType::Destination,
                'name' => $name,
                'summary' => $description,
                'description' => $description,
                'status' => PublishStatus::Published,
                'sort_order' => $position + 1,
            ], $folder, $prefixes);
        }

        foreach ($this->facilities() as $position => $facility) {
            $add('facility', $facility['slug'], $facility['name']['id'], [
                'name' => $facility['name'],
                'description' => $facility['description'],
                'capacity' => $facility['capacity'],
                'unit' => $facility['unit'],
                'base_price' => $facility['price'],
                'price_label' => $facility['label'],
                'booking_mode' => $facility['contact_only'] ? BookingMode::WhatsApp : BookingMode::Form,
                'rules' => $this->bookingRules(),
                'is_active' => true,
                'sort_order' => $position + 1,
            ], 'FASILITAS', $facility['photos']);
        }

        foreach ($this->posters() as $position => [$title, $alt, $prefixes]) {
            $add('poster', $title['id'].'#'.$position, $title['id'], ['title' => $title, 'alt' => $alt], 'EVENT', $prefixes);
        }

        foreach ($this->products() as $position => [$name, $description, $prefix]) {
            $add('product', $name, $name, [
                'name' => ['id' => $name, 'en' => $name],
                'description' => $description,
                'is_published' => true,
                'sort_order' => $position + 1,
            ], 'UMKM', [$prefix]);
        }

        foreach ($this->events() as $position => [$slug, $title, $description, $startsAt, $prefixes]) {
            // The flyers are also the posters, so the photos are shared instead of claimed.
            $add('event', $slug, $title['id'], [
                'title' => $title,
                'description' => $description,
                'organizer' => 'Desa Wisata Pasirnanjung Geulis',
                'location_name' => 'Desa Wisata Pasirnanjung Geulis',
                'address' => '3R2V+H2H, Pasirnanjung, Kec. Cimanggung, Kabupaten Sumedang, Jawa Barat 45364',
                'starts_at' => $startsAt,
                'fee' => 0,
                'status' => EventStatus::Draft,
                'booking_mode' => BookingMode::WhatsApp,
            ], 'EVENT', $prefixes, true);
        }

        foreach ($this->pages() as $key => [$slug, $title, $body]) {
            $add('page', $key, $title['id'], [
                'slug' => $slug,
                'title' => $title,
                'body' => $body,
                'status' => PublishStatus::Published,
            ]);
        }

        $unused = [];

        foreach ($files as $normalizedByName) {
            foreach ($normalizedByName as $paths) {
                foreach ($paths as $path) {
                    if (! in_array($path, $used, true)) {
                        $unused[] = $path;
                    }
                }
            }
        }

        sort($unused);

        return ['entries' => $entries, 'unused' => $unused];
    }

    /**
     * Write the planned records and attach their photos (to the disk MEDIA_DISK points to).
     *
     * With $only (kinds such as "event") just those records are written and the site settings are left
     * alone, so a later addition does not overwrite what the managers have edited since.
     *
     * @param  array{entries: list<array{kind: string, key: string, label: string, photos: list<string>, attributes: array<string, mixed>}>, unused: list<string>}  $plan
     * @param  list<string>  $only
     */
    public function apply(array $plan, array $only = []): void
    {
        foreach ($plan['entries'] as $entry) {
            if ($only !== [] && ! in_array($entry['kind'], $only, true)) {
                continue;
            }

            $model = match ($entry['kind']) {
                'destination' => Destination::query()->updateOrCreate(['slug' => $entry['key']], $entry['attributes']),
                'facility' => Facility::query()->updateOrCreate(['slug' => $entry['key']], $entry['attributes']),
                'poster' => $this->poster($entry),
                'product' => $this->product($entry),
                'page' => Page::query()->updateOrCreate(['key' => $entry['key']], $entry['attributes']),
                'event' => $this->event($entry),
                default => throw new InvalidArgumentException("Unknown import kind \"{$entry['kind']}\"."),
            };

            if ($model instanceof HasMedia) {
                $this->attachPhotos($model, $entry['photos']);
            }
        }

        if ($only !== []) {
            return;
        }

        $this->siteSettings->save([
            'contact' => [
                'whatsapp' => self::WHATSAPP,
                'address' => '3R2V+H2H, Pasirnanjung, Kec. Cimanggung, Kabupaten Sumedang, Jawa Barat 45364',
                'hours' => '09.00–23.00 WIB',
                'maps_url' => 'https://maps.app.goo.gl/LGSa9t6vYFYegxnr8',
                'instagram' => 'https://www.instagram.com/pasirnanjung.geulis',
                'youtube' => 'https://www.youtube.com/@pasirnanjungtv2138',
                'tiktok' => 'https://www.tiktok.com/@pasirnanjung.geulis',
            ],
            'admission' => [
                'id' => 'Gratis untuk kunjungan reguler. Event khusus dapat memakai tiket tersendiri.',
                'en' => 'Free for regular visits. Special events may use their own tickets.',
            ],
        ]);
    }

    /**
     * An event that exists already is left as it is (its dates and status belong to the managers).
     *
     * @param  array{key: string, attributes: array<string, mixed>}  $entry
     */
    private function event(array $entry): Model
    {
        return Event::query()->where('slug', $entry['key'])->first()
            ?? Event::query()->create(['slug' => $entry['key'], ...$entry['attributes']]);
    }

    /**
     * @param  array{label: string, attributes: array<string, mixed>}  $entry
     */
    private function poster(array $entry): Model
    {
        $match = Poster::query()->get()->first(fn (Poster $poster): bool => $poster->getTranslation('title', 'id') === $entry['attributes']['title']['id']
            && $poster->getTranslation('alt', 'id', false) === $entry['attributes']['alt']['id']);

        return $match ? tap($match)->update($entry['attributes']) : Poster::query()->create($entry['attributes']);
    }

    /**
     * @param  array{label: string, attributes: array<string, mixed>}  $entry
     */
    private function product(array $entry): Model
    {
        $match = LocalProduct::query()->get()->first(fn (LocalProduct $product): bool => $product->getTranslation('name', 'id') === $entry['label']);

        return $match ? tap($match)->update($entry['attributes']) : LocalProduct::query()->create($entry['attributes']);
    }

    /**
     * @param  list<string>  $photos
     */
    private function attachPhotos(HasMedia $model, array $photos): void
    {
        $existing = $model->getMedia('default')
            ->map(fn (Media $media): mixed => $media->getCustomProperty('source'))
            ->filter()
            ->all();

        foreach ($photos as $path) {
            $source = basename($path);

            if (in_array($source, $existing, true)) {
                continue;
            }

            $extension = strtolower(pathinfo($path, PATHINFO_EXTENSION));
            $name = Str::slug(pathinfo($path, PATHINFO_FILENAME)) ?: 'foto';

            $model->addMedia($path)
                ->preservingOriginal()
                ->usingFileName("{$name}.{$extension}")
                ->withCustomProperties(['source' => $source])
                ->toMediaCollection('default');
        }
    }

    /**
     * Photo files by folder, keyed by lower-cased name without emoji or extension, for prefix matching.
     *
     * @return array<string, array<string, list<string>>>
     */
    private function photoFiles(string $directory): array
    {
        $files = [];

        foreach (['DESTINASI', 'FASILITAS', 'EVENT', 'UMKM'] as $folder) {
            foreach (glob(rtrim($directory, '/\\').DIRECTORY_SEPARATOR.$folder.DIRECTORY_SEPARATOR.'*') ?: [] as $path) {
                if (! is_file($path) || ! preg_match('/\.(jpe?g|png|webp)$/i', $path)) {
                    continue;
                }

                $name = pathinfo($path, PATHINFO_FILENAME);
                $normalized = strtolower(trim((string) preg_replace('/[^\x20-\x7E]/u', '', $name)));
                $files[$folder][$normalized][] = $path;
            }
        }

        foreach ($files as $folder => $byName) {
            ksort($byName);
            $files[$folder] = $byName;
        }

        return $files;
    }

    /**
     * The reservation terms the managers listed for every facility.
     *
     * @return array{id: list<string>, en: list<string>}
     */
    private function bookingRules(): array
    {
        return [
            'id' => [
                'Jam buka normal 09.00 sampai 23.00 WIB, kecuali ada pemesanan acara khusus (jam disesuaikan)',
                'Wajib DP 50%',
                'Refund hanya berlaku jika pembatalan dilakukan oleh pihak pengelola',
                'Pembatalan dari pihak penyewa menyebabkan pembayaran dianggap hangus',
                'Tidak ada kuota, dan untuk event tertentu selalu ada ticketing',
            ],
            'en' => [
                'Normal opening hours are 09.00 to 23.00 WIB, unless a special event is booked (hours are adjusted)',
                'A 50% down payment is required',
                'Refunds apply only if the management cancels',
                'If the renter cancels, the payment is forfeited',
                'There is no quota, and certain events always use ticketing',
            ],
        ];
    }

    /**
     * @return list<array{0: string, 1: array{id: string, en: string}, 2: array{id: string, en: string}, 3: string, 4: list<string>}>
     */
    private function destinations(): array
    {
        return [
            ['citylight', ['id' => 'Citylight', 'en' => 'Citylight'], [
                'id' => 'Nikmati pemandangan citylight di malam hari dari kawasan wisata, cocok untuk bersantai dan berfoto.',
                'en' => 'Enjoy the city lights at night from the tourism area, perfect for relaxing and taking photos.',
            ], 'DESTINASI', ['citylight', 'suasana malam']],
            ['spot-foto', ['id' => 'Spot Foto', 'en' => 'Photo Spots'], [
                'id' => 'Spot foto dengan latar alam terbuka dan pemandangan lembah yang menawan.',
                'en' => 'Photo spots set against open nature and a stunning valley view.',
            ], 'DESTINASI', ['spot foto', 'img_4691', 'img_4692']],
            ['suasana-alam', ['id' => 'Suasana Alam', 'en' => 'Natural Scenery'], [
                'id' => 'Rasakan suasana alam yang asri dengan pemandangan terbuka yang cocok untuk bersantai dan melepas penat.',
                'en' => 'Feel the lush natural atmosphere with open views, ideal for relaxing and unwinding.',
            ], 'DESTINASI', ['suasana']],
            ['taman-bermain-anak', ['id' => 'Taman Bermain Anak', 'en' => "Children's Playground"], [
                'id' => 'Arena bermain anak di tengah suasana alam, cocok untuk liburan bersama keluarga.',
                'en' => 'A children\'s play area in a natural setting, ideal for a family holiday.',
            ], 'DESTINASI', ['taman bermain anak']],
            ['camping-ground', ['id' => 'Camping Ground', 'en' => 'Camping Ground'], [
                'id' => 'Berkemah di Wisata Pasirnanjung Geulis dengan suasana yang berbeda dan menyenangkan. Perlengkapan camping bisa disewa di lokasi.',
                'en' => 'Camp at Pasirnanjung Geulis in a different and enjoyable atmosphere. Camping gear can be rented on site.',
            ], 'FASILITAS', ['camping ground']],
        ];
    }

    /**
     * @return list<array{slug: string, name: array{id: string, en: string}, description: array{id: string, en: string}, capacity: int|null, price: int, label: array{id: string, en: string}|null, unit: RentalUnit, contact_only: bool, photos: list<string>}>
     */
    private function facilities(): array
    {
        $saung = fn (string $slug, string $name, int $capacity, string $range, string $size, string $gear, string $gearEn, int $price, string $photo): array => [
            'slug' => $slug,
            'name' => ['id' => $name, 'en' => str_replace('Saung', 'Gazebo', $name)],
            'description' => [
                'id' => "Saung untuk rapat atau seminar kecil, botram bersama keluarga dan teman, serta silaturahmi. Disewa per 4 jam.\nKapasitas {$range} orang. Ukuran {$size} meter. Fasilitas: {$gear}.",
                'en' => "A gazebo for small meetings or seminars, family and friends' picnics, and gatherings. Rented per 4 hours.\nCapacity {$range} people. Size {$size} metres. Facilities: {$gearEn}.",
            ],
            'capacity' => $capacity,
            'price' => $price,
            'label' => ['id' => 'Rp'.number_format($price, 0, ',', '.').' / 4 jam', 'en' => 'Rp'.number_format($price, 0, ',', '.').' / 4 hours'],
            'unit' => RentalUnit::Block,
            'contact_only' => false,
            'photos' => [$photo],
        ];

        $camp = fn (string $slug, string $name, string $nameEn, ?int $capacity, int $price, string $items, string $itemsEn, string $photo): array => [
            'slug' => $slug,
            'name' => ['id' => $name, 'en' => $nameEn],
            'description' => ['id' => "Termasuk: {$items}.", 'en' => "Includes: {$itemsEn}."],
            'capacity' => $capacity,
            'price' => $price,
            'label' => null,
            'contact_only' => false,
            'photos' => [$photo],
        ];

        $facilities = [
            $saung('saung-geulis-1', 'Saung Geulis 1', 20, '15–20', '4 x 5', 'karpet dan listrik', 'carpet and electricity', 100000, 'saung geulis 1'),
            $saung('saung-geulis-2', 'Saung Geulis 2', 40, '25–40', '6 x 6', 'karpet dan listrik', 'carpet and electricity', 100000, 'saung geulis 2'),
            $saung('saung-geulis-3', 'Saung Geulis 3', 50, '40–50', '9 x 6', 'karpet dan listrik', 'carpet and electricity', 150000, 'saung geulis 3'),
            $saung('saung-kecil', 'Saung Kecil', 10, '10', '2,5 x 2,5', 'karpet atau tikar', 'carpet or mat', 50000, 'saung kecil'),
            $saung('saung-segitiga', 'Saung Segitiga', 8, '8', '2,5 x 2,5', 'tikar dan listrik', 'mat and electricity', 50000, 'saung segitiga'),
            $saung('saung-bunga', 'Saung Bunga', 15, '10–15', '2 x 3,5', 'tikar', 'mat', 50000, 'saung bunga'),
            [
                'slug' => 'stage-area-half-day',
                'name' => ['id' => 'Stage Area (Panggung) Half Day', 'en' => 'Stage Area Half Day'],
                'description' => [
                    'id' => "Panggung hiburan untuk karaoke, live music, dan berbagai event. Sewa setengah hari.\nLuas area 6 x 12 meter, muat sekitar 300 orang. Termasuk sound system dan fasilitas lengkap.",
                    'en' => "An entertainment stage for karaoke, live music, and all kinds of events. Half-day rental.\nArea of 6 x 12 metres, fits about 300 people. Includes a sound system and full facilities.",
                ],
                'capacity' => 300,
                'price' => 750000,
                'label' => ['id' => 'Rp750.000 / setengah hari', 'en' => 'Rp750,000 / half day'],
                'contact_only' => true,
                'photos' => ['stage area (panggung) half day'],
            ],
            [
                'slug' => 'stage-area-full-day',
                'name' => ['id' => 'Stage Area (Panggung) Full Day', 'en' => 'Stage Area Full Day'],
                'description' => [
                    'id' => "Panggung hiburan untuk karaoke, live music, dan berbagai event. Sewa sehari penuh.\nLuas area 6 x 12 meter, muat sekitar 300 orang. Termasuk sound system dan fasilitas lengkap.",
                    'en' => "An entertainment stage for karaoke, live music, and all kinds of events. Full-day rental.\nArea of 6 x 12 metres, fits about 300 people. Includes a sound system and full facilities.",
                ],
                'capacity' => 300,
                'price' => 1500000,
                'label' => null,
                'contact_only' => false,
                'photos' => ['stage area (panggung) full day', 'stage area (panggung) 4'],
            ],
            $camp('paket-camping-pemula-2', 'Paket Camping Pemula 2 Orang', 'Beginner Camping Package (2 People)', 2, 120000, '1 tenda kapasitas 4 orang, 1 lampu tenda + baterai, 1 flysheet 3 x 4, 1 kompor bulat/kotak, 1 cooking set, 1 headlamp + baterai, 2 gas, 2 sleeping bag, 3 matras, 10 pasak tambahan', '1 four-person tent, 1 tent lamp + batteries, 1 flysheet 3 x 4, 1 stove, 1 cooking set, 1 headlamp + batteries, 2 gas canisters, 2 sleeping bags, 3 mats, 10 extra pegs', 'paket camping pemula 2 orang'),
            $camp('paket-camping-pemula-4', 'Paket Camping Pemula 4 Orang', 'Beginner Camping Package (4 People)', 4, 160000, '1 tenda kapasitas 4 orang, 1 lampu tenda + baterai, 1 flysheet 3 x 4, 1 kompor bulat/kotak, 1 cooking set, 2 headlamp + baterai, 2 gas, 4 sleeping bag, 4 matras, 10 pasak tambahan', '1 four-person tent, 1 tent lamp + batteries, 1 flysheet 3 x 4, 1 stove, 1 cooking set, 2 headlamps + batteries, 2 gas canisters, 4 sleeping bags, 4 mats, 10 extra pegs', 'paket camping pemula 4 orang'),
            $camp('paket-camping-pemula-6', 'Paket Camping Pemula 6 Orang', 'Beginner Camping Package (6 People)', 6, 200000, '1 tenda kapasitas 6 orang, 1 lampu tenda + baterai, 1 flysheet 3 x 4, 1 kompor bulat/kotak, 1 cooking set, 3 headlamp + baterai, 3 gas, 6 sleeping bag, 5 matras, 10 pasak tambahan', '1 six-person tent, 1 tent lamp + batteries, 1 flysheet 3 x 4, 1 stove, 1 cooking set, 3 headlamps + batteries, 3 gas canisters, 6 sleeping bags, 5 mats, 10 extra pegs', 'paket camping pemula 6 orang'),
            $camp('paket-alat-bbq', 'Paket Alat BBQ', 'BBQ Equipment Package', null, 35000, '1 kompor, 1 gas, 1 panggangan', '1 stove, 1 gas canister, 1 grill', 'paket alat bbq'),
            $camp('paket-camping-family-1', 'Paket Camping Family 1', 'Family Camping Package 1', 6, 160000, 'kapasitas 4–6 orang, 1 tenda Arpenaz 4.0, 1 flysheet 3 x 4, 1 footprint, 1 flysheet pole, 3 lampu tenda + baterai, 5 matras spons', 'capacity 4–6 people, 1 Arpenaz 4.0 tent, 1 flysheet 3 x 4, 1 footprint, 1 flysheet pole, 3 tent lamps + batteries, 5 foam mats', 'paket camping family 1'),
            $camp('paket-camping-family-2', 'Paket Camping Family 2', 'Family Camping Package 2', 9, 180000, 'kapasitas 4–9 orang, 1 tenda Arpenaz 4.1, 1 flysheet 3 x 4, 1 flysheet pole, 3 lampu tenda + baterai, 5 matras spons', 'capacity 4–9 people, 1 Arpenaz 4.1 tent, 1 flysheet 3 x 4, 1 flysheet pole, 3 tent lamps + batteries, 5 foam mats', 'paket camping family 2'),
            $camp('paket-camping-family-3', 'Paket Camping Family 3', 'Family Camping Package 3', 6, 220000, 'kapasitas 4–6 orang, 1 tenda Arpenaz 4.2, 1 flysheet 3 x 4, 1 footprint, 1 flysheet pole, 3 lampu tenda + baterai, 6 matras spons', 'capacity 4–6 people, 1 Arpenaz 4.2 tent, 1 flysheet 3 x 4, 1 footprint, 1 flysheet pole, 3 tent lamps + batteries, 6 foam mats', 'paket camping family 3'),
            $camp('paket-hiking-pemula', 'Paket Hiking Pemula', 'Beginner Hiking Package', 1, 75000, 'untuk 1 orang: 1 carrier + raincover, 1 jaket, 1 sleeping bag, 1 matras spons, 1 sepatu, 1 headlamp + baterai, 1 tracking pole, 1 topi rimba, 1 sarung tangan', 'for 1 person: 1 backpack + rain cover, 1 jacket, 1 sleeping bag, 1 foam mat, 1 pair of shoes, 1 headlamp + batteries, 1 trekking pole, 1 bush hat, 1 pair of gloves', 'paket hiking pemula'),
            [
                'slug' => 'camping-mandiri',
                'name' => ['id' => 'Camping Mandiri', 'en' => 'Self-Equipped Camping'],
                'description' => ['id' => 'Pengunjung membawa perlengkapan tenda sendiri.', 'en' => 'Visitors bring their own camping gear.'],
                'capacity' => null,
                'price' => 15000,
                'label' => ['id' => 'Rp15.000 / orang', 'en' => 'Rp15,000 / person'],
                'contact_only' => true,
                'photos' => [],
            ],
            [
                'slug' => 'sewa-kebutuhan-camping',
                'name' => ['id' => 'Sewa Kebutuhan Camping', 'en' => 'Camping Gear Rental'],
                'description' => [
                    'id' => "Tenda: kapasitas 2 orang Rp25.000, kapasitas 4 orang Rp45.000, kapasitas 6 orang Rp65.000.\nAlat makan: kompor Rp15.000, gas Rp10.000, set alat makan Rp50.000.\nLainnya: lampu tenda Rp20.000, kayu bakar Rp15.000, matras Rp10.000, hammock Rp10.000.",
                    'en' => "Tents: 2 people Rp25,000, 4 people Rp45,000, 6 people Rp65,000.\nCooking: stove Rp15,000, gas Rp10,000, cooking set Rp50,000.\nOther: tent lamp Rp20,000, firewood Rp15,000, mat Rp10,000, hammock Rp10,000.",
                ],
                'capacity' => null,
                'price' => 10000,
                'label' => ['id' => 'Mulai Rp10.000', 'en' => 'From Rp10,000'],
                'contact_only' => true,
                'photos' => [],
            ],
            [
                'slug' => 'lapangan-olahraga',
                'name' => ['id' => 'Lapangan Olahraga', 'en' => 'Sports Field'],
                'description' => ['id' => 'Penyewaan lapangan olahraga.', 'en' => 'Sports field rental.'],
                'capacity' => null,
                'price' => 500000,
                'label' => ['id' => 'Rp500.000 – Rp1.500.000 / hari', 'en' => 'Rp500,000 – Rp1,500,000 / day'],
                'contact_only' => true,
                'photos' => ['lapangan'],
            ],
            [
                'slug' => 'gor',
                'name' => ['id' => 'GOR', 'en' => 'Sports Hall'],
                'description' => ['id' => 'Sistem beli kok atau reguler per tim.', 'en' => 'Pay per shuttlecock, or a regular per-team rate.'],
                'capacity' => null,
                'price' => 0,
                'label' => null,
                'contact_only' => true,
                'photos' => [],
            ],
            [
                'slug' => 'wedding-venue',
                'name' => ['id' => 'Wedding Venue', 'en' => 'Wedding Venue'],
                'description' => [
                    'id' => "Jadikan momen sakral bersama pasangan dengan pesta pernikahan di kawasan Wisata Pasirnanjung Geulis.\nFasilitas: stage area, pelaminan, dekorasi, sound system, hiburan, catering, dokumentasi, dan lain-lain.",
                    'en' => "Make your special day memorable with a wedding at Pasirnanjung Geulis.\nFacilities: stage area, bridal dais, decoration, sound system, entertainment, catering, documentation, and more.",
                ],
                'capacity' => null,
                'price' => 0,
                'label' => null,
                'contact_only' => true,
                'photos' => ['wedding venue'],
            ],
        ];

        return array_values(array_map(fn (array $facility): array => [...$facility, 'unit' => $facility['unit'] ?? RentalUnit::Day], $facilities));
    }

    /**
     * The managers' event list. The document gives no dates (Live Music is every Saturday night, the sheep
     * contest monthly), so every event starts as a draft with a tentative date to be set in the admin.
     *
     * @return list<array{0: string, 1: array{id: string, en: string}, 2: array{id: string, en: string}, 3: CarbonImmutable, 4: list<string>}>
     */
    private function events(): array
    {
        $saturday = fn (int $minimumDays, int $hour): CarbonImmutable => CarbonImmutable::now('Asia/Jakarta')
            ->addDays($minimumDays)
            ->next(CarbonImmutable::SATURDAY)
            ->setTime($hour, 0)
            ->utc();

        return [
            ['family-gathering', ['id' => 'Family Gathering', 'en' => 'Family Gathering'], [
                'id' => "Buat acara bersama keluarga, saudara, teman baik di sekolah, atau di organisasi dan komunitas kalian.\nKegiatan yang bisa dipilih: fun game, LDK, live music, karaoke, camping, botram, BBQ time, photoshoot, videoshoot, dan lainnya.\nPemesanan melalui WhatsApp admin 082117319996.",
                'en' => "Hold a gathering with your family, relatives, close friends from school, or your organisation and community.\nActivities to choose from: fun games, leadership training, live music, karaoke, camping, picnic meals, BBQ time, photoshoots, videoshoots, and more.\nBook through the admin on WhatsApp 082117319996.",
            ], $saturday(14, 9), ['family gathering']],
            ['karaoke-ceria', ['id' => 'Karaoke Ceria', 'en' => 'Karaoke Fun'], [
                'id' => "Setiap hari tersedia fasilitas karaoke untuk seluruh pengunjung: Rp5.000 per lagu atau Rp100.000 per jam. Area dan perlengkapan karaoke juga bisa disewa untuk acara Anda.\nFasilitas: memakai aplikasi YouTube, internet stabil, sound mantap, suasana enak, bisa request rekaman.\nPemesanan melalui WhatsApp admin 082117319996.",
                'en' => "Karaoke is available to every visitor every day: Rp5,000 per song or Rp100,000 per hour. The karaoke area and equipment can also be rented for your event.\nFacilities: YouTube app, stable internet, great sound, a pleasant atmosphere, and recordings on request.\nBook through the admin on WhatsApp 082117319996.",
            ], $saturday(14, 9), ['karaoke']],
            ['live-music', ['id' => 'Live Music & Open Stage', 'en' => 'Live Music & Open Stage'], [
                'id' => "Setiap malam Minggu (Sabtu malam) ditemani live music dengan berbagai genre dan grup, menambah keakraban dan keharmonisan bermalam Minggu di Pasirnanjung Geulis.\nPunya grup band, akustik, atau solo yang mau mengasah skill sekaligus dapat saweran? Ngamen di sini aja! Pendaftaran melalui WhatsApp admin 082117319996.",
                'en' => "Every Saturday night the stage is lively with live music across many genres and groups, adding to the warmth of a weekend evening at Pasirnanjung Geulis.\nGot a band, an acoustic act, or a solo set to hone, and want tips from the crowd? Play here! Sign up through the admin on WhatsApp 082117319996.",
            ], $saturday(7, 19), ['live music']],
            ['pamidangan-domba-garut', ['id' => 'Pamidangan Seni Ketangkasan Domba Garut', 'en' => 'Garut Sheep Agility Contest'], [
                'id' => "Salah satu media penyaluran hobi dalam Seni Ketangkasan Domba Garut (domba adu) yang digelar setiap bulan.\nInformasi dan pendaftaran melalui WhatsApp admin 082117319996.",
                'en' => "An outlet for the hobby of Garut sheep agility contests (ram fighting), held every month.\nInformation and registration through the admin on WhatsApp 082117319996.",
            ], $saturday(21, 9), ['pamidangan domba garut']],
        ];
    }

    /**
     * @return list<array{0: array{id: string, en: string}, 1: array{id: string, en: string}, 2: list<string>}>
     */
    private function posters(): array
    {
        return [
            [['id' => 'Family Gathering', 'en' => 'Family Gathering'], ['id' => 'Poster Family Gathering di Pasirnanjung Geulis', 'en' => 'Family Gathering poster at Pasirnanjung Geulis'], ['family gathering']],
            [['id' => 'Karaoke Ceria', 'en' => 'Karaoke Fun'], ['id' => 'Poster karaoke per lagu dan per jam', 'en' => 'Karaoke per song and per hour poster'], ['karaoke']],
            [['id' => 'Live Music', 'en' => 'Live Music'], ['id' => 'Poster live music setiap malam Minggu', 'en' => 'Weekend live music poster'], ['live music']],
            [['id' => 'Pamidangan Domba Garut', 'en' => 'Garut Sheep Contest'], ['id' => 'Poster pamidangan seni ketangkasan domba Garut', 'en' => 'Garut sheep agility contest poster'], ['pamidangan domba garut 1']],
            [['id' => 'Pamidangan Domba Garut', 'en' => 'Garut Sheep Contest'], ['id' => 'Poster pamidangan domba Garut bulanan', 'en' => 'Monthly Garut sheep contest poster'], ['pamidangan domba garut 2']],
        ];
    }

    /**
     * @return list<array{0: string, 1: array{id: string, en: string}|null, 2: string}>
     */
    private function products(): array
    {
        return [
            ['Kedai Kopi Dialogue', [
                'id' => 'Kedai kopi dengan metode manual brew dan coffee machine, menyajikan berbagai jenis biji kopi pilihan dan aneka makanan cepat saji.',
                'en' => 'A coffee shop with manual brew and espresso machine, serving selected coffee beans and a range of fast food.',
            ], 'kedai kopi dialogue'],
            ['Warung Nasi Bu Kokom', null, 'warung nasi bu kokom'],
            ['Warung Bi Utih', [
                'id' => 'Menjual aneka jajanan, gorengan, kopi sachet, warmindo, dan lainnya.',
                'en' => 'Sells snacks, fried food, sachet coffee, instant noodles, and more.',
            ], 'warung bi utih'],
            ['Kedai Mah Mallika', [
                'id' => 'Menu makan yang lezat dan murah. Tersedia seafood, nasi padang, dan aneka olahan ayam dan ikan (goreng/bakar).',
                'en' => 'Tasty, affordable meals. Seafood, nasi padang, and a range of chicken and fish dishes (fried/grilled).',
            ], 'kedai mah mallika'],
            ['Warung Putri Chikal', [
                'id' => 'Menjual aneka baso, mie instan, dan jajanan lainnya.',
                'en' => 'Sells meatball soup, instant noodles, and other snacks.',
            ], 'warung putri'],
        ];
    }

    /**
     * Profile and visit pages, keyed by the page key the public pages read.
     *
     * @return array<string, array{0: string, 1: array{id: string, en: string}, 2: array{id: string, en: string}}>
     */
    private function pages(): array
    {
        $p = fn (string ...$paragraphs): string => implode('', array_map(fn (string $text): string => '<p>'.$text.'</p>', $paragraphs));
        $list = fn (string $tag, array $items): string => "<{$tag}>".implode('', array_map(fn (string $item): string => '<li>'.$item.'</li>', $items))."</{$tag}>";

        return [
            'profile' => ['profil-wisata', ['id' => 'Identitas Wisata', 'en' => 'Our Identity'], [
                'id' => $p(
                    'Desa Wisata Pasirnanjung Geulis merupakan salah satu destinasi wisata berbasis alam dan agrowisata yang terletak di Kecamatan Cimanggung, Kabupaten Sumedang, Jawa Barat. Dengan keindahan alam yang asri serta kekayaan budaya dan potensi masyarakatnya, Pasirnanjung Geulis hadir sebagai ruang wisata yang menawarkan pengalaman berlibur sekaligus mengenal kehidupan masyarakat pedesaan.',
                    'Kawasan wisata ini menggunakan area tanah carik desa yang luasnya sekitar 9 Ha, namun baru digunakan sekitar 5 Ha. Untuk proses pembangunannya, mayoritas bersumber dari swadaya masyarakat dan bantuan stimulan dari Dana Desa.',
                    'Selain view citylight di malam hari dan keindahan alam, kawasan ini menyajikan berbagai potensi lainnya seperti spot foto, camping ground, pamidangan seni ketangkasan domba Garut, panggung hiburan, layar lebar untuk nonton bareng, arena bermain anak, saung-saung (gazebo), warung UMKM, kedai kopi, mushola dan toilet, serta area parkir yang luas.',
                    'Lebih dari sekadar destinasi rekreasi, Pasirnanjung Geulis menjadi representasi semangat masyarakat desa dalam mengembangkan potensi lokal melalui perpaduan antara pelestarian lingkungan, pengenalan budaya tradisional, dan penguatan ekonomi masyarakat. Seluruh potensi tersebut menjadi bagian dari identitas desa yang terus dikembangkan untuk menciptakan kawasan wisata yang berkelanjutan dan memberikan manfaat bagi masyarakat.',
                ),
                'en' => $p(
                    'Pasirnanjung Geulis Tourism Village is a nature and agrotourism destination in Cimanggung District, Sumedang Regency, West Java. With its lush landscape and rich culture, it offers a holiday experience that also introduces visitors to rural village life.',
                    'The site uses about 9 hectares of village treasury land, of which about 5 hectares are in use so far. Construction was funded mostly by community self-help and stimulus from the Village Fund.',
                    'Besides the night-time city-light view and natural beauty, the area offers photo spots, a camping ground, a Garut sheep agility arena, an entertainment stage, a big screen for watch parties, a children\'s play area, gazebos, local small-business stalls, a coffee shop, a prayer room and toilets, and ample parking.',
                    'More than a recreation destination, Pasirnanjung Geulis reflects the village\'s drive to develop local potential by combining environmental conservation, traditional culture, and a stronger community economy. All of this is part of the village identity, which keeps growing into a sustainable destination that benefits its people.',
                ),
            ]],
            'history' => ['sejarah', ['id' => 'Perjalanan Menuju Pasirnanjung Geulis', 'en' => 'The Journey to Pasirnanjung Geulis'], [
                'id' => $p('Desa Pasirnanjung merupakan desa pemekaran dari Desa Sindangpakuon pada tahun 2007. Dari pemekaran tersebut diwariskan Tanah Kas Desa (Carik) seluas 9 Ha. Pasca pemekaran, Desa Pasirnanjung sudah berganti kepala desa sebanyak 3 kali. Namun di masa kepemimpinan Kades Ibu Susi Herawati, tanah kas desa yang awalnya digarap oleh sekelompok orang untuk menanam singkong, jagung, dan ubi-ubian akhirnya diambil alih oleh Pemerintah Desa dan dijadikan Kawasan Wisata Pasirnanjung Geulis.'),
                'en' => $p('Pasirnanjung Village was formed in 2007 as a split from Sindangpakuon Village, inheriting 9 hectares of village treasury land (Carik). Since then the village has had three heads. During the term of Village Head Susi Herawati, the land, which a group of people had been farming for cassava, corn, and tubers, was taken over by the Village Government and turned into the Pasirnanjung Geulis tourism area.'),
            ]],
            'vision' => ['visi', ['id' => 'Visi', 'en' => 'Vision'], [
                'id' => $p('Terwujudnya Desa Pasirnanjung Geulis (Guyub, Endah, Unggul, Luhung Elmuna, Inovatif, Sejahtera)'),
                'en' => $p('Realising Pasirnanjung Geulis Village (Harmonious, Beautiful, Excellent, Noble in Knowledge, Innovative, Prosperous)'),
            ]],
            'mission' => ['misi', ['id' => 'Misi', 'en' => 'Mission'], [
                'id' => $list('ol', [
                    'Mewujudkan Desa Pasirnanjung sebagai Desa Wisata',
                    'Mengembangkan dan memberdayakan potensi ekonomi masyarakat',
                    'Meningkatkan solidaritas antar umat beragama dan meningkatkan keimanan dan ketakwaan',
                    'Mengoptimalkan peran perangkat desa, Lembaga Desa dan Mitra Kerja Desa',
                    'Meningkatkan indeks kesehatan masyarakat melalui peran bidan desa, desa siaga dan posyandu',
                    'Meningkatkan indeks pendidikan masyarakat berbasis kompetensi lokal',
                    'Mengurangi angka kemiskinan dan kerawanan sosial ekonomi',
                    'Meningkatkan peran serta masyarakat dalam upaya gotong royong',
                    'Menjaga kondusifitas dan kenyamanan di tiap lingkungan',
                    'Mengoptimalkan teknologi informasi berbasis teknologi dan kearifan lokal',
                ]),
                'en' => $list('ol', [
                    'Make Pasirnanjung a tourism village',
                    'Develop and empower the community\'s economic potential',
                    'Strengthen solidarity between religious communities and deepen faith and devotion',
                    'Optimise the role of village officials, village institutions and village partners',
                    'Improve public health through the village midwife, alert village programme and posyandu',
                    'Raise the community\'s education index based on local competence',
                    'Reduce poverty and socio-economic vulnerability',
                    'Increase community participation in mutual cooperation',
                    'Keep every neighbourhood peaceful and comfortable',
                    'Make optimal use of information technology grounded in local wisdom',
                ]),
            ]],
            'management' => ['pengelola', ['id' => 'Pengelola', 'en' => 'Management'], [
                'id' => $p(
                    'Desa Wisata Pasirnanjung Geulis dikelola langsung oleh masyarakat desa melalui Badan Usaha Milik Desa (BUMDes) Pasirnanjung. BUMDes membagi pengelolaan ke dalam beberapa unit usaha, di antaranya Panggung, Saung, Camping Ground, dan UMKM, yang masing-masing memiliki pengelola dengan tugasnya sendiri. Secara keseluruhan terdapat 22 pengelola yang seluruhnya warga asli Desa Pasirnanjung, sehingga kegiatan wisata ini dijalankan dari, oleh, dan untuk masyarakat setempat.',
                    'Pengelolaan wisata juga melibatkan berbagai elemen masyarakat, seperti Karang Taruna, PKK, LPM, serta kelompok kesenian desa yang turut mengisi berbagai acara di panggung. Pemerintah Desa memberikan dukungan penuh, termasuk melalui program Digital Desa yang membekali warga dengan pelatihan digital, sehingga pengelola semakin siap mengembangkan promosi wisata sekaligus menjaga agar manfaatnya dirasakan langsung oleh masyarakat.',
                ),
                'en' => $p(
                    'Pasirnanjung Geulis Tourism Village is run directly by villagers through the village-owned enterprise (BUMDes) Pasirnanjung. BUMDes splits the work into business units, including the Stage, Gazebos, Camping Ground and local small businesses, each with its own managers. In total there are 22 managers, all native residents of Pasirnanjung, so tourism here is run from, by, and for the local community.',
                    'Management also involves Karang Taruna, PKK, LPM and the village arts groups that perform on the stage. The Village Government gives full support, including the Digital Village programme that trains residents in digital skills, so managers are better prepared to promote the destination while keeping its benefits within the community.',
                ),
            ]],
            'potential' => ['pengalaman-wisata', ['id' => 'Pengalaman Wisata dalam Harmoni Alam, Hiburan, dan Budaya', 'en' => 'A Tourism Experience in Harmony with Nature, Entertainment and Culture'], [
                'id' => $p(
                    'Pasirnanjung Geulis menghadirkan pengalaman berwisata dengan suasana alam terbuka, beragam hiburan, serta kegiatan yang mempererat kebersamaan.',
                    '<strong>Menikmati Keindahan Alam.</strong> Rasakan suasana alam yang asri dengan pemandangan terbuka yang cocok untuk bersantai dan melepas penat.',
                    '<strong>Aktivitas dan Petualangan.</strong> Isi waktu dengan kegiatan camping, olahraga, dan aktivitas luar ruang bersama keluarga maupun teman.',
                    '<strong>Hiburan dan Seni Budaya.</strong> Nikmati berbagai pertunjukan musik dan kesenian tradisional Sunda yang turut meramaikan suasana wisata.',
                    '<strong>Ruang untuk Kebersamaan.</strong> Jadikan momen berkumpul lebih berkesan melalui family gathering, acara komunitas, dan berbagai kegiatan bersama.',
                ),
                'en' => $p(
                    'Pasirnanjung Geulis offers an open-air experience with varied entertainment and activities that bring people together.',
                    '<strong>Enjoy the Natural Beauty.</strong> Feel the lush surroundings and open views, ideal for relaxing and unwinding.',
                    '<strong>Activities and Adventure.</strong> Spend your time camping, playing sports, and enjoying the outdoors with family or friends.',
                    '<strong>Entertainment and Culture.</strong> Enjoy music performances and traditional Sundanese arts that liven up the visit.',
                    '<strong>Space for Togetherness.</strong> Make gatherings more memorable with family gatherings, community events, and group activities.',
                ),
            ]],
            'visit_info' => ['informasi-kunjungan', ['id' => 'Informasi Reservasi', 'en' => 'Reservation Information'], [
                'id' => $p('Informasi dasar sebelum melakukan reservasi.').$list('ul', [
                    'Jam operasional: 09.00–23.00 WIB.',
                    'Harga tiket masuk (HTM): gratis untuk kunjungan reguler.',
                    'Penyewaan fasilitas: dikenakan biaya sesuai jenis fasilitas yang digunakan.',
                    'Event khusus: dapat menerapkan sistem tiket tersendiri, misalnya pertunjukan wayang atau DJ.',
                ]),
                'en' => $p('Basic information before you reserve.').$list('ul', [
                    'Opening hours: 09.00–23.00 WIB.',
                    'Entrance ticket: free for regular visits.',
                    'Facility rental: charged according to the facility used.',
                    'Special events: may use their own ticketing, for example wayang or DJ shows.',
                ]),
            ]],
            'terms' => ['ketentuan-reservasi', ['id' => 'Ketentuan Reservasi', 'en' => 'Reservation Terms'], [
                'id' => $list('ol', [
                    'Jam buka normal pukul 09.00 sampai 23.00, kecuali ada pemesanan acara khusus, maka jam buka/tutup disesuaikan.',
                    'Wajib membayar DP 50%.',
                    'Kebijakan refund berlaku jika pembatalan dilakukan oleh pihak pengelola.',
                    'Pembatalan dari pihak penyewa menyebabkan pembayaran dianggap hangus.',
                    'Tidak ada kuota, dan untuk event tertentu selalu ada ticketing.',
                ]),
                'en' => $list('ol', [
                    'Normal opening hours are 09.00 to 23.00, unless a special event is booked, in which case opening and closing times are adjusted.',
                    'A 50% down payment is required.',
                    'Refunds apply if the cancellation comes from the management.',
                    'If the renter cancels, the payment is forfeited.',
                    'There is no quota, and certain events always use ticketing.',
                ]),
            ]],
        ];
    }
}
