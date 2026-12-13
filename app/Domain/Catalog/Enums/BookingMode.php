<?php

namespace App\Domain\Catalog\Enums;

enum BookingMode: string
{
    /** Booked or registered through the website forms. */
    case Form = 'form';

    /** Booked by chatting with the managers on WhatsApp. */
    case WhatsApp = 'whatsapp';

    /** Shown for information only, without any booking button. */
    case InfoOnly = 'info_only';

    /**
     * @return array<string, string>
     */
    public static function options(): array
    {
        return [
            self::Form->value => 'Formulir di website',
            self::WhatsApp->value => 'Via WhatsApp',
            self::InfoOnly->value => 'Hanya informasi (tanpa tombol pesan)',
        ];
    }
}
