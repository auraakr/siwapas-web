<?php

namespace App\Domain\Catalog\Services;

use App\Domain\Catalog\Models\Facility;
use Illuminate\Support\Str;

/**
 * Turns a facility into what the public pages show: the photos, the card fields and the details
 * (capacity, size, what is included) that the managers wrote inside the description text.
 *
 * There are no structured fields for those details yet, so they are read from the description,
 * one sentence at a time. Text that matches no known label is never lost: the whole description
 * simply becomes the intro.
 */
class FacilityPresenter
{
    /**
     * Label keys and the words (Indonesian and English) that start a sentence for each.
     *
     * @var array<string, string>
     */
    private const LABELS = [
        'capacity' => 'kapasitas|capacity',
        'size' => 'ukuran|luas area|luas|size',
        'facilities' => 'fasilitas|facilities|amenities',
        'includes' => 'termasuk|includes?|included',
    ];

    /**
     * Fields every facility card needs, on /fasilitas and /kunjungan alike.
     *
     * @return array<string, mixed>
     */
    public function card(Facility $facility): array
    {
        $parts = $this->describe($facility->description);

        return [
            'slug' => $facility->slug,
            'name' => $facility->name,
            'capacity' => $facility->capacity,
            'summary' => $this->summary($parts),
            'image' => $this->images($facility)[0] ?? null,
            'base_price' => $facility->base_price,
            'price_label' => $facility->price_label ?: null,
            'booking_mode' => app(BookingChannel::class)->effective($facility)->value,
            'unit' => $facility->unit->value,
            'booking_unit' => $facility->booking_unit->value,
            'block_hours' => $facility->blockHours(),
        ];
    }

    /**
     * Public URLs of the facility's photos, in upload order.
     *
     * @return list<string>
     */
    public function images(Facility $facility): array
    {
        $urls = [];

        foreach ($facility->getMedia('default') as $media) {
            $urls[] = $media->getUrl();
        }

        return $urls;
    }

    /**
     * Splits the description into an intro and a list of details. Never throws: empty or
     * unrecognised text gives the whole text as the intro and no details.
     *
     * @return array{intro: string, details: list<array{type: string, value: string}>}
     */
    public function describe(?string $description): array
    {
        $text = trim(strip_tags((string) $description));

        if ($text === '') {
            return ['intro' => '', 'details' => []];
        }

        $lines = preg_split('/\R+/u', $text) ?: [$text];
        $lines = array_values(array_filter(array_map('trim', $lines), fn (string $line): bool => $line !== ''));

        $intro = '';
        $details = [];
        $matched = false;

        foreach ($lines as $index => $line) {
            $sentences = preg_split('/(?<=\.)\s+(?=\p{Lu})/u', $line) ?: [$line];
            $found = array_map(fn (string $sentence): ?array => $this->detail($sentence), $sentences);

            // The first line is the intro unless every sentence in it is a recognised detail.
            if ($index === 0 && in_array(null, $found, true)) {
                $intro = $line;

                continue;
            }

            foreach ($sentences as $position => $sentence) {
                $detail = $found[$position];
                $details[] = $detail ?? ['type' => 'note', 'value' => rtrim($sentence, '. ')];
                $matched = $matched || $detail !== null;
            }
        }

        if (! $matched) {
            return ['intro' => $text, 'details' => []];
        }

        return ['intro' => $intro, 'details' => $details];
    }

    /**
     * The short text on a card. The managers' details tell facilities apart (a 4 x 5 m gazebo from a
     * 6 x 6 m one), so they win over the intro, which is often the same for a whole group.
     *
     * @param  array{intro: string, details: list<array{type: string, value: string}>}  $parts
     */
    private function summary(array $parts): ?string
    {
        $values = [];

        foreach ($parts['details'] as $detail) {
            if (in_array($detail['type'], ['size', 'facilities', 'includes'], true)) {
                $values[] = $detail['value'];
            }
        }

        $summary = $values !== [] ? implode(' · ', $values) : $parts['intro'];

        return $summary === '' ? null : Str::limit($summary, 140);
    }

    /**
     * @return array{type: string, value: string}|null
     */
    private function detail(string $sentence): ?array
    {
        foreach (self::LABELS as $type => $words) {
            if (preg_match('/^(?:'.$words.')\b\s*:?\s*(.+)$/iu', trim($sentence), $match) === 1) {
                $value = rtrim(trim($match[1]), '. ');

                return $value === '' ? null : ['type' => $type, 'value' => $value];
            }
        }

        return null;
    }
}
