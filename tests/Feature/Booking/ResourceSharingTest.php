<?php

use App\Domain\Booking\Actions\CreateBlockReservation;
use App\Domain\Booking\DTOs\BlockReservationData;
use App\Domain\Booking\Exceptions\FacilityUnavailable;
use App\Domain\Booking\Models\Reservation;
use App\Domain\Catalog\Actions\MoveFacilitiesToResource;
use App\Domain\Catalog\Exceptions\ResourceMoveConflict;
use App\Domain\Catalog\Models\BookableResource;
use App\Domain\Catalog\Models\Facility;
use App\Domain\Payment\DTOs\CustomerData;
use App\Domain\Payment\Models\BankAccount;
use App\Filament\Resources\FacilityResource\Pages\EditFacility;
use App\Models\User;
use Livewire\Livewire;

function bookStage(Facility $facility, string $startTime, string $date = '2030-01-07'): void
{
    app(CreateBlockReservation::class)->handle(new BlockReservationData(
        facilityId: $facility->id,
        date: $date,
        startTime: $startTime,
        blocks: 1,
        guests: 5,
        customer: new CustomerData('Budi', '081234567890', null),
    ));
}

/**
 * @return array{0: Facility, 1: Facility, 2: BookableResource, 3: BookableResource}
 */
function twoStagesWithBookings(): array
{
    $halfResource = BookableResource::factory()->create(['slug' => 'stage-half']);
    $fullResource = BookableResource::factory()->create(['slug' => 'stage-full']);
    $half = Facility::factory()->perBlock(7, 1)->create(['resource_id' => $halfResource->id, 'capacity' => 100]);
    $full = Facility::factory()->fixedWindow()->create(['resource_id' => $fullResource->id, 'capacity' => 100]);

    return [$half, $full, $halfResource, $fullResource];
}

beforeEach(function () {
    $this->travelTo('2026-11-15 03:00:00');
    BankAccount::factory()->create();
});

it('moves facilities and their reservations to another resource', function () {
    [$half, $full, , $fullResource] = twoStagesWithBookings();
    bookStage($half, '09:00');

    $moved = app(MoveFacilitiesToResource::class)->handle([$half->id], $fullResource);

    expect($moved)->toBe(1)
        ->and($half->fresh()->resource_id)->toBe($fullResource->id)
        ->and(Reservation::sole()->resource_id)->toBe($fullResource->id);

    // The place is now shared: Full Day is refused on the day Half Day holds.
    expect(fn () => bookStage($full, '09:00'))->toThrow(FacilityUnavailable::class);
});

it('refuses to move when active reservations would overlap and changes nothing', function () {
    [$half, $full, , $fullResource] = twoStagesWithBookings();
    bookStage($half, '09:00');
    bookStage($full, '09:00');

    expect(fn () => app(MoveFacilitiesToResource::class)->handle([$half->id], $fullResource))
        ->toThrow(ResourceMoveConflict::class);

    expect($half->fresh()->resource_id)->not->toBe($fullResource->id)
        ->and(Reservation::where('facility_id', $half->id)->sole()->resource_id)->toBe($half->resource_id);
});

it('ignores unpaid expired holds when looking for conflicts', function () {
    [$half, $full, , $fullResource] = twoStagesWithBookings();
    bookStage($full, '09:00', '2026-12-20');
    $this->travelTo(now()->addDays(2));
    bookStage($half, '09:00', '2026-12-20');

    expect(app(MoveFacilitiesToResource::class)->conflicts([$half->id], $fullResource))->toBe([]);
});

describe('siwapas:merge-resources', function () {
    it('defaults to a dry run', function () {
        [$half, , $halfResource, $fullResource] = twoStagesWithBookings();

        $this->artisan('siwapas:merge-resources', ['source' => $halfResource->slug, 'target' => $fullResource->slug])
            ->expectsOutputToContain('Dry run')
            ->assertSuccessful();

        expect($half->fresh()->resource_id)->toBe($halfResource->id);
    });

    it('moves facilities and reservations with --force', function () {
        [$half, , $halfResource, $fullResource] = twoStagesWithBookings();
        bookStage($half, '09:00');

        $this->artisan('siwapas:merge-resources', ['source' => $halfResource->slug, 'target' => $fullResource->slug, '--force' => true])
            ->assertSuccessful();

        expect($half->fresh()->resource_id)->toBe($fullResource->id)
            ->and(Reservation::sole()->resource_id)->toBe($fullResource->id)
            ->and($halfResource->fresh()->is_active)->toBeFalse();
    });

    it('aborts on conflicts, even with --force', function () {
        [$half, $full, $halfResource, $fullResource] = twoStagesWithBookings();
        bookStage($half, '09:00');
        bookStage($full, '09:00');

        $this->artisan('siwapas:merge-resources', ['source' => $halfResource->slug, 'target' => $fullResource->slug, '--force' => true])
            ->assertFailed();

        expect($half->fresh()->resource_id)->toBe($halfResource->id);
    });
});

describe('the facility form', function () {
    beforeEach(fn () => $this->actingAs(User::factory()->admin()->create()));

    it('moves reservations when the resource is changed', function () {
        [$half, , , $fullResource] = twoStagesWithBookings();
        bookStage($half, '09:00');

        Livewire::test(EditFacility::class, ['record' => $half->getRouteKey()])
            ->fillForm(['resource_id' => $fullResource->id])
            ->call('save')
            ->assertHasNoFormErrors();

        expect($half->fresh()->resource_id)->toBe($fullResource->id)
            ->and(Reservation::sole()->resource_id)->toBe($fullResource->id);
    });

    it('rejects a change of resource that would collide', function () {
        [$half, $full, $halfResource, $fullResource] = twoStagesWithBookings();
        bookStage($half, '09:00');
        bookStage($full, '09:00');

        Livewire::test(EditFacility::class, ['record' => $half->getRouteKey()])
            ->fillForm(['resource_id' => $fullResource->id])
            ->call('save');

        expect($half->fresh()->resource_id)->toBe($halfResource->id);
    });
});
