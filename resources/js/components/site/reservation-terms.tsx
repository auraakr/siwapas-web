import { usePage } from '@inertiajs/react';
import { useTranslation } from '@/lib/i18n';

const FALLBACK_HOURS = '09.00–23.00 WIB';

/**
 * The reservation terms every renter agrees to: opening hours, the down payment and the
 * refund and cancellation rule.
 */
export default function ReservationTerms({
    dpPercentage,
    className = '',
}: {
    dpPercentage: number;
    className?: string;
}) {
    const { t } = useTranslation();
    const { site } = usePage().props;

    return (
        <div className={`rounded-lg bg-cream p-4 text-sm ${className}`}>
            <h3 className="mb-2 font-semibold text-forest-900">
                {t('terms.title')}
            </h3>
            <ul className="list-disc space-y-1 pl-5 text-forest-800/90">
                <li>
                    {t('terms.hours', {
                        hours: site.contact.hours ?? FALLBACK_HOURS,
                    })}
                </li>
                <li>{t('terms.dp', { percent: dpPercentage })}</li>
                <li>{t('terms.refund')}</li>
                <li>{t('terms.forfeit')}</li>
            </ul>
        </div>
    );
}
