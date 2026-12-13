import type { Translate } from '@/lib/i18n';

/**
 * Adds a prefilled message to a wa.me link; returns the link untouched if it cannot be parsed.
 */
export function withWhatsappText(url: string, text: string): string {
    try {
        const parsed = new URL(url);
        parsed.searchParams.set('text', text);

        return parsed.toString();
    } catch {
        return url;
    }
}

/**
 * The prefilled WhatsApp booking message: item name, price (with unit) and the date when the visitor
 * filled one in.
 */
export function bookingMessage(
    t: Translate,
    item: { name: string; price: string; date?: string },
): string {
    return item.date
        ? t('booking.waMessageDate', item)
        : t('booking.waMessage', item);
}
