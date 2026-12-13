<?php

namespace App\Domain\Catalog\Services;

use App\Domain\Catalog\Enums\BookingMode;
use App\Domain\Catalog\Models\Facility;
use App\Domain\Content\Services\SiteSettings;
use App\Domain\Event\Models\Event;

/**
 * Decides how a facility or event can be booked right now: its own booking mode, unless the global
 * "online booking" switch is off, which turns every website form into a WhatsApp booking.
 */
class BookingChannel
{
    public function __construct(private SiteSettings $settings) {}

    public function effective(Facility|Event $item): BookingMode
    {
        $mode = $item->booking_mode;

        if ($mode === BookingMode::Form && ! $this->settings->webBookingEnabled()) {
            return BookingMode::WhatsApp;
        }

        return $mode;
    }

    public function acceptsForm(Facility|Event $item): bool
    {
        return $this->effective($item) === BookingMode::Form;
    }
}
