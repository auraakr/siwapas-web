<?php

use App\Domain\Catalog\Models\BusinessUnit;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

it('opens the facilities tab by default and the business units tab with ?tab=unit-usaha', function () {
    $this->get(route('facilities.index'))
        ->assertInertia(fn (Assert $page) => $page->where('tab', 'fasilitas'));

    $this->get(route('facilities.index', ['tab' => 'unit-usaha']))
        ->assertInertia(fn (Assert $page) => $page->where('tab', 'unit-usaha'));

    $this->get(route('facilities.index', ['tab' => 'apa-saja']))
        ->assertInertia(fn (Assert $page) => $page->where('tab', 'fasilitas'));
});

it('lists published business units in the managers order, with their photos', function () {
    Storage::fake('public');
    $second = BusinessUnit::factory()->create(['name' => ['id' => 'Mushola'], 'description' => null, 'sort_order' => 2]);
    $first = BusinessUnit::factory()->create(['name' => ['id' => 'Taman bermain anak'], 'description' => ['id' => 'Untuk anak-anak.'], 'sort_order' => 1]);
    $first->addMedia(UploadedFile::fake()->image('taman.jpg'))->toMediaCollection('default');
    $first->addMedia(UploadedFile::fake()->image('taman-2.jpg'))->toMediaCollection('default');
    BusinessUnit::factory()->create(['name' => ['id' => 'Disembunyikan'], 'is_published' => false]);

    $this->get(route('facilities.index', ['tab' => 'unit-usaha']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('public/facilities/index')
            ->has('business_units', 2)
            ->where('business_units.0.name', 'Taman bermain anak')
            ->where('business_units.0.description', 'Untuk anak-anak.')
            ->has('business_units.0.images', 2)
            ->where('business_units.1.name', 'Mushola')
            ->where('business_units.1.description', null)
            ->has('business_units.1.images', 0));

    expect($second->exists)->toBeTrue();
});
