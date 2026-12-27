<?php

namespace App\Domain\Payment\Actions;

use App\Domain\Payment\Enums\OrderStatus;
use App\Domain\Payment\Enums\PaymentEventType;
use App\Domain\Payment\Enums\PaymentStatus;
use App\Domain\Payment\Enums\PaymentType;
use App\Domain\Payment\Exceptions\InvalidOrderTransition;
use App\Domain\Payment\Models\Payment;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Admin-only: withdraw the verification of a payment, so it is decided again (verify or reject).
 *
 * - A down payment or full payment goes back to "awaiting verification"; the booking is no longer
 *   confirmed, but the slot stays held. Only while no settlement was verified on top of it.
 * - A settlement goes back to "awaiting settlement verification"; the booking stays secured by its
 *   down payment.
 *
 * The reason is kept in the payment's history and shown to the renter.
 */
class ReopenPayment
{
    public function __construct(private TransitionOrderStatus $transition) {}

    public function handle(Payment $payment, User $admin, string $reason): Payment
    {
        return DB::transaction(function () use ($payment, $admin, $reason): Payment {
            $locked = Payment::query()->with('order')->whereKey($payment->getKey())->lockForUpdate()->firstOrFail();
            $order = $locked->order;

            [$from, $to] = match ($locked->type) {
                PaymentType::Settlement => [OrderStatus::PaidInFull, OrderStatus::AwaitingSettlementVerification],
                PaymentType::DownPayment => [OrderStatus::DpPaid, OrderStatus::AwaitingVerification],
                PaymentType::Full => [OrderStatus::Confirmed, OrderStatus::AwaitingVerification],
            };

            if ($locked->status !== PaymentStatus::Verified || $order->status !== $from) {
                throw InvalidOrderTransition::between($order->status, $to);
            }

            $this->transition->handle($order, $to, $admin, 'Verification withdrawn: '.$reason);

            $order->update($locked->type === PaymentType::Settlement
                ? ['settled_at' => null, 'settlement_method' => null]
                : ['confirmed_at' => null]);

            $locked->update([
                'status' => PaymentStatus::Pending,
                'verified_by' => null,
                'verified_at' => null,
                'rejection_reason' => null,
            ]);

            $locked->recordEvent(PaymentEventType::Reopened, $admin, $reason);

            $payment->setRawAttributes($locked->getAttributes(), true);

            return $payment;
        });
    }
}
