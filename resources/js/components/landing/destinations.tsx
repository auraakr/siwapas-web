import { Link } from '@inertiajs/react';
import SectionHeading from '@/components/landing/section-heading';
import DestinationCard from '@/components/site/destination-card';
import { useTranslation } from '@/lib/i18n';
import destinationRoutes from '@/routes/destinations';
import type { Destination } from '@/types/landing';

/**
 * Magazine layout: the intro stays in the left column (sticky on desktop) and the cards sit in two
 * columns of alternating height, like a masonry wall. Both columns start on the same line, and the last
 * card of each column stretches so both end on the same line too. An odd last card spans the full
 * width instead. On phones the cards are one uniform column.
 */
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

    const paired = destinations.length - (destinations.length % 2);
    const columns = [
        destinations.slice(0, paired).filter((_, index) => index % 2 === 0),
        destinations.slice(0, paired).filter((_, index) => index % 2 === 1),
    ];
    const lone = destinations.length % 2 === 1 ? destinations.at(-1) : null;

    return (
        <section id="destinasi" className="scroll-mt-24 bg-cream-dark py-20">
            <div className="mx-auto grid max-w-6xl gap-10 px-4 lg:grid-cols-[1fr_1.5fr]">
                <div className="lg:sticky lg:top-32 lg:self-start lg:pt-6">
                    <SectionHeading
                        eyebrow={t('destinations.eyebrow')}
                        title={t('destinations.title')}
                        description={t('destinations.description')}
                    />
                    {hasMore && (
                        <Link
                            href={destinationRoutes.index()}
                            className="mt-8 hidden w-fit items-center rounded-md border border-forest-200 bg-white px-6 py-3 text-xs font-semibold tracking-wider text-forest-900 uppercase transition hover:bg-forest-50 focus-visible:ring-2 focus-visible:ring-forest-600 focus-visible:ring-offset-2 focus-visible:outline-none lg:inline-flex"
                        >
                            {t('destinations.viewAll')}
                        </Link>
                    )}
                </div>

                <div>
                    <div className="grid gap-5 sm:hidden">
                        {destinations.map((destination) => (
                            <div key={destination.id} data-reveal>
                                <DestinationCard destination={destination} />
                            </div>
                        ))}
                    </div>

                    <div className="hidden items-stretch gap-5 sm:grid sm:grid-cols-2">
                        {columns.map((items, column) => (
                            <div
                                key={column}
                                data-reveal
                                data-reveal-delay={column + 1}
                                className="flex flex-col gap-5"
                            >
                                {items.map((destination, row) => (
                                    <DestinationCard
                                        key={destination.id}
                                        destination={destination}
                                        ratio={
                                            (row + column) % 2 === 0
                                                ? 'tall'
                                                : 'wide'
                                        }
                                        grow={row === items.length - 1}
                                    />
                                ))}
                            </div>
                        ))}
                    </div>

                    {lone && (
                        <div
                            data-reveal="zoom"
                            className="mt-5 hidden sm:block"
                        >
                            <DestinationCard
                                destination={lone}
                                ratio="banner"
                            />
                        </div>
                    )}

                    {hasMore && (
                        <div className="mt-8 text-center lg:hidden">
                            <Link
                                href={destinationRoutes.index()}
                                className="inline-flex items-center rounded-md border border-forest-200 bg-white px-6 py-3 text-xs font-semibold tracking-wider text-forest-900 uppercase transition hover:bg-forest-50 focus-visible:ring-2 focus-visible:ring-forest-600 focus-visible:ring-offset-2 focus-visible:outline-none"
                            >
                                {t('destinations.viewAll')}
                            </Link>
                        </div>
                    )}
                </div>
            </div>
        </section>
    );
}
