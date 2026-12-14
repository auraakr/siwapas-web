<?php

use App\Domain\Catalog\Enums\BookingUnit;
use App\Filament\Resources\FacilityResource\Pages\CreateFacility;
use App\Models\User;
use Livewire\Livewire;

it('names the price after the unit the facility is rented by', function (BookingUnit $unit, string $label) {
    $this->actingAs(User::factory()->admin()->create());

    Livewire::test(CreateFacility::class)
        ->fillForm(['booking_unit' => $unit->value])
        ->assertFormFieldExists('base_price', fn ($field): bool => $field->getLabel() === $label);
})->with([
    [BookingUnit::PerDay, 'Harga dasar per hari'],
    [BookingUnit::PerBlock, 'Harga dasar per blok'],
    [BookingUnit::FixedWindow, 'Harga dasar per paket (satu hari)'],
    [BookingUnit::PerPerson, 'Harga dasar per orang'],
]);
