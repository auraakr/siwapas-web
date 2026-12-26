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
 * Admin-only: the renter handed the first payment (down payment or full price) to the officer in
 * cash on site. The order passes through "awaiting verification" and is verified in the same step,
 * so the status history shows who received the money. The rest of a reservation is settled with
 * MarkOrderPaidInFull.
 */
class RecordCashPayment
{
    public function __construct(
        private TransitionOrderStatus $transition,
        private VerifyPayment $verify,
    ) {}

    public function handle(Payment $payment, User $admin): Payment
    {
        return DB::transaction(function () use ($payment, $admin): Payment {
            $locked = Payment::query()->with('order')->whereKey($payment->getKey())->lockForUpdate()->firstOrFail();
            $order = $locked->order;

            $recordable = $locked->status === PaymentStatus::Pending
                && $locked->type !== PaymentType::Settlement
                && $order->status === OrderStatus::PendingPayment
                && ($order->expires_at === null || $order->expires_at->isFuture());

            if (! $recordable) {
                throw InvalidOrderTransition::between($order->status, OrderStatus::AwaitingVerification);
            }

            $locked->update(['method' => Payment::METHOD_CASH]);
            $this->transition->handle($order, OrderStatus::AwaitingVerification, $admin, 'Cash received on site.');

            $this->verify->handle($locked, $admin, PaymentEventType::CashRecorded);

            $payment->setRawAttributes($locked->refresh()->getAttributes(), true);

            return $payment;
        });
    }
}
