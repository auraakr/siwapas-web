<?php

namespace App\Domain\Catalog\Enums;

enum RentalUnit: string
{
    /** Rented for whole days: check-in and check-out dates. */
    case Day = 'day';

    /** Rented by the block (default 4 hours): a start time and one or more consecutive blocks. */
    case Block = 'block';
}
