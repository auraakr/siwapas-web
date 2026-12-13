<?php

namespace App\Filament\Resources\BookableResourceResource\Pages;

use App\Filament\Resources\BookableResourceResource;
use Filament\Actions;
use Filament\Resources\Pages\ManageRecords;

class ManageBookableResources extends ManageRecords
{
    use ManageRecords\Concerns\Translatable;

    protected static string $resource = BookableResourceResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\LocaleSwitcher::make(),
            Actions\CreateAction::make(),
        ];
    }
}
