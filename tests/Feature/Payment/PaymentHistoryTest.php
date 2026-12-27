<?php

use App\Domain\Booking\Models\Reservation;
use App\Domain\Payment\Actions\RecordCashPayment;
use App\Domain\Payment\Actions\RejectPayment;
use App\Domain\Payment\Actions\ReopenPayment;
use App\Domain\Payment\Actions\UpdateRejectionReason;
use App\Domain\Payment\Actions\VerifyPayment;
use App\Domain\Payment\Enums\OrderStatus;
use App\Domain\Payment\Enums\PaymentEventType;
use App\Domain\Payment\Enums\PaymentStatus;
use App\Domain\Payment\Enums\PaymentType;
use App\Domain\Payment\Exceptions\InvalidOrderTransition;
use App\Domain\Payment\Models\BankAccount;
use App\Domain\Payment\Models\Order;
use App\Domain\Payment\Models\Payment;
use App\Filament\Resources\PaymentResource\Pages\ViewPayment;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;
use Livewire\Livewire;

/**
 * @return list<string>
 */
function eventTypes(Payment $payment): array
{
    return $payment->events()->pluck('type')->map(fn ($type) => $type instanceof PaymentEventType ? $type->value : $type)->all();
}

describe('payment history', function () {
    it('records who decided and why', function () {
        $admin = User::factory()->admin()->create();
        $payment = Payment::factory()->downPayment()->create(['order_id' => Order::factory()->withDownPayment()->awaitingVerification()->create()->id]);

        app(RejectPayment::class)->handle($payment, $admin, 'Nominal kurang');

        $event = $payment->events()->sole();
        expect($event->type)->toBe(PaymentEventType::Rejected)
            ->and($event->note)->toBe('Nominal kurang')
            ->and($event->actor_id)->toBe($admin->id);
    });

    it('records a verification and a cash entry', function () {
        $admin = User::factory()->admin()->create();
        $verified = Payment::factory()->downPayment()->create(['order_id' => Order::factory()->withDownPayment()->awaitingVerification()->create()->id]);
        $cash = Payment::factory()->downPayment()->create(['order_id' => Order::factory()->withDownPayment()->create()->id]);
        Reservation::factory()->create(['order_id' => $cash->order_id]);

        app(VerifyPayment::class)->handle($verified, $admin);
        app(RecordCashPayment::class)->handle($cash, $admin);

        expect(eventTypes($verified))->toBe(['verified'])
            ->and(eventTypes($cash))->toBe(['cash_recorded']);
    });
});

describe('reopen a verified payment', function () {
    it('sends a down payment back to awaiting verification', function () {
        $admin = User::factory()->admin()->create();
        $order = Order::factory()->dpPaid()->create();
        $payment = Payment::factory()->downPayment()->verified()->create(['order_id' => $order->id]);

        app(ReopenPayment::class)->handle($payment, $admin, 'Mutasi belum masuk');

        expect($payment->fresh()->status)->toBe(PaymentStatus::Pending)
            ->and($payment->fresh()->verified_at)->toBeNull()
            ->and($order->fresh()->status)->toBe(OrderStatus::AwaitingVerification)
            ->and($order->fresh()->confirmed_at)->toBeNull()
            ->and($payment->events()->sole()->note)->toBe('Mutasi belum masuk');
    });

    it('sends a full payment back to awaiting verification', function () {
        $admin = User::factory()->admin()->create();
        $order = Order::factory()->confirmed()->create();
        $payment = Payment::factory()->verified()->create(['order_id' => $order->id]);

        app(ReopenPayment::class)->handle($payment, $admin, 'Salah catat');

        expect($order->fresh()->status)->toBe(OrderStatus::AwaitingVerification);
    });

    it('sends a settlement back while the down payment keeps the booking', function () {
        $admin = User::factory()->admin()->create();
        $order = Order::factory()->dpPaid()->create(['status' => OrderStatus::PaidInFull, 'settled_at' => now(), 'settlement_method' => 'transfer']);
        $settlement = Payment::factory()->settlement()->verified()->create(['order_id' => $order->id]);

        app(ReopenPayment::class)->handle($settlement, $admin, 'Bukti buram');

        expect($settlement->fresh()->status)->toBe(PaymentStatus::Pending)
            ->and($order->fresh()->status)->toBe(OrderStatus::AwaitingSettlementVerification)
            ->and($order->fresh()->settled_at)->toBeNull()
            ->and($order->fresh()->settlement_method)->toBeNull();
    });

    it('can be verified again afterwards', function () {
        $admin = User::factory()->admin()->create();
        $order = Order::factory()->dpPaid()->create();
        $payment = Payment::factory()->downPayment()->verified()->create(['order_id' => $order->id]);

        app(ReopenPayment::class)->handle($payment, $admin, 'Cek ulang');
        app(VerifyPayment::class)->handle($payment->fresh(), $admin);

        expect($order->fresh()->status)->toBe(OrderStatus::DpPaid)
            ->and(eventTypes($payment))->toBe(['reopened', 'verified']);
    });

    it('refuses a down payment once the settlement is verified, or a payment that is not verified', function (string $case) {
        $admin = User::factory()->admin()->create();
        $payment = match ($case) {
            'settled' => Payment::factory()->downPayment()->verified()->create([
                'order_id' => Order::factory()->dpPaid()->create(['status' => OrderStatus::PaidInFull])->id,
            ]),
            'pending' => Payment::factory()->downPayment()->create([
                'order_id' => Order::factory()->withDownPayment()->awaitingVerification()->create()->id,
            ]),
        };

        expect(fn () => app(ReopenPayment::class)->handle($payment, $admin, 'Alasan'))->toThrow(InvalidOrderTransition::class);
    })->with(['settled', 'pending']);
});

describe('change a rejection reason', function () {
    it('updates the reason and keeps the decision', function () {
        $admin = User::factory()->admin()->create();
        $payment = Payment::factory()->downPayment()->create(['order_id' => Order::factory()->withDownPayment()->awaitingVerification()->create()->id]);
        app(RejectPayment::class)->handle($payment, $admin, 'Kurang jelas');

        app(UpdateRejectionReason::class)->handle($payment->fresh(), $admin, 'Nominal tidak sesuai');

        expect($payment->fresh()->status)->toBe(PaymentStatus::Rejected)
            ->and($payment->fresh()->rejection_reason)->toBe('Nominal tidak sesuai')
            ->and(eventTypes($payment))->toBe(['rejected', 'reason_changed']);
    });

    it('refuses a payment that was not rejected', function () {
        $admin = User::factory()->admin()->create();
        $payment = Payment::factory()->downPayment()->verified()->create(['order_id' => Order::factory()->dpPaid()->create()->id]);

        expect(fn () => app(UpdateRejectionReason::class)->handle($payment, $admin, 'Alasan'))->toThrow(InvalidOrderTransition::class);
    });
});

describe('admin detail page', function () {
    it('withdraws a verification with a reason and warns first', function () {
        $this->actingAs(User::factory()->admin()->create());
        $order = Order::factory()->dpPaid()->create();
        $payment = Payment::factory()->downPayment()->verified()->create(['order_id' => $order->id]);

        Livewire::test(ViewPayment::class, ['record' => $payment->getRouteKey()])
            ->assertSee('Batalkan verifikasi')
            ->callAction('reopen', ['reason' => ''], ['payment' => $payment->id])
            ->assertHasActionErrors(['reason' => 'required'])
            ->callAction('reopen', ['reason' => 'Mutasi belum masuk'], ['payment' => $payment->id])
            ->assertHasNoActionErrors();

        expect($order->fresh()->status)->toBe(OrderStatus::AwaitingVerification);
    });

    it('edits the reason of a rejected payment', function () {
        $this->actingAs(User::factory()->admin()->create());
        $payment = Payment::factory()->downPayment()->create(['order_id' => Order::factory()->withDownPayment()->awaitingVerification()->create()->id]);
        app(RejectPayment::class)->handle($payment, auth()->user(), 'Kurang jelas');

        Livewire::test(ViewPayment::class, ['record' => $payment->getRouteKey()])
            ->callAction('reason', ['reason' => 'Foto terpotong'], ['payment' => $payment->id])
            ->assertHasNoActionErrors();

        expect($payment->fresh()->rejection_reason)->toBe('Foto terpotong');
    });

    it('does not act on a payment of another order', function () {
        $this->actingAs(User::factory()->admin()->create());
        $own = Payment::factory()->downPayment()->create(['order_id' => Order::factory()->withDownPayment()->awaitingVerification()->create()->id]);
        $other = Payment::factory()->downPayment()->create(['order_id' => Order::factory()->withDownPayment()->awaitingVerification()->create()->id]);

        Livewire::test(ViewPayment::class, ['record' => $own->getRouteKey()])
            ->call('mountAction', 'verify', ['payment' => $other->id])
            ->assertStatus(404);

        expect($other->fresh()->status)->toBe(PaymentStatus::Pending);
    });

    it('is closed to guests and to non-admins', function () {
        $payment = Payment::factory()->create();

        $this->get('/admin/payments/'.$payment->getRouteKey())->assertRedirect();

        $this->actingAs(User::factory()->create())
            ->get('/admin/payments/'.$payment->getRouteKey())
            ->assertForbidden();
    });
});

describe('what the renter sees', function () {
    it('lists the payments with their history and the reason of a withdrawn verification', function () {
        BankAccount::factory()->create();
        $admin = User::factory()->admin()->create();
        $order = Order::factory()->dpPaid()->create();
        $payment = Payment::factory()->downPayment()->verified()->create(['order_id' => $order->id]);
        $payment->recordEvent(PaymentEventType::Verified, $admin);
        app(ReopenPayment::class)->handle($payment->fresh(), $admin, 'Mutasi belum masuk');

        $this->get(route('orders.show', $order))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('order.payment_history.0.type', PaymentType::DownPayment->value)
                ->where('order.payment_history.0.status', 'pending')
                ->where('order.payment_history.0.events.0.type', 'verified')
                ->where('order.payment_history.0.events.1.type', 'reopened')
                ->where('order.payment_history.0.events.1.note', 'Mutasi belum masuk'));
    });

    it('hides payments that have no history yet', function () {
        BankAccount::factory()->create();
        $order = Order::factory()->create();
        Payment::factory()->for($order)->create();

        $this->get(route('orders.show', $order))
            ->assertInertia(fn (Assert $page) => $page->where('order.payment_history', []));
    });
});
