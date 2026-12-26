<?php

namespace App\Filament\Pages;

use App\Domain\Booking\Services\BookingFormSettings;
use App\Filament\Support\OwnerOnlyPage;
use Filament\Forms;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Pages\Page;

/**
 * What the managers can change about the reservation form and the printed documents: which optional
 * fields are shown or mandatory, the notes and house rules, and the PDF titles and signature block.
 *
 * @property Form $form
 */
class BookingFormSettingsPage extends Page implements HasForms
{
    use InteractsWithForms;
    use OwnerOnlyPage;

    protected static ?string $navigationIcon = 'heroicon-o-document-text';

    protected static ?string $navigationGroup = 'Pengaturan';

    protected static ?string $navigationLabel = 'Formulir & Struk';

    protected static ?string $title = 'Formulir Reservasi & Struk';

    protected static ?string $slug = 'formulir-dan-struk';

    protected static ?int $navigationSort = 4;

    protected static string $view = 'filament.pages.payment-settings';

    /**
     * @var array<string, string>
     */
    public const FIELD_LABELS = [
        'group' => 'Nama group / komunitas',
        'address' => 'Alamat',
        'other_facilities' => 'Fasilitas lainnya',
        'arrival_time' => 'Jam masuk & keluar (untuk sewa harian)',
        'payment_preference' => 'Pilihan pembayaran (tunai / transfer)',
    ];

    /**
     * @var array<string, mixed>|null
     */
    public ?array $data = [];

    public function mount(BookingFormSettings $settings): void
    {
        $this->form->fill([
            'fields' => $settings->fields(),
            'terms_id' => implode("\n", $settings->terms('id')),
            'terms_en' => implode("\n", $settings->terms('en')),
            'documents' => $settings->documents(),
        ]);
    }

    public function form(Form $form): Form
    {
        $fieldRows = [];

        foreach (self::FIELD_LABELS as $name => $label) {
            $fieldRows[] = Forms\Components\Fieldset::make($label)->columns(2)->schema([
                Forms\Components\Toggle::make("fields.{$name}.enabled")
                    ->label('Tampilkan di formulir')
                    ->live(),
                Forms\Components\Toggle::make("fields.{$name}.required")
                    ->label('Wajib diisi')
                    ->visible(fn (Forms\Get $get): bool => (bool) $get("fields.{$name}.enabled")),
            ]);
        }

        return $form
            ->statePath('data')
            ->schema([
                Forms\Components\Section::make('Kolom formulir')
                    ->description('Nama penanggung jawab, nomor WhatsApp, jumlah rombongan dan tanggal selalu ada. Atur kolom tambahan dari formulir kertas di bawah ini.')
                    ->schema($fieldRows),
                Forms\Components\Section::make('Catatan & tata tertib')
                    ->description('Ditampilkan di formulir dan dicetak di PDF. Penyewa wajib mencentang persetujuan. Satu poin per baris; kosongkan semuanya untuk memakai isi bawaan.')
                    ->schema([
                        Forms\Components\Textarea::make('terms_id')->label('Bahasa Indonesia (dicetak di PDF)')->rows(9),
                        Forms\Components\Textarea::make('terms_en')->label('English (tampilan web)')->rows(9),
                    ]),
                Forms\Components\Section::make('Dokumen PDF')
                    ->description('Judul dan label pada Form Booking dan Tanda Terima. Nama dan jabatan petugas boleh dikosongkan: kolomnya tercetak kosong untuk diisi dan ditandatangani langsung.')
                    ->columns(2)
                    ->schema([
                        Forms\Components\TextInput::make('documents.form_title')->label('Judul form booking')->maxLength(120),
                        Forms\Components\TextInput::make('documents.form_subtitle')->label('Sub judul form booking')->maxLength(120),
                        Forms\Components\TextInput::make('documents.receipt_title')->label('Judul tanda terima')->maxLength(120),
                        Forms\Components\TextInput::make('documents.receipt_purpose')->label('Kalimat "Untuk pembayaran"')->maxLength(160),
                        Forms\Components\TextInput::make('documents.officer_title')->label('Label petugas di form')->maxLength(80),
                        Forms\Components\TextInput::make('documents.renter_title')->label('Label penyewa di form')->maxLength(80),
                        Forms\Components\TextInput::make('documents.receiver_title')->label('Label penerima di struk')->maxLength(80),
                        Forms\Components\TextInput::make('documents.payer_title')->label('Label pembayar di struk')->maxLength(80),
                        Forms\Components\TextInput::make('documents.officer_name')->label('Nama petugas (opsional)')->maxLength(120),
                        Forms\Components\TextInput::make('documents.officer_position')->label('Jabatan petugas (opsional)')->maxLength(120),
                    ]),
            ]);
    }

    public function save(BookingFormSettings $settings): void
    {
        $state = $this->form->getState();

        $settings->save([
            'fields' => $state['fields'],
            'terms' => [
                'id' => preg_split('/\R/', (string) $state['terms_id']) ?: [],
                'en' => preg_split('/\R/', (string) $state['terms_en']) ?: [],
            ],
            'documents' => $state['documents'],
        ]);

        Notification::make()->title('Pengaturan formulir dan struk disimpan.')->success()->send();
    }
}
