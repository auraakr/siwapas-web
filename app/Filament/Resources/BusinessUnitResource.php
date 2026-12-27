<?php

namespace App\Filament\Resources;

use App\Domain\Catalog\Models\BusinessUnit;
use App\Filament\Resources\BusinessUnitResource\Pages;
use App\Filament\Support\Sorting;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Concerns\Translatable;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class BusinessUnitResource extends Resource
{
    use Translatable;

    protected static ?string $model = BusinessUnit::class;

    protected static ?string $navigationIcon = 'heroicon-o-building-storefront';

    protected static ?string $navigationGroup = 'Penyewaan';

    protected static ?string $navigationLabel = 'Unit Usaha';

    protected static ?string $modelLabel = 'unit usaha';

    protected static ?string $pluralModelLabel = 'unit usaha';

    protected static ?int $navigationSort = 5;

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\TextInput::make('name')
                ->label('Nama unit')
                ->placeholder('Contoh: Taman bermain anak')
                ->required()
                ->maxLength(255)
                ->columnSpanFull(),
            Forms\Components\Textarea::make('description')
                ->label('Keterangan')
                ->helperText('Fasilitas penunjang yang bisa dipakai pengunjung dan tidak disewakan, misalnya taman bermain anak, mushola, atau toilet.')
                ->rows(4)
                ->columnSpanFull(),
            Forms\Components\SpatieMediaLibraryFileUpload::make('images')
                ->label('Foto')
                ->collection('default')
                ->image()
                ->multiple()
                ->reorderable()
                ->maxSize(5120)
                ->helperText('Foto pertama menjadi foto utama. JPG atau PNG, maksimal 5 MB.')
                ->columnSpanFull(),
            Forms\Components\TextInput::make('sort_order')
                ->label('Urutan')
                ->helperText('Angka kecil tampil lebih dulu. Urutan juga bisa diatur dengan menyeret baris di daftar.')
                ->numeric()
                ->default(0)
                ->required(),
            Forms\Components\Toggle::make('is_published')->label('Tampilkan di situs')->default(true),
        ])->columns(2);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\SpatieMediaLibraryImageColumn::make('images')->label('Foto')->collection('default')->limit(1)->circular(),
                Tables\Columns\TextColumn::make('name')->sortable(query: Sorting::translated('name'))->label('Unit usaha')->searchable(isIndividual: true),
                Tables\Columns\ToggleColumn::make('is_published')->sortable()->label('Tampil'),
                Tables\Columns\TextColumn::make('sort_order')->label('Urutan')->sortable(),
            ])
            ->defaultSort('sort_order')
            ->reorderable('sort_order')
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListBusinessUnits::route('/'),
            'create' => Pages\CreateBusinessUnit::route('/create'),
            'edit' => Pages\EditBusinessUnit::route('/{record}/edit'),
        ];
    }
}
