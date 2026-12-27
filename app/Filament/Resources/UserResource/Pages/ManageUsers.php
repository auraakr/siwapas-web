<?php

namespace App\Filament\Resources\UserResource\Pages;

use App\Actions\Admin\AdminAccountException;
use App\Actions\Admin\ManageAdminAccount;
use App\Filament\Resources\UserResource;
use App\Models\User;
use Filament\Actions;
use Filament\Resources\Pages\ManageRecords;

class ManageUsers extends ManageRecords
{
    protected static string $resource = UserResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make()
                ->label('Tambah pengguna')
                ->using(function (array $data, Actions\CreateAction $action): User {
                    try {
                        return app(ManageAdminAccount::class)->create(UserResource::actor(), $data);
                    } catch (AdminAccountException $exception) {
                        UserResource::refuse($exception);
                        $action->halt();

                        throw $exception;
                    }
                }),
        ];
    }
}
