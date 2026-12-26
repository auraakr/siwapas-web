<?php

use App\Domain\Booking\Models\Reservation;
use App\Domain\Booking\Services\BookingDocuments;
use App\Domain\Booking\Services\BookingFormSettings;
use App\Domain\Catalog\Models\Facility;
use App\Domain\Payment\Actions\MarkOrderPaidInFull;
use App\Domain\Payment\Actions\RecordCashPayment;
use App\Domain\Payment\Enums\OrderStatus;
use App\Domain\Payment\Enums\PaymentStatus;
use App\Domain\Payment\Enums\PaymentType;
use App\Domain\Payment\Enums\SettlementMethod;
use App\Domain\Payment\Exceptions\InvalidOrderTransition;
use App\Domain\Payment\Models\BankAccount;
use App\Domain\Payment\Models\Order;
use App\Domain\Payment\Models\Payment;
use App\Domain\Payment\Services\RupiahInWords;
use App\Filament\Pages\BookingFormSettingsPage;
use App\Filament\Resources\PaymentResource\Pages\ManagePayments;
use App\Filament\Resources\PaymentResource\Pages\ViewPayment;
use App\Models\User;
use Livewire\Livewire;

/**
 * @return array<string, mixed>
 */
function paperFormBooking(array $overrides = []): array
{
    return [
        'check_in' => now()->addDays(10)->toDateString(),
        'check_out' => now()->addDays(11)->toDateString(),
        'guests' => 12,
        'customer_name' => 'Budi Santoso',
        'customer_phone' => '081234567890',
        'group' => 'Komunitas Pecinta Alam',
        'address' => 'Jl. Pasirnanjung No. 1, Sumedang',
        'activity' => 'Gathering',
        'other_facilities' => 'Sound system',
        'arrival_time' => '09:00',
        'departure_time' => '17:00',
        'payment_preference' => 'cash',
        'terms_accepted' => '1',
        ...$overrides,
    ];
}

beforeEach(fn () => BankAccount::factory()->create());

describe('the paper booking form fields', function () {
    it('stores the group, address, extras, times and payment preference', function () {
        $facility = Facility::factory()->create();

        $this->post(route('reservations.store', $facility), paperFormBooking())->assertSessionHasNoErrors();

        $order = Order::query()->firstOrFail();
        $reservation = Reservation::query()->firstOrFail();

        expect($order->customer_group)->toBe('Komunitas Pecinta Alam')
            ->and($order->customer_address)->toBe('Jl. Pasirnanjung No. 1, Sumedang')
            ->and($order->payment_preference)->toBe('cash')
            ->and($order->terms_accepted_at)->not->toBeNull()
            ->and($reservation->other_facilities)->toBe('Sound system')
            ->and($reservation->arrival_time)->toBe('09:00')
            ->and($reservation->departure_time)->toBe('17:00');
    });

    it('adds no unique code to a cash order but keeps it for a transfer', function () {
        $facility = Facility::factory()->create();

        $this->post(route('reservations.store', $facility), paperFormBooking());
        $this->post(route('reservations.store', $facility), paperFormBooking([
            'check_in' => now()->addDays(20)->toDateString(),
            'check_out' => now()->addDays(21)->toDateString(),
            'payment_preference' => 'transfer',
        ]));

        [$cash, $transfer] = Order::query()->orderBy('id')->get()->all();

        expect($cash->unique_code)->toBe(0)
            ->and($cash->total)->toBe($cash->subtotal)
            ->and($transfer->unique_code)->toBeGreaterThan(0);
    });

    it('refuses a booking whose notes and house rules were not accepted', function () {
        $facility = Facility::factory()->create();

        $this->post(route('reservations.store', $facility), paperFormBooking(['terms_accepted' => null]))
            ->assertSessionHasErrors('terms_accepted');

        expect(Order::count())->toBe(0);
    });

    it('lets the managers switch a field off, so it is neither shown nor stored', function () {
        app(BookingFormSettings::class)->save(['fields' => ['group' => ['enabled' => false, 'required' => false]]]);
        $facility = Facility::factory()->create();

        $this->get(route('facilities.show', $facility))
            ->assertInertia(fn ($page) => $page->where('booking_form.fields.group.enabled', false));

        $this->post(route('reservations.store', $facility), paperFormBooking())->assertSessionHasNoErrors();

        expect(Order::query()->firstOrFail()->customer_group)->toBeNull();
    });

    it('lets the managers make a field mandatory', function () {
        app(BookingFormSettings::class)->save(['fields' => ['address' => ['enabled' => true, 'required' => true]]]);
        $facility = Facility::factory()->create();

        $this->post(route('reservations.store', $facility), paperFormBooking(['address' => null]))
            ->assertSessionHasErrors('address');
    });

    it('skips the notes check when the managers clear every rule in both languages', function () {
        config(['siwapas.booking_form.terms' => ['id' => [], 'en' => []]]);
        $facility = Facility::factory()->create();

        $this->post(route('reservations.store', $facility), paperFormBooking(['terms_accepted' => null]))
            ->assertSessionHasNoErrors();
    });
});

describe('settings of the form and documents', function () {
    it('falls back to the config defaults and keeps what the managers save', function () {
        $settings = app(BookingFormSettings::class);

        expect($settings->terms('id'))->not->toBeEmpty()
            ->and($settings->documents()['form_title'])->toBe('FORM BOOKING AREA WISATA')
            ->and($settings->documents()['officer_name'])->toBeNull();

        $settings->save([
            'terms' => ['id' => ['Aturan satu', ' ', 'Aturan dua'], 'en' => []],
            'documents' => ['form_title' => 'FORMULIR SEWA', 'officer_name' => 'Pak Agus'],
        ]);

        $fresh = app()->make(BookingFormSettings::class);

        expect($fresh->terms('id'))->toBe(['Aturan satu', 'Aturan dua'])
            ->and($fresh->terms('en'))->toBe(config('siwapas.booking_form.terms.en'))
            ->and($fresh->documents()['form_title'])->toBe('FORMULIR SEWA')
            ->and($fresh->documents()['officer_name'])->toBe('Pak Agus');
    });

    it('is editable on the admin page', function () {
        $this->actingAs(User::factory()->admin()->create());

        Livewire::test(BookingFormSettingsPage::class)
            ->fillForm([
                'fields.group.enabled' => false,
                'fields.address.required' => true,
                'terms_id' => "Wajib bersih\nJaga keamanan",
                'documents.form_title' => 'FORM SEWA',
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $settings = app()->make(BookingFormSettings::class);

        expect($settings->enabled('group'))->toBeFalse()
            ->and($settings->required('address'))->toBeTrue()
            ->and($settings->terms('id'))->toBe(['Wajib bersih', 'Jaga keamanan'])
            ->and($settings->documents()['form_title'])->toBe('FORM SEWA');
    });
});

describe('PDF documents', function () {
    it('lets the renter download the booking form through the private link', function () {
        $facility = Facility::factory()->create(['name' => ['id' => 'Saung Kecil']]);
        $this->post(route('reservations.store', $facility), paperFormBooking());
        $order = Order::query()->firstOrFail();

        $response = $this->get(route('orders.form-pdf', $order));

        $response->assertOk();
        expect($response->headers->get('content-type'))->toBe('application/pdf')
            ->and(substr((string) $response->getContent(), 0, 4))->toBe('%PDF');
    });

    it('has no booking form for an order that is not a reservation, and no guessable link', function () {
        $order = Order::factory()->create();

        $this->get(route('orders.form-pdf', $order))->assertNotFound();
        $this->get('/pesanan/tebak-saja/formulir.pdf')->assertNotFound();
    });

    it('issues a receipt only for a verified payment of that same order', function () {
        $order = Order::factory()->dpPaid()->create();
        Reservation::factory()->create(['order_id' => $order->id]);
        $verified = Payment::factory()->downPayment()->verified()->create(['order_id' => $order->id]);
        $pending = Payment::factory()->settlement()->create(['order_id' => $order->id]);
        $other = Payment::factory()->verified()->create();

        $ok = $this->get(route('orders.receipt-pdf', [$order, $verified]));
        $ok->assertOk();
        expect(substr((string) $ok->getContent(), 0, 4))->toBe('%PDF');

        $this->get(route('orders.receipt-pdf', [$order, $pending]))->assertNotFound();
        $this->get(route('orders.receipt-pdf', [$order, $other]))->assertNotFound();
    });

    it('writes how each payment was made on its receipt, also for the settlement', function () {
        $admin = User::factory()->admin()->create();
        $order = Order::factory()->dpPaid()->create();
        Reservation::factory()->create(['order_id' => $order->id]);

        app(MarkOrderPaidInFull::class)->handle($order, $admin, SettlementMethod::Cash);
        $cash = $order->payments()->where('type', PaymentType::Settlement)->firstOrFail();
        $html = app(BookingDocuments::class)->receipt($cash)->getDomPDF()->outputHtml();

        expect($cash->method)->toBe(Payment::METHOD_CASH)
            ->and($html)->toContain('Pelunasan')
            ->and($html)->toContain('Cara bayar')
            ->and($html)->toContain('Tunai');

        $transfer = Payment::factory()->downPayment()->verified()->create(['order_id' => $order->id]);
        $html = app(BookingDocuments::class)->receipt($transfer)->getDomPDF()->outputHtml();

        expect($html)->toContain('Transfer bank')->not->toContain('Tunai');
    });

    it('lists the booking form and the receipts on the order page', function () {
        $order = Order::factory()->dpPaid()->create();
        Reservation::factory()->create(['order_id' => $order->id]);
        Payment::factory()->downPayment()->verified()->create(['order_id' => $order->id]);

        $this->get(route('orders.show', $order))->assertInertia(fn ($page) => $page
            ->where('order.form_pdf_url', route('orders.form-pdf', $order))
            ->has('order.receipts', 1));
    });

    it('writes amounts in Indonesian words', function (int $amount, string $words) {
        expect(app(RupiahInWords::class)->convert($amount))->toBe($words);
    })->with([
        [0, 'nol rupiah'],
        [75000, 'tujuh puluh lima ribu rupiah'],
        [150000, 'seratus lima puluh ribu rupiah'],
        [1000, 'seribu rupiah'],
        [211, 'dua ratus sebelas rupiah'],
        [1250000, 'satu juta dua ratus lima puluh ribu rupiah'],
        [2000001, 'dua juta satu rupiah'],
    ]);
});

describe('recording a cash payment', function () {
    it('verifies the down payment in cash and secures the booking', function () {
        $admin = User::factory()->admin()->create();
        $order = Order::factory()->withDownPayment()->create(['payment_preference' => 'cash', 'unique_code' => 0, 'total' => 500000]);
        $payment = Payment::factory()->downPayment()->create(['order_id' => $order->id]);

        app(RecordCashPayment::class)->handle($payment, $admin);

        expect($payment->fresh()->status)->toBe(PaymentStatus::Verified)
            ->and($payment->fresh()->method)->toBe(Payment::METHOD_CASH)
            ->and($payment->fresh()->verified_by)->toBe($admin->id)
            ->and($order->fresh()->status)->toBe(OrderStatus::DpPaid)
            ->and($order->statusHistories()->pluck('to_status')->map->value->all())
            ->toBe(['awaiting_verification', 'dp_paid']);
    });

    it('refuses a payment that is decided already, a settlement, or one past its deadline', function (string $case) {
        $admin = User::factory()->admin()->create();
        $payment = match ($case) {
            'verified' => Payment::factory()->downPayment()->verified()->create(['order_id' => Order::factory()->dpPaid()->create()->id]),
            'settlement' => Payment::factory()->settlement()->create(['order_id' => Order::factory()->dpPaid()->create()->id]),
            'past the deadline' => Payment::factory()->downPayment()->create([
                'order_id' => Order::factory()->withDownPayment()->create(['expires_at' => now()->subMinute()])->id,
            ]),
        };

        expect(fn () => app(RecordCashPayment::class)->handle($payment, $admin))->toThrow(InvalidOrderTransition::class);
    })->with(['verified', 'settlement', 'past the deadline']);

    it('is offered in the admin payment list and prints the receipt afterwards', function () {
        $this->actingAs(User::factory()->admin()->create());
        $order = Order::factory()->withDownPayment()->create();
        Reservation::factory()->create(['order_id' => $order->id]);
        $payment = Payment::factory()->downPayment()->create(['order_id' => $order->id]);

        Livewire::test(ManagePayments::class)
            ->assertTableActionHidden('receipt', $payment);

        Livewire::test(ViewPayment::class, ['record' => $payment->getRouteKey()])
            ->assertSee('Catat tunai')
            ->callAction('cash', arguments: ['payment' => $payment->id])
            ->assertHasNoActionErrors();

        Livewire::test(ManagePayments::class)
            ->assertTableActionVisible('receipt', $payment->fresh())
            ->callTableAction('receipt', $payment->fresh())
            ->assertFileDownloaded("tanda-terima-{$order->code}-{$payment->id}.pdf");
    });
});
