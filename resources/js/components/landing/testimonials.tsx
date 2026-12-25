import { Star } from 'lucide-react';
import Media from '@/components/landing/media';
import SectionHeading from '@/components/landing/section-heading';
import { useTranslation } from '@/lib/i18n';
import type { Testimonial } from '@/types/landing';

const MAX_RATING = 5;

function initialsOf(name: string): string {
    return name
        .split(/\s+/)
        .filter(Boolean)
        .slice(0, 2)
        .map((word) => word[0]?.toUpperCase() ?? '')
        .join('');
}

function Stars({ rating }: { rating: number }) {
    const { t } = useTranslation();

    return (
        <p
            role="img"
            aria-label={t('testimonials.rating', { rating })}
            className="flex gap-0.5 text-brand-orange"
        >
            {Array.from({ length: MAX_RATING }, (_, index) => (
                <Star
                    key={index}
                    aria-hidden="true"
                    className={
                        index < rating
                            ? 'size-4 fill-current'
                            : 'size-4 text-forest-200'
                    }
                />
            ))}
        </p>
    );
}

/**
 * Visitor reviews entered by the managers in the admin panel. Stays hidden until at least one is
 * published. `reviewsUrl` (the Google Maps link) adds a "read more reviews" link.
 */
export default function Testimonials({
    items,
    reviewsUrl,
}: {
    items: Testimonial[];
    reviewsUrl?: string | null;
}) {
    const { t } = useTranslation();

    if (items.length === 0) {
        return null;
    }

    return (
        <section
            id="testimoni"
            className="scroll-mt-24 bg-cream-dark py-16 sm:py-20"
        >
            <div className="mx-auto max-w-6xl px-4 sm:px-6">
                <SectionHeading
                    centered
                    eyebrow={t('testimonials.eyebrow')}
                    title={t('testimonials.title')}
                />

                <ul className="-mx-4 mt-10 flex snap-x snap-mandatory [scrollbar-width:none] gap-4 overflow-x-auto px-4 pb-4 md:mx-0 md:grid md:grid-cols-2 md:overflow-visible md:px-0 lg:grid-cols-3 [&::-webkit-scrollbar]:hidden">
                    {items.map((item, index) => (
                        <li
                            key={item.id}
                            data-reveal
                            data-reveal-delay={(index % 3) + 1}
                            className="flex w-[85%] shrink-0 snap-start flex-col rounded-2xl border border-forest-100 bg-white p-6 shadow-sm md:w-auto"
                        >
                            {item.rating !== null && (
                                <Stars rating={item.rating} />
                            )}
                            <blockquote
                                className={`leading-relaxed text-forest-900 ${item.rating !== null ? 'mt-3' : ''}`}
                            >
                                “{item.quote}”
                            </blockquote>
                            <div className="mt-auto flex items-center gap-3 pt-5">
                                {item.image ? (
                                    <span className="size-11 shrink-0 overflow-hidden rounded-full bg-forest-100">
                                        <Media
                                            src={item.image}
                                            alt={item.name}
                                            width={88}
                                            height={88}
                                        />
                                    </span>
                                ) : (
                                    <span
                                        aria-hidden="true"
                                        className="flex size-11 shrink-0 items-center justify-center rounded-full bg-forest-800 text-sm font-semibold text-cream"
                                    >
                                        {initialsOf(item.name)}
                                    </span>
                                )}
                                <span className="text-sm">
                                    <span className="block font-semibold text-forest-900">
                                        {item.name}
                                    </span>
                                    {item.origin && (
                                        <span className="block text-forest-700">
                                            {item.origin}
                                        </span>
                                    )}
                                </span>
                            </div>
                        </li>
                    ))}
                </ul>

                {reviewsUrl && (
                    <p className="mt-6 text-center">
                        <a
                            href={reviewsUrl}
                            target="_blank"
                            rel="noopener noreferrer"
                            className="text-sm font-semibold text-clay-dark underline underline-offset-4"
                        >
                            {t('testimonials.more')}
                        </a>
                    </p>
                )}
            </div>
        </section>
    );
}
