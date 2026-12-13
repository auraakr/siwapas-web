<?php

namespace App\Domain\Catalog\Enums;

/**
 * How a facility is rented, which decides the booking form and how the price is worked out.
 * It replaces RentalUnit (day or block), which stays in the table until a later cleanup.
 */
enum BookingUnit: string
{
    /** A date and a number of days (check-in and check-out). */
    case PerDay = 'per_day';

    /** A start time and one or more consecutive blocks of block_hours each. */
    case PerBlock = 'per_block';

    /** A fixed window of one day, such as Full Day 09.00 to 23.00. */
    case FixedWindow = 'fixed_window';

    /** A date, a number of days and a number of people; the price is per person. */
    case PerPerson = 'per_person';

    /**
     * Rented for whole dates: stored from midnight to midnight.
     */
    public function isWholeDay(): bool
    {
        return $this === self::PerDay || $this === self::PerPerson;
    }

    /**
     * Rented for a time range inside one day.
     */
    public function isTimed(): bool
    {
        return $this === self::PerBlock || $this === self::FixedWindow;
    }

    /**
     * @return array<string, string>
     */
    public static function options(): array
    {
        return [
            self::PerDay->value => 'Per hari (tanggal dan jumlah hari)',
            self::PerBlock->value => 'Per blok jam (jam mulai dan jumlah blok)',
            self::FixedWindow->value => 'Paket satu hari penuh (jam tetap)',
            self::PerPerson->value => 'Per orang (tanggal, hari, dan jumlah orang)',
        ];
    }
}
