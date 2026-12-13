<?php

use App\Domain\Catalog\Models\Facility;
use App\Domain\Catalog\Services\FacilityPresenter;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

const GAZEBO_TEXT = "Saung untuk rapat atau seminar kecil. Disewa per 4 jam.\nKapasitas 15–20 orang. Ukuran 4 x 5 meter. Fasilitas: karpet dan listrik.";

describe('description parsing', function () {
    it('splits the intro from capacity, size and amenities', function () {
        $parts = app(FacilityPresenter::class)->describe(GAZEBO_TEXT);

        expect($parts['intro'])->toBe('Saung untuk rapat atau seminar kecil. Disewa per 4 jam.')
            ->and($parts['details'])->toBe([
                ['type' => 'capacity', 'value' => '15–20 orang'],
                ['type' => 'size', 'value' => '4 x 5 meter'],
                ['type' => 'facilities', 'value' => 'karpet dan listrik'],
            ]);
    });

    it('reads the English labels too', function () {
        $parts = app(FacilityPresenter::class)->describe("A gazebo for meetings.\nCapacity 10 people. Size 2.5 x 2.5 meters. Facilities: a mat.");

        expect(array_column($parts['details'], 'type'))->toBe(['capacity', 'size', 'facilities']);
    });

    it('keeps text without any known pattern whole as the intro', function () {
        $text = "Tempat yang nyaman untuk keluarga.\nBuka setiap hari.";
        $parts = app(FacilityPresenter::class)->describe($text);

        expect($parts)->toBe(['intro' => $text, 'details' => []]);
    });

    it('gives an empty intro and no details for an empty description', function (?string $description) {
        expect(app(FacilityPresenter::class)->describe($description))->toBe(['intro' => '', 'details' => []]);
    })->with([null, '', "  \n "]);

    it('survives odd text without raising an error', function () {
        $parts = app(FacilityPresenter::class)->describe("Kapasitas\n:::\n\u{1F3D5} Ukuran: \n.");

        expect($parts)->toHaveKeys(['intro', 'details']);
    });

    it('lets a line that holds only details become details with no intro', function () {
        $parts = app(FacilityPresenter::class)->describe('Termasuk: 1 carrier, 1 jaket, 1 sleeping bag.');

        expect($parts['intro'])->toBe('')
            ->and($parts['details'])->toBe([['type' => 'includes', 'value' => '1 carrier, 1 jaket, 1 sleeping bag']]);
    });
});

describe('card summary', function () {
    it('tells gazebos apart by size and amenities instead of the shared intro', function () {
        $small = Facility::factory()->create(['description' => ['id' => "Saung untuk rapat.\nKapasitas 10 orang. Ukuran 2,5 x 2,5 meter. Fasilitas: karpet."]]);
        $large = Facility::factory()->create(['description' => ['id' => "Saung untuk rapat.\nKapasitas 40 orang. Ukuran 6 x 6 meter. Fasilitas: karpet dan listrik."]]);

        $presenter = app(FacilityPresenter::class);

        expect($presenter->card($small)['summary'])->toBe('2,5 x 2,5 meter · karpet')
            ->and($presenter->card($large)['summary'])->toBe('6 x 6 meter · karpet dan listrik');
    });

    it('falls back to the intro, and to null without a description', function () {
        $plain = Facility::factory()->create(['description' => ['id' => 'Aula luas untuk acara.']]);
        $empty = Facility::factory()->create(['description' => null]);

        $presenter = app(FacilityPresenter::class);

        expect($presenter->card($plain)['summary'])->toBe('Aula luas untuk acara.')
            ->and($presenter->card($empty)['summary'])->toBeNull();
    });
});

describe('photos', function () {
    beforeEach(function () {
        Storage::fake('public');
        $this->facility = Facility::factory()->create(['description' => ['id' => GAZEBO_TEXT]]);
        $this->facility->addMedia(UploadedFile::fake()->image('depan.jpg'))->toMediaCollection('default');
        $this->facility->addMedia(UploadedFile::fake()->image('samping.jpg'))->toMediaCollection('default');
    });

    it('sends the photo to the facilities list', function () {
        $this->get(route('facilities.index'))->assertInertia(fn (Assert $page) => $page
            ->where('facilities.0.image', fn (?string $url): bool => str_contains((string) $url, 'depan.jpg'))
            ->where('facilities.0.summary', '4 x 5 meter · karpet dan listrik'));
    });

    it('sends every photo and the details to the detail page', function () {
        $this->get(route('facilities.show', $this->facility))->assertInertia(fn (Assert $page) => $page
            ->has('facility.images', 2)
            ->where('facility.details.1', ['type' => 'size', 'value' => '4 x 5 meter'])
            ->where('facility.description', 'Saung untuk rapat atau seminar kecil. Disewa per 4 jam.'));
    });

    it('sends the same card fields to the visit page', function () {
        $this->get(route('visit.show'))->assertInertia(fn (Assert $page) => $page
            ->where('facilities.0.image', fn (?string $url): bool => str_contains((string) $url, 'depan.jpg'))
            ->where('facilities.0.slug', $this->facility->slug));
    });

    it('sends no photo, but a working page, for a facility without any', function () {
        $bare = Facility::factory()->create();

        $this->get(route('facilities.show', $bare))->assertOk()
            ->assertInertia(fn (Assert $page) => $page->where('facility.images', []));
    });
});

describe('price shown for whatsapp facilities', function () {
    it('sends the price text, or the base price, so the card never says "contact the admin" needlessly', function (int $price, ?string $label) {
        Facility::factory()->viaWhatsApp()->create([
            'base_price' => $price,
            'price_label' => $label === null ? null : ['id' => $label, 'en' => $label],
        ]);

        $this->get(route('facilities.index'))->assertInertia(fn (Assert $page) => $page
            ->where('facilities.0.booking_mode', 'whatsapp')
            ->where('facilities.0.base_price', $price)
            ->where('facilities.0.price_label', $label));
    })->with([
        'label wins' => [750000, 'Rp750.000 / paket'],
        'base price without label' => [750000, null],
        'no price at all' => [0, null],
    ]);
});
