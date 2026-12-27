<?php

namespace App\Domain\Payment\Enums;

/**
 * How the renter says they will pay, as on the paper booking form. Cash is handed to the manager on
 * site and recorded in the admin panel; a transfer follows the proof-of-payment flow.
 */
enum PaymentPreference: string
{
    case Cash = 'cash';
    case Transfer = 'transfer';

    public function label(): string
    {
        return match ($this) {
            self::Cash => 'Tunai (Cash)',
            self::Transfer => 'Transfer bank',
        };
    }
}
