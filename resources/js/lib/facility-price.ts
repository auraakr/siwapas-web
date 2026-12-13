import { formatRupiah } from '@/lib/format';
import type { MessageKey, Translate } from '@/lib/i18n';

export type PricedFacility = {
    base_price: number;
    price_label?: string | null;
    booking_mode?: string;
    unit?: string;
    booking_unit?: string;
    block_hours?: number;
};

/**
 * The note under the price, following the facility's unit (per day or night, per 4 hours, per
 * package or per person).
 */
export function priceNoteKey(bookingUnit?: string): MessageKey {
    switch (bookingUnit) {
        case 'per_block':
            return 'booking.priceNote.block';
        case 'fixed_window':
            return 'booking.priceNote.window';
        case 'per_person':
            return 'booking.priceNote.person';
        default:
            return 'booking.priceNote.day';
    }
}

/**
 * How a facility's price is shown: the managers' own price text when there is one, else the base
 * price with its unit, else "contact the admin".
 */
export function facilityPrice(
    facility: PricedFacility,
    t: Translate,
): { text: string; showFrom: boolean; showUnit: boolean; unitLabel: string } {
    // Facilities booked through the admin show their own price text, else the base price. Only
    // when there is no price at all do visitors see "contact the admin".
    if (facility.booking_mode && facility.booking_mode !== 'form') {
        if (facility.price_label) {
            return {
                text: facility.price_label,
                showFrom: false,
                showUnit: false,
                unitLabel: '',
            };
        }

        if (facility.base_price <= 0) {
            return {
                text: t('facilities.contactAdmin'),
                showFrom: false,
                showUnit: false,
                unitLabel: '',
            };
        }
    }

    return {
        text: formatRupiah(facility.base_price),
        showFrom: true,
        showUnit: true,
        unitLabel: unitLabel(facility, t),
    };
}

function unitLabel(facility: PricedFacility, t: Translate): string {
    if (facility.booking_unit === 'per_block') {
        return t('facilities.perHours', { hours: facility.block_hours ?? 4 });
    }

    if (facility.booking_unit === 'per_person') {
        return t('facilities.perPerson');
    }

    if (!facility.booking_unit && facility.unit === 'block') {
        return t('facilities.perBlock');
    }

    return t('facilities.perDay');
}
