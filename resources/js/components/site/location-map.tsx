import { useTranslation } from '@/lib/i18n';

/**
 * The location as an embedded Google map. The address (or plus code) is the search query, so no API
 * key or coordinates are needed; nothing is shown while the managers have not filled in an address.
 */
export default function LocationMap({
    address,
    className = '',
}: {
    address: string | null | undefined;
    className?: string;
}) {
    const { t, locale } = useTranslation();

    if (!address) {
        return null;
    }

    const src = `https://www.google.com/maps?q=${encodeURIComponent(address)}&hl=${locale}&z=16&output=embed`;

    return (
        <iframe
            title={t('visit.mapTitle')}
            src={src}
            loading="lazy"
            allowFullScreen
            referrerPolicy="no-referrer-when-downgrade"
            className={`h-64 w-full rounded-xl border-0 bg-cream ${className}`}
        />
    );
}
