<?php

use App\Domain\Catalog\Models\Facility;
use Inertia\Testing\AssertableInertia as Assert;

/*
 * The pages build the unit label ("/ 5 jam") in the browser from the facility's block_hours, so
 * these tests cover what each page is given, and the dictionary the label comes from.
 */

/**
 * Every "key => text" of one language in resources/js/lib/i18n.ts.
 *
 * @return array<string, string>
 */
function frontendMessages(string $locale): array
{
    $source = file_get_contents(resource_path('js/lib/i18n.ts'));
    [$indonesian, $english] = preg_split('/^(?=const en\b)/m', $source);

    preg_match_all(
        "/^\\s*'([\\w.]+)':\\s*(?:'((?:\\\\.|[^'\\\\])*)'|\"((?:\\\\.|[^\"\\\\])*)\")/m",
        $locale === 'id' ? $indonesian : $english,
        $matches,
        PREG_SET_ORDER,
    );

    return collect($matches)->mapWithKeys(fn (array $match): array => [$match[1] => $match[2].($match[3] ?? '')])->all();
}

/**
 * @return list<string>
 */
function placeholdersIn(string $text): array
{
    preg_match_all('/\{\w+\}/', $text, $matches);
    $found = array_values(array_unique($matches[0]));
    sort($found);

    return $found;
}

it('gives every page the block length of the facility itself', function (?int $stored, int $expected) {
    // Not the shipped default, so an empty block_hours proves the fallback is read from config.
    config()->set('siwapas.block_rental.block_hours', 6);
    $facility = Facility::factory()->perBlock()->create(['block_hours' => $stored]);

    $this->get(route('facilities.index'))->assertInertia(fn (Assert $page) => $page
        ->where('facilities.0.booking_unit', 'per_block')
        ->where('facilities.0.block_hours', $expected));

    $this->get(route('facilities.show', $facility))->assertInertia(fn (Assert $page) => $page
        ->where('facility.booking_unit', 'per_block')
        ->where('facility.block_hours', $expected)
        ->where('block.hours', $expected));

    $this->get(route('visit.show'))->assertInertia(fn (Assert $page) => $page
        ->where('facilities.0.block_hours', $expected));

    $this->get(route('home'))->assertInertia(fn (Assert $page) => $page
        ->where('facilities.0.booking_unit', 'per_block')
        ->where('facilities.0.block_hours', $expected));
})->with([
    'four hours' => [4, 4],
    'five hours' => [5, 5],
    'empty' => [null, 6],
]);

it('sends no unfilled placeholder in the page data', function (string $locale) {
    $facility = Facility::factory()->perBlock(5, 1)->create();

    foreach ([route('home'), route('facilities.index'), route('facilities.show', $facility), route('visit.show')] as $url) {
        $props = $this->withSession(['locale' => $locale])->get($url)->assertOk()->inertiaProps();

        array_walk_recursive($props, function (mixed $value) use ($url): void {
            if (is_string($value)) {
                expect(placeholdersIn($value))->toBe([], "{$url}: {$value}");
            }
        });
    }
})->with(['id', 'en']);

it('uses the same placeholders in Indonesian and English', function () {
    $indonesian = frontendMessages('id');
    $english = frontendMessages('en');

    expect($indonesian)->not->toBeEmpty()
        ->and(array_keys($english))->toEqualCanonicalizing(array_keys($indonesian));

    foreach ($indonesian as $key => $text) {
        expect(placeholdersIn($english[$key]))->toBe(placeholdersIn($text), $key);
    }
});

it('fills every occurrence of a placeholder', function () {
    // "1 blok = {hours} jam" repeats {hours}: replacing only the first one shows the second raw.
    expect(file_get_contents(resource_path('js/lib/i18n.ts')))->toContain('text.replaceAll(`{${name}}`');
});

it('never writes a block length into the texts', function (string $locale) {
    foreach (frontendMessages($locale) as $key => $text) {
        expect($text)->not->toMatch('#(per|/)\s*\d+\s*(jam|hours)#i', $key);
    }
})->with(['id', 'en']);
