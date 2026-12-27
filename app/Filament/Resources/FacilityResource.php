<?php

namespace App\Filament\Resources;

use App\Domain\Catalog\Enums\BookingMode;
use App\Domain\Catalog\Enums\BookingUnit;
use App\Domain\Catalog\Models\BookableResource;
use App\Domain\Catalog\Models\Facility;
use App\Filament\Resources\FacilityResource\Pages;
use App\Filament\Support\Sorting;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Concerns\Translatable;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class FacilityResource extends Resource
{
    use Translatable;

    protected static ?string $model = Facility::class;

    protected static ?string $navigationIcon = 'heroicon-o-home-modern';

    protected static ?string $navigationGroup = 'Penyewaan';

    protected static ?string $navigationLabel = 'Fasilitas Sewa';

    protected static ?string $modelLabel = 'fasilitas';

    protected static ?string $pluralModelLabel = 'fasilitas sewa';

    protected static ?int $navigationSort = 1;

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Section::make('Informasi')->columns(2)->schema([
                Forms\Components\TextInput::make('name')->label('Nama')->required()->maxLength(255),
                Forms\Components\TextInput::make('slug')->label('Slug URL')->required()->alphaDash()->unique(ignoreRecord: true),
                Forms\Components\Textarea::make('description')->label('Deskripsi')->columnSpanFull(),
                Forms\Components\TagsInput::make('rules')->label('Aturan penggunaan')->columnSpanFull(),
                Forms\Components\SpatieMediaLibraryFileUpload::make('images')
                    ->label('Foto')
                    ->collection('default')
                    ->image()
                    ->multiple()
                    ->maxSize(5120)
                    ->columnSpanFull(),
            ]),
            Forms\Components\Section::make('Harga & kapasitas')->columns(4)->schema([
                Forms\Components\Select::make('booking_mode')
                    ->label('Cara pemesanan')
                    ->options(BookingMode::options())
                    ->default(BookingMode::Form->value)
                    ->required()
                    ->live()
                    ->helperText('Form = pemesan mengisi formulir dan membayar DP di website. WhatsApp = tombol "Pesan via WhatsApp". Hanya informasi = tanpa tombol pesan. Jika saklar pemesanan website di Pengaturan Situs dimatikan, mode Formulir diperlakukan sebagai WhatsApp.')
                    ->columnSpanFull(),
                Forms\Components\TextInput::make('price_label')
                    ->label('Teks harga')
                    ->helperText('Tampil di kartu fasilitas, contoh: "Rp100.000 / 4 jam". Kosongkan untuk menampilkan "Hubungi admin".')
                    ->visible(fn (Forms\Get $get): bool => $get('booking_mode') !== BookingMode::Form->value)
                    ->maxLength(120)
                    ->columnSpan(2),
                Forms\Components\TextInput::make('base_price')
                    ->label(fn (Forms\Get $get): string => match (BookingUnit::tryFrom((string) $get('booking_unit'))) {
                        BookingUnit::PerBlock => 'Harga dasar per blok',
                        BookingUnit::FixedWindow => 'Harga dasar per paket (satu hari)',
                        BookingUnit::PerPerson => 'Harga dasar per orang',
                        default => 'Harga dasar per hari',
                    })
                    ->numeric()
                    ->prefix('Rp')
                    ->minValue(0)
                    ->default(0)
                    ->required(fn (Forms\Get $get): bool => $get('booking_mode') === BookingMode::Form->value)
                    ->dehydrateStateUsing(fn (mixed $state): int => (int) $state),
                Forms\Components\TextInput::make('capacity')->label('Kapasitas (orang)')->numeric()->minValue(1),
                Forms\Components\Select::make('booking_unit')
                    ->label('Satuan sewa')
                    ->options(BookingUnit::options())
                    ->default(BookingUnit::PerDay->value)
                    ->required()
                    ->live()
                    ->helperText('Per hari = tanggal masuk/keluar atau tanggal + jumlah hari. Per blok = jam mulai + jumlah blok (saung, Half Day). Jendela tetap = satu hari penuh (Full Day). Per orang = harga x jumlah orang.')
                    ->columnSpanFull(),
                Forms\Components\Select::make('resource_id')
                    ->label('Tempat (resource)')
                    ->options(fn (): array => BookableResource::query()->orderBy('slug')->get()
                        ->mapWithKeys(fn (BookableResource $resource): array => [$resource->id => $resource->getTranslation('name', 'id', false) ?: $resource->slug])
                        ->all())
                    ->searchable()
                    ->helperText('Fasilitas dengan tempat yang sama saling mengunci jadwal (mis. Half Day dan Full Day Stage Area). Mengganti tempat memindahkan juga reservasinya; ditolak jika bentrok.')
                    ->columnSpan(2),
                Forms\Components\Toggle::make('checks_availability')
                    ->label('Cek ketersediaan jadwal')
                    ->default(true)
                    ->helperText('Matikan untuk paket tanpa batas jumlah pemesan di hari yang sama (camping, BBQ, hiking).')
                    ->columnSpan(2),
                Forms\Components\Toggle::make('requires_activity')
                    ->label('Wajib isi jenis kegiatan/event')
                    ->default(false)
                    ->columnSpan(2),
                Forms\Components\TextInput::make('block_hours')
                    ->label('Durasi satu blok (jam)')
                    ->numeric()->minValue(1)->maxValue(24)
                    ->placeholder((string) config('siwapas.block_rental.block_hours'))
                    ->helperText('Kosong = bawaan. Half Day Stage Area: 5 jam.')
                    ->visible(fn (Forms\Get $get): bool => $get('booking_unit') === BookingUnit::PerBlock->value),
                Forms\Components\TextInput::make('max_blocks')
                    ->label('Maksimal blok per pesanan')
                    ->numeric()->minValue(1)->maxValue(6)
                    ->placeholder((string) config('siwapas.block_rental.max_blocks'))
                    ->visible(fn (Forms\Get $get): bool => $get('booking_unit') === BookingUnit::PerBlock->value),
                Forms\Components\TextInput::make('window_start_hour')
                    ->label('Jam buka (0-23)')
                    ->numeric()->minValue(0)->maxValue(23)
                    ->placeholder((string) config('siwapas.block_rental.open_hour'))
                    ->visible(fn (Forms\Get $get): bool => $get('booking_unit') !== null && BookingUnit::tryFrom((string) $get('booking_unit'))?->isTimed() === true),
                Forms\Components\TextInput::make('window_end_hour')
                    ->label('Jam tutup (1-24)')
                    ->numeric()->minValue(1)->maxValue(24)
                    ->placeholder((string) config('siwapas.block_rental.close_hour'))
                    ->helperText('Sewa harus selesai paling lambat jam ini (WIB).')
                    ->visible(fn (Forms\Get $get): bool => $get('booking_unit') !== null && BookingUnit::tryFrom((string) $get('booking_unit'))?->isTimed() === true),
                Forms\Components\TextInput::make('sort_order')->label('Urutan')->numeric()->default(0)->required(),
                Forms\Components\Toggle::make('is_active')->label('Aktif (bisa dipesan)')->default(true),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\SpatieMediaLibraryImageColumn::make('images')->label('Foto')->collection('default')->limit(1)->circular(),
                Tables\Columns\TextColumn::make('name')->sortable(query: Sorting::translated('name'))->label('Nama')->searchable(isIndividual: true),
                Tables\Columns\TextColumn::make('capacity')->sortable()->label('Kapasitas'),
                Tables\Columns\TextColumn::make('base_price')->sortable()->label('Harga dasar')->money('IDR', locale: 'id'),
                Tables\Columns\TextColumn::make('booking_unit')->sortable()->label('Satuan')->badge()->formatStateUsing(fn (BookingUnit $state): string => BookingUnit::options()[$state->value]),
                Tables\Columns\TextColumn::make('booking_mode')->sortable()->label('Pemesanan')->badge()->formatStateUsing(fn (BookingMode $state): string => BookingMode::options()[$state->value]),
                Tables\Columns\IconColumn::make('is_active')->sortable()->label('Aktif')->boolean(),
            ])
            ->defaultSort('sort_order')
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make()
                    ->hidden(fn (Facility $record): bool => $record->reservations()->exists())
                    ->modalDescription('Aturan harga dan tanggal diblokir milik fasilitas ini ikut terhapus.'),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListFacilities::route('/'),
            'create' => Pages\CreateFacility::route('/create'),
            'edit' => Pages\EditFacility::route('/{record}/edit'),
        ];
    }
}
