<?php

use App\Domain\Catalog\Models\Facility;
use App\Models\User;
use Illuminate\Support\Facades\File;
use Inertia\Testing\AssertableInertia as Assert;

/*
 * Tab titles are put together in the browser as "page - site name", so these tests cover the name
 * the server hands over and the server-rendered defaults.
 */

beforeEach(function () {
    // What a deployment gets when APP_NAME is not set.
    config()->set('app.name', 'Laravel');
});

it('names public pages after the site, never after the framework', function (string $screen) {
    $response = $this->get(match ($screen) {
        'home' => route('home'),
        'facility' => route('facilities.show', Facility::factory()->create()),
        'sign in' => route('login'),
    });

    $response->assertInertia(fn (Assert $page) => $page->where('siteName', 'Desa Wisata Pasirnanjung Geulis'));

    preg_match_all('/<title[^>]*>(.*?)<\/title>|property="og:(?:title|site_name)" content="([^"]*)"/s', $response->getContent(), $matches);
    $shown = array_filter([...$matches[1], ...$matches[2]]);

    expect($shown)->not->toBeEmpty()
        ->and(implode(' | ', $shown))->not->toContain('Laravel')->toContain('Desa Wisata Pasirnanjung Geulis');
})->with(['home', 'facility', 'sign in']);

it('hands the settings pages the same site name', function () {
    $this->actingAs(User::factory()->create())
        ->get(route('profile.edit'))
        ->assertInertia(fn (Assert $page) => $page->where('siteName', 'Desa Wisata Pasirnanjung Geulis'));
});

it('builds the title without a build-time variable', function () {
    expect(File::get(resource_path('js/app.tsx')))
        ->toContain('page.props')
        ->not->toContain('VITE_APP_NAME')
        ->not->toContain('Laravel');
});
