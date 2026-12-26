import type { MessageKey } from '@/lib/i18n';

type Translate = (
    key: MessageKey,
    params?: Record<string, string | number>,
) => string;

type Field = HTMLInputElement | HTMLSelectElement | HTMLTextAreaElement;

/**
 * Says which input is wrong and why, instead of the browser's generic "Please fill out this field".
 * Each field has its own reason for being required; a few have a message for a bad format or range.
 */
export function validationMessage(field: Field, t: Translate): string {
    const key = (suffix = ''): MessageKey =>
        `validation.${field.name}${suffix}` as MessageKey;
    const has = (candidate: MessageKey) => candidate in messageKeys;
    const validity = field.validity;

    if (validity.patternMismatch && has(key('.pattern'))) {
        return t(key('.pattern'));
    }

    if (validity.typeMismatch && has(key('.type'))) {
        return t(key('.type'));
    }

    if (validity.rangeOverflow && field instanceof HTMLInputElement) {
        return has(key('.max'))
            ? t(key('.max'), { max: field.max })
            : t('validation.generic');
    }

    if (validity.rangeUnderflow && has(key('.range'))) {
        return t(key('.range'));
    }

    if (validity.valueMissing || validity.rangeUnderflow) {
        return has(key()) ? t(key()) : t('validation.required');
    }

    return t('validation.generic');
}

/**
 * The validation message keys, listed once so a field without its own message falls back to a
 * generic one.
 */
const messageKeys: Record<string, true> = Object.fromEntries(
    [
        'customer_name',
        'customer_phone',
        'customer_phone.pattern',
        'customer_email.type',
        'group',
        'address',
        'date',
        'check_in',
        'check_out',
        'check_out.range',
        'start_time',
        'blocks',
        'days',
        'guests',
        'guests.max',
        'activity',
        'other_facilities',
        'arrival_time',
        'departure_time',
        'payment_preference',
        'terms_accepted',
    ].map((name) => [`validation.${name}`, true as const]),
);
