import { Link } from '@inertiajs/react';
import SectionHeading from '@/components/landing/section-heading';
import DestinationCard from '@/components/site/destination-card';
import { useTranslation } from '@/lib/i18n';
import destinationRoutes from '@/routes/destinations';
import type { Destination } from '@/types/landing';

export default function Destinations({
    destinations,
    hasMore,
}: {
    destinations: Destination[];
    hasMore: boolean;
}) {
    const { t } = useTranslation();

    if (destinations.length === 0) {
        return null;
    }

    return (
        <section id="destinasi" className="scroll-mt-24 bg-cream-dark py-20">
            <div className="mx-auto max-w-6xl px-4">
                <SectionHeading
                    eyebrow={t('destinations.eyebrow')}
                    title={t('destinations.title')}
                    description={t('destinations.description')}
                />

                <div className="mt-10 grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
                    {destinations.map((destination) => (
                        <DestinationCard
                            key={destination.id}
                            destination={destination}
                        />
                    ))}
                </div>

                {hasMore && (
                    <div className="mt-10 text-center">
                        <Link
                            href={destinationRoutes.index()}
                            className="inline-flex items-center rounded-md border border-forest-200 bg-white px-6 py-3 text-xs font-semibold tracking-wider text-forest-900 uppercase transition hover:bg-forest-50 focus-visible:ring-2 focus-visible:ring-forest-600 focus-visible:ring-offset-2 focus-visible:outline-none"
                        >
                            {t('destinations.viewAll')}
                        </Link>
                    </div>
                )}
            </div>
        </section>
    );
}
