<?php

namespace App\Filament\Resources;

use App\Domain\Catalog\Models\BookableResource;
use App\Filament\Resources\BookableResourceResource\Pages;
use App\Filament\Support\Sorting;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Concerns\Translatable;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class BookableResourceResource extends Resource
{
    use Translatable;

    protected static ?string $model = BookableResource::class;

    protected static ?string $navigationIcon = 'heroicon-o-key';

    protected static ?string $navigationGroup = 'Penyewaan';

    protected static ?string $navigationLabel = 'Tempat Sewa';

    protected static ?string $modelLabel = 'tempat sewa';

    protected static ?string $pluralModelLabel = 'tempat sewa';

    protected static ?int $navigationSort = 2;

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\TextInput::make('name')->label('Nama')->required()->maxLength(255),
            Forms\Components\TextInput::make('slug')->label('Slug')->required()->alphaDash()->unique(ignoreRecord: true),
            Forms\Components\Toggle::make('is_active')->label('Aktif')->default(true),
            Forms\Components\Placeholder::make('hint')
                ->label('')
                ->content('Fasilitas yang memakai tempat yang sama saling mengunci jadwal. Pilih tempat pada formulir fasilitas.')
                ->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with('facilities'))
            ->columns([
                Tables\Columns\TextColumn::make('name')->sortable(query: Sorting::translated('name'))->label('Nama')->searchable(isIndividual: true),
                Tables\Columns\TextColumn::make('slug')->searchable(isIndividual: true)->sortable()->label('Slug'),
                Tables\Columns\TextColumn::make('facilities')
                    ->label('Fasilitas')
                    ->state(fn (BookableResource $record): string => $record->facilities
                        ->map(fn ($facility): string => (string) $facility->getTranslation('name', 'id', false))
                        ->implode(', ')),
                Tables\Columns\IconColumn::make('is_active')->sortable()->label('Aktif')->boolean(),
            ])
            ->defaultSort('slug')
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make()
                    ->hidden(fn (BookableResource $record): bool => $record->facilities()->exists())
                    ->modalDescription('Tempat yang masih dipakai fasilitas tidak dapat dihapus.'),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ManageBookableResources::route('/'),
        ];
    }
}
