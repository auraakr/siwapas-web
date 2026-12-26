<?php

namespace Database\Factories;

use App\Domain\Payment\Enums\PaymentEventType;
use App\Domain\Payment\Models\Payment;
use App\Domain\Payment\Models\PaymentEvent;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PaymentEvent>
 */
class PaymentEventFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'payment_id' => Payment::factory(),
            'type' => PaymentEventType::ProofUploaded,
            'actor_id' => null,
            'note' => null,
        ];
    }
}
