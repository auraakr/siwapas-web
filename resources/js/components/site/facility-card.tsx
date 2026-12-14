import { Link, usePage } from '@inertiajs/react';
import { ArrowRight, MessageCircle, Users } from 'lucide-react';
import Media from '@/components/landing/media';
import { facilityPrice } from '@/lib/facility-price';
import { useTranslation } from '@/lib/i18n';
import { bookingMessage, withWhatsappText } from '@/lib/whatsapp';
import { show } from '@/routes/facilities';

export type FacilityCardData = {
    slug: string;
    name: string;
    capacity: number | null;
    summary: string | null;
    image: string | null;
    base_price: number;
    price_label: string | null;
    booking_mode: string;
    unit: string;
    booking_unit: string;
    block_hours: number;
};

const button =
    'inline-flex min-h-10 items-center justify-center gap-1.5 rounded-md px-4 py-2 text-sm font-semibold transition focus-visible:ring-2 focus-visible:ring-offset-2 focus-visible:outline-none';

/**
 * One facility on /fasilitas and /kunjungan: photo (or a green placeholder), name, capacity, short
 * summary, price with its unit and a button that matches how the facility is booked.
 */
export default function FacilityCard({
    facility,
}: {
    facility: FacilityCardData;
}) {
    const { t } = useTranslation();
    const { site } = usePage().props;
    const price = facilityPrice(facility, t);
    const detail = show(facility.slug);
    const priceText = [price.text, price.showUnit ? price.unitLabel : '']
        .filter(Boolean)
        .join(' ');
    const whatsapp =
        facility.booking_mode === 'whatsapp' && site.contact.whatsapp_url
            ? withWhatsappText(
                  site.contact.whatsapp_url,
                  bookingMessage(t, { name: facility.name, price: priceText }),
              )
            : null;

    return (
        <li className="flex flex-col overflow-hidden rounded-2xl border border-forest-100 bg-white shadow-sm">
            <Link
                href={detail}
                tabIndex={-1}
                aria-hidden="true"
                className="block aspect-[4/3] overflow-hidden"
            >
                <Media
                    src={facility.image}
                    alt={facility.name}
                    width={800}
                    height={600}
                />
            </Link>
            <div className="flex flex-1 flex-col p-5">
                <h3 className="font-serif text-xl font-semibold text-forest-900">
                    <Link
                        href={detail}
                        className="hover:text-clay-dark focus-visible:ring-2 focus-visible:ring-forest-600 focus-visible:outline-none"
                    >
                        {facility.name}
                    </Link>
                </h3>
                {facility.capacity !== null && (
                    <p className="mt-1 flex items-center gap-1.5 text-xs text-forest-700">
                        <Users className="size-3.5" aria-hidden="true" />
                        {t('facilities.capacity', {
                            count: facility.capacity,
                        })}
                    </p>
                )}
                {facility.summary && (
                    <p className="mt-3 line-clamp-3 text-sm leading-relaxed text-forest-800/80">
                        {facility.summary}
                    </p>
                )}
                <div className="mt-auto flex flex-wrap items-end justify-between gap-3 pt-5">
                    <p>
                        {price.showFrom && (
                            <span className="block text-xs text-muted-foreground">
                                {t('facilities.priceFrom')}
                            </span>
                        )}
                        <span className="font-serif text-xl font-semibold text-forest-900">
                            {price.text}
                        </span>
                        {price.showUnit && (
                            <span className="ml-1 text-sm text-muted-foreground">
                                {price.unitLabel}
                            </span>
                        )}
                    </p>
                    {whatsapp ? (
                        <a
                            href={whatsapp}
                            target="_blank"
                            rel="noopener noreferrer"
                            className={`${button} bg-clay-dark text-white hover:bg-clay focus-visible:ring-clay`}
                        >
                            <MessageCircle
                                className="size-4"
                                aria-hidden="true"
                            />
                            {t('facilities.contactCta')}
                        </a>
                    ) : facility.booking_mode === 'form' ? (
                        <Link
                            href={detail}
                            className={`${button} bg-clay-dark text-white hover:bg-clay focus-visible:ring-clay`}
                        >
                            {t('visit.reserve')}
                        </Link>
                    ) : (
                        <Link
                            href={detail}
                            className={`${button} border border-forest-200 text-forest-900 hover:border-forest-600 focus-visible:ring-forest-600`}
                        >
                            {t('facilities.details')}
                            <ArrowRight className="size-4" aria-hidden="true" />
                        </Link>
                    )}
                </div>
            </div>
        </li>
    );
}
