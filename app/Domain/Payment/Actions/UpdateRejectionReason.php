<?php

namespace App\Domain\Payment\Actions;

use App\Domain\Payment\Enums\OrderStatus;
use App\Domain\Payment\Enums\PaymentEventType;
use App\Domain\Payment\Enums\PaymentStatus;
use App\Domain\Payment\Exceptions\InvalidOrderTransition;
use App\Domain\Payment\Models\Payment;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Admin-only: correct the reason shown to the renter for a rejected payment. The decision itself
 * does not change; the change is added to the payment's history.
 */
class UpdateRejectionReason
{
    public function handle(Payment $payment, User $admin, string $reason): Payment
    {
        return DB::transaction(function () use ($payment, $admin, $reason): Payment {
            $locked = Payment::query()->with('order')->whereKey($payment->getKey())->lockForUpdate()->firstOrFail();

            if ($locked->status !== PaymentStatus::Rejected) {
                throw InvalidOrderTransition::between($locked->order->status, OrderStatus::Rejected);
            }

            $locked->update(['rejection_reason' => $reason]);
            $locked->recordEvent(PaymentEventType::ReasonChanged, $admin, $reason);

            $payment->setRawAttributes($locked->getAttributes(), true);

            return $payment;
        });
    }
}
