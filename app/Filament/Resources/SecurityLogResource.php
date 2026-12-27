<?php

namespace App\Filament\Resources;

use App\Enums\SecurityEvent;
use App\Filament\Resources\SecurityLogResource\Pages;
use App\Filament\Support\OwnerOnlyResource;
use App\Models\SecurityLog;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Read-only list of sign-ins, failed attempts and account changes, for the owner.
 */
class SecurityLogResource extends Resource
{
    use OwnerOnlyResource;

    protected static ?string $model = SecurityLog::class;

    protected static ?string $navigationIcon = 'heroicon-o-shield-check';

    protected static ?string $navigationGroup = 'Pengaturan';

    protected static ?string $navigationLabel = 'Log Keamanan';

    protected static ?string $modelLabel = 'catatan keamanan';

    protected static ?string $pluralModelLabel = 'log keamanan';

    protected static ?int $navigationSort = 6;

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canEdit(Model $record): bool
    {
        return false;
    }

    public static function canDelete(Model $record): bool
    {
        return false;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['user', 'actor']))
            ->columns([
                Tables\Columns\TextColumn::make('created_at')->label('Waktu')->dateTime('d M Y H:i:s', config('siwapas.display_timezone'))->sortable(),
                Tables\Columns\TextColumn::make('event')->sortable()
                    ->label('Peristiwa')
                    ->badge()
                    ->formatStateUsing(fn (SecurityEvent $state): string => $state->label())
                    ->color(fn (SecurityEvent $state): string => $state->color()),
                Tables\Columns\TextColumn::make('email')->sortable()->label('Akun')->searchable(isIndividual: true)->placeholder('-'),
                Tables\Columns\TextColumn::make('description')->searchable(isIndividual: true)->sortable()->label('Keterangan')->placeholder('-')->wrap(),
                Tables\Columns\TextColumn::make('actor.name')->searchable(isIndividual: true)->label('Dilakukan oleh')->placeholder('-'),
                Tables\Columns\TextColumn::make('ip_address')->sortable()->label('IP')->searchable(isIndividual: true)->placeholder('-'),
                Tables\Columns\TextColumn::make('user_agent')->searchable(isIndividual: true)->label('Browser')->limit(40)->tooltip(fn (SecurityLog $record): ?string => $record->user_agent)->placeholder('-')->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort('id', 'desc')
            ->filters([
                Tables\Filters\SelectFilter::make('event')
                    ->label('Peristiwa')
                    ->options(collect(SecurityEvent::cases())->mapWithKeys(fn (SecurityEvent $event): array => [$event->value => $event->label()])->all()),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListSecurityLogs::route('/'),
        ];
    }
}
