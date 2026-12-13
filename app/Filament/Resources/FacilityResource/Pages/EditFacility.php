<?php

namespace App\Filament\Resources\FacilityResource\Pages;

use App\Domain\Catalog\Actions\MoveFacilitiesToResource;
use App\Domain\Catalog\Exceptions\ResourceMoveConflict;
use App\Domain\Catalog\Models\BookableResource;
use App\Domain\Catalog\Models\Facility;
use App\Filament\Resources\FacilityResource;
use Filament\Actions;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Filament\Resources\Pages\EditRecord\Concerns\Translatable;

class EditFacility extends EditRecord
{
    use Translatable;

    protected static string $resource = FacilityResource::class;

    /**
     * Changing the resource moves the facility's reservations along; it is refused when that would
     * double-book the new place.
     */
    protected function beforeSave(): void
    {
        $record = Facility::query()->whereKey($this->getRecord()->getKey())->firstOrFail();
        $newResourceId = filled($this->data['resource_id'] ?? null) ? (int) $this->data['resource_id'] : null;

        if ($newResourceId === $record->resource_id) {
            return;
        }

        try {
            app(MoveFacilitiesToResource::class)->handle(
                [$record->id],
                $newResourceId !== null ? BookableResource::query()->findOrFail($newResourceId) : null,
            );
        } catch (ResourceMoveConflict $e) {
            Notification::make()
                ->title('Tempat tidak dapat diganti')
                ->body('Reservasi aktif fasilitas ini bentrok dengan reservasi di tempat tujuan: '.implode('; ', $e->conflicts))
                ->danger()
                ->persistent()
                ->send();

            $this->halt();
        }
    }

    protected function getHeaderActions(): array
    {
        return [
            Actions\LocaleSwitcher::make(),
            Actions\DeleteAction::make(),
        ];
    }
}
