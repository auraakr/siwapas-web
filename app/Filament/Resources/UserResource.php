<?php

namespace App\Filament\Resources;

use App\Actions\Admin\AdminAccountException;
use App\Actions\Admin\ManageAdminAccount;
use App\Enums\UserRole;
use App\Filament\Resources\UserResource\Pages;
use App\Filament\Support\OwnerOnlyResource;
use App\Models\User;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Validation\Rules\Password;

/**
 * Owner and staff accounts of the admin panel. Only an owner manages them; there is no public sign-up.
 */
class UserResource extends Resource
{
    use OwnerOnlyResource;

    protected static ?string $model = User::class;

    protected static ?string $navigationIcon = 'heroicon-o-user-group';

    protected static ?string $navigationGroup = 'Pengaturan';

    protected static ?string $navigationLabel = 'Pengguna Admin';

    protected static ?string $modelLabel = 'pengguna';

    protected static ?string $pluralModelLabel = 'pengguna admin';

    protected static ?int $navigationSort = 5;

    /**
     * @return Builder<User>
     */
    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->whereIn('role', array_map(fn (UserRole $role): string => $role->value, UserRole::panelRoles()));
    }

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\TextInput::make('name')->label('Nama')->required()->maxLength(255),
            Forms\Components\TextInput::make('email')
                ->label('Email (untuk login)')
                ->email()
                ->required()
                ->maxLength(255)
                ->unique(ignoreRecord: true),
            Forms\Components\Select::make('role')
                ->label('Peran')
                ->options([
                    UserRole::Owner->value => 'Pemilik: kelola akun, rekening, pengaturan situs',
                    UserRole::Admin->value => 'Staf: konten, reservasi, verifikasi pembayaran',
                ])
                ->default(UserRole::Admin->value)
                ->required()
                ->native(false),
            Forms\Components\TextInput::make('password')
                ->label(fn (string $operation): string => $operation === 'create' ? 'Kata sandi awal' : 'Kata sandi baru (kosongkan jika tidak diganti)')
                ->password()
                ->revealable()
                ->required(fn (string $operation): bool => $operation === 'create')
                ->rule(Password::default())
                ->helperText('Sampaikan ke pengguna lewat jalur aman. Ia dapat menggantinya di Pengaturan akun.')
                ->maxLength(255),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('name')->sortable()->label('Nama')->searchable(isIndividual: true)->description(fn (User $record): string => $record->email),
                Tables\Columns\TextColumn::make('role')->sortable()
                    ->label('Peran')
                    ->badge()
                    ->formatStateUsing(fn (UserRole $state): string => $state->label())
                    ->color(fn (UserRole $state): string => $state === UserRole::Owner ? 'primary' : 'gray'),
                Tables\Columns\IconColumn::make('is_active')->sortable()->label('Aktif')->boolean(),
                Tables\Columns\IconColumn::make('two_factor_confirmed_at')->sortable()
                    ->label('Verifikasi 2 langkah')
                    ->boolean()
                    ->state(fn (User $record): bool => $record->two_factor_confirmed_at !== null),
                Tables\Columns\TextColumn::make('created_at')->sortable()->label('Dibuat')->dateTime('d M Y', config('siwapas.display_timezone'))->toggleable(),
            ])
            ->defaultSort('name')
            ->filters([
                Tables\Filters\SelectFilter::make('role')->label('Peran')->options([
                    UserRole::Owner->value => 'Pemilik',
                    UserRole::Admin->value => 'Staf',
                ]),
                Tables\Filters\TernaryFilter::make('is_active')->label('Aktif'),
            ])
            ->actions([
                Tables\Actions\EditAction::make()
                    ->using(function (User $record, array $data, Tables\Actions\EditAction $action): User {
                        try {
                            return app(ManageAdminAccount::class)->update(self::actor(), $record, $data);
                        } catch (AdminAccountException $exception) {
                            self::refuse($exception);
                            $action->halt();

                            return $record;
                        }
                    }),
                Tables\Actions\Action::make('toggleActive')
                    ->label(fn (User $record): string => $record->is_active ? 'Nonaktifkan' : 'Aktifkan')
                    ->icon(fn (User $record): string => $record->is_active ? 'heroicon-o-lock-closed' : 'heroicon-o-lock-open')
                    ->color(fn (User $record): string => $record->is_active ? 'warning' : 'success')
                    ->requiresConfirmation()
                    ->modalDescription(fn (User $record): string => $record->is_active
                        ? 'Akun tidak bisa masuk lagi dan sesi yang sedang terbuka langsung berakhir. Data tidak dihapus.'
                        : 'Akun dapat masuk lagi dengan kata sandinya.')
                    ->action(function (User $record): void {
                        try {
                            app(ManageAdminAccount::class)->setActive(self::actor(), $record, ! $record->is_active);
                        } catch (AdminAccountException $exception) {
                            self::refuse($exception);

                            return;
                        }

                        Notification::make()->title($record->is_active ? 'Akun diaktifkan.' : 'Akun dinonaktifkan.')->success()->send();
                    }),
                Tables\Actions\DeleteAction::make()
                    ->modalDescription('Akun dihapus permanen. Untuk menutup akses sementara, pilih Nonaktifkan.')
                    ->using(function (User $record, Tables\Actions\DeleteAction $action): bool {
                        try {
                            app(ManageAdminAccount::class)->delete(self::actor(), $record);
                        } catch (AdminAccountException $exception) {
                            self::refuse($exception);
                            $action->halt();

                            return false;
                        }

                        return true;
                    }),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ManageUsers::route('/'),
        ];
    }

    public static function actor(): User
    {
        $user = auth()->user();

        abort_unless($user instanceof User && $user->isOwner(), 403);

        return $user;
    }

    public static function refuse(AdminAccountException $exception): void
    {
        Notification::make()->title($exception->getMessage())->danger()->send();
    }
}
