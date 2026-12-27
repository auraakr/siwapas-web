<?php

namespace App\Filament\Resources;

use App\Domain\Content\Models\Testimonial;
use App\Filament\Resources\TestimonialResource\Pages;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Concerns\Translatable;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class TestimonialResource extends Resource
{
    use Translatable;

    protected static ?string $model = Testimonial::class;

    protected static ?string $navigationIcon = 'heroicon-o-chat-bubble-left-right';

    protected static ?string $navigationGroup = 'Konten Wisata';

    protected static ?string $navigationLabel = 'Testimoni Pengunjung';

    protected static ?string $modelLabel = 'testimoni';

    protected static ?string $pluralModelLabel = 'testimoni pengunjung';

    protected static ?int $navigationSort = 7;

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\TextInput::make('name')
                ->label('Nama pengunjung')
                ->required()
                ->maxLength(255),
            Forms\Components\TextInput::make('origin')
                ->label('Asal (opsional)')
                ->placeholder('Contoh: Bandung')
                ->maxLength(255),
            Forms\Components\Textarea::make('quote')
                ->label('Isi testimoni')
                ->helperText('Tulis ulasan seperti yang disampaikan pengunjung. Isi untuk bahasa Indonesia dan Inggris lewat pilihan bahasa di atas; jika salah satunya kosong, bagian ini tidak tampil di bahasa itu.')
                ->required()
                ->rows(4)
                ->maxLength(600)
                ->columnSpanFull(),
            Forms\Components\Select::make('rating')
                ->label('Bintang (opsional)')
                ->options([5 => '5 bintang', 4 => '4 bintang', 3 => '3 bintang', 2 => '2 bintang', 1 => '1 bintang'])
                ->placeholder('Tanpa bintang'),
            Forms\Components\SpatieMediaLibraryFileUpload::make('photo')
                ->label('Foto pengunjung (opsional)')
                ->collection('default')
                ->image()
                ->avatar()
                ->maxSize(5120)
                ->helperText('Gunakan foto hanya jika pengunjung mengizinkan.'),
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
                Tables\Columns\SpatieMediaLibraryImageColumn::make('photo')->label('Foto')->collection('default')->circular(),
                Tables\Columns\TextColumn::make('name')->sortable()->label('Pengunjung')->searchable(isIndividual: true),
                Tables\Columns\TextColumn::make('origin')->searchable(isIndividual: true)->sortable()->label('Asal')->placeholder('-'),
                Tables\Columns\TextColumn::make('quote')->searchable(isIndividual: true)->label('Testimoni')->limit(60),
                Tables\Columns\TextColumn::make('rating')->sortable()->label('Bintang')->placeholder('-'),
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
            'index' => Pages\ListTestimonials::route('/'),
            'create' => Pages\CreateTestimonial::route('/create'),
            'edit' => Pages\EditTestimonial::route('/{record}/edit'),
        ];
    }
}
