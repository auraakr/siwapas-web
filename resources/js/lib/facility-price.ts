import { formatRupiah } from '@/lib/format';
import type { Translate } from '@/lib/i18n';

export type PricedFacility = {
    base_price: number;
    price_label?: string | null;
    contact_only?: boolean;
    unit?: string;
};

/**
 * How a facility's price is shown. Facilities booked through the admin's WhatsApp carry their own
 * price text (or just "contact the admin") instead of a per-day amount.
 */
export function facilityPrice(
    facility: PricedFacility,
    t: Translate,
): { text: string; showFrom: boolean; showUnit: boolean; unitLabel: string } {
    if (facility.contact_only) {
        return {
            text: facility.price_label || t('facilities.contactAdmin'),
            showFrom: false,
            showUnit: false,
            unitLabel: '',
        };
    }

    return {
        text: formatRupiah(facility.base_price),
        showFrom: true,
        showUnit: true,
        unitLabel:
            facility.unit === 'block'
                ? t('facilities.perBlock')
                : t('facilities.perDay'),
    };
}
