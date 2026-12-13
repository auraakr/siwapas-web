import { Link } from '@inertiajs/react';
import { MapPin } from 'lucide-react';
import Media from '@/components/landing/media';
import { useTranslation } from '@/lib/i18n';
import { cn } from '@/lib/utils';
import destinationRoutes from '@/routes/destinations';
import type { DestinationCard as DestinationCardData } from '@/types/site';

/**
 * One tappable card: the title link stretches over the whole card, so there is a single focus stop.
 */
const ratios = {
    wide: 'aspect-[4/3]',
    tall: 'aspect-[4/5]',
    banner: 'aspect-[4/3] md:aspect-[21/9]',
} as const;

export type DestinationCardRatio = keyof typeof ratios;

/**
 * `ratio` sets the height (wide 4:3, tall 4:5, banner for a full-width last card). With `grow`, the
 * card also stretches to fill the rest of its column so two columns end at the same line.
 */
export default function DestinationCard({
    destination,
    ratio = 'wide',
    grow = false,
}: {
    destination: DestinationCardData;
    ratio?: DestinationCardRatio;
    grow?: boolean;
}) {
    const { t } = useTranslation();

    return (
        <article
            className={cn(
                'group relative isolate w-full overflow-hidden rounded-2xl bg-forest-900 focus-within:ring-2 focus-within:ring-brand-yellow focus-within:ring-offset-2',
                ratios[ratio],
                grow && 'flex-1',
            )}
        >
            <Media
                src={destination.image}
                alt={destination.name}
                width={800}
                height={600}
                className="object-[50%_25%] transition duration-500 group-hover:scale-105"
            />
            <div className="absolute inset-0 bg-linear-to-t from-forest-950/90 via-forest-950/50 to-forest-950/5" />
            <div className="absolute inset-x-0 bottom-0 p-5 text-cream">
                {destination.requires_reservation && (
                    <span className="mb-2 inline-block rounded-full bg-brand-yellow px-2.5 py-0.5 text-[11px] font-semibold text-forest-950">
                        {t('activities.needsReservation')}
                    </span>
                )}
                <h3 className="font-serif text-lg leading-snug font-semibold sm:text-xl">
                    <Link
                        href={destinationRoutes.show(destination.slug)}
                        className="after:absolute after:inset-0 focus-visible:outline-none"
                    >
                        {destination.name}
                    </Link>
                </h3>
                {destination.summary && (
                    <p className="mt-1 line-clamp-2 text-sm text-forest-100">
                        {destination.summary}
                    </p>
                )}
                {destination.address && (
                    <p className="mt-2 flex items-center gap-1.5 text-xs text-forest-200">
                        <MapPin
                            className="size-3.5 shrink-0"
                            aria-hidden="true"
                        />
                        <span className="line-clamp-1">
                            {destination.address}
                        </span>
                    </p>
                )}
            </div>
        </article>
    );
}
