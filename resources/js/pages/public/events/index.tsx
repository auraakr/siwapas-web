import { Head, Link } from '@inertiajs/react';
import { ArrowRight, ArrowUpRight, MapPin } from 'lucide-react';
import { useRef, type PointerEvent } from 'react';
import Media from '@/components/landing/media';
import EventCalendar, {
    type EventCalendarData,
} from '@/components/site/event-calendar';
import HostEvent from '@/components/site/host-event';
import PageTitle from '@/components/site/page-title';
import { formatRupiah, formatTime } from '@/lib/format';
import { useTranslation } from '@/lib/i18n';
import { show } from '@/routes/events';
import type { EventVenue } from '@/types/landing';

type EventSummary = {
    slug: string;
    title: string;
    summary: string | null;
    starts_at: string;
    location_name: string | null;
    fee: number;
    image: string | null;
};

const BADGE_REST = { left: '50%', top: '2.5rem' };

/**
 * One event: a full photo with the date in a corner circle. On a mouse the "Detail" badge trails the
 * cursor over the card; with touch or the keyboard it stays at the top centre.
 */
function EventCard({ event }: { event: EventSummary }) {
    const { t, locale } = useTranslation();
    const tag = locale === 'en' ? 'en-GB' : 'id-ID';
    const badge = useRef<HTMLSpanElement>(null);
    // Fixed zone: the server and the browser must print the same day, or hydration complains.
    const part = (options: Intl.DateTimeFormatOptions) =>
        new Intl.DateTimeFormat(tag, {
            timeZone: 'Asia/Jakarta',
            ...options,
        }).format(new Date(event.starts_at));

    const follow = (pointer: PointerEvent<HTMLAnchorElement>) => {
        if (pointer.pointerType !== 'mouse' || !badge.current) {
            return;
        }

        const box = pointer.currentTarget.getBoundingClientRect();

        badge.current.style.left = `${pointer.clientX - box.left}px`;
        badge.current.style.top = `${pointer.clientY - box.top}px`;
    };

    const rest = () => {
        if (badge.current) {
            badge.current.style.left = BADGE_REST.left;
            badge.current.style.top = BADGE_REST.top;
        }
    };

    return (
        <Link
            href={show(event.slug)}
            onPointerMove={follow}
            onPointerLeave={rest}
            className="group relative isolate block aspect-[4/3] overflow-hidden rounded-lg bg-forest-800 focus-visible:ring-2 focus-visible:ring-brand-orange focus-visible:ring-offset-2 focus-visible:outline-none sm:aspect-[16/10]"
        >
            <Media
                src={event.image}
                alt=""
                width={1000}
                height={625}
                className="object-[50%_30%] transition duration-500 group-hover:scale-105"
            />
            <div
                aria-hidden="true"
                className="absolute inset-0 bg-linear-to-t from-forest-950/95 via-forest-950/45 to-forest-950/10"
            />

            <span
                ref={badge}
                aria-hidden="true"
                style={BADGE_REST}
                className="pointer-events-none absolute z-10 flex size-16 -translate-x-1/2 -translate-y-1/2 flex-col items-center justify-center rounded-full bg-brand-orange text-[10px] font-semibold text-white uppercase transition-[left,top,scale] duration-200 ease-out group-hover:scale-110 motion-reduce:transition-none"
            >
                <ArrowUpRight className="size-5" />
                {t('events.details')}
            </span>

            <div className="absolute inset-x-0 bottom-0 p-5 pr-40 text-cream sm:pr-48">
                <h3 className="font-serif text-xl leading-snug font-semibold text-white uppercase">
                    {event.title}
                </h3>
                {event.summary && (
                    <p className="mt-2 line-clamp-2 text-sm text-cream/80">
                        {event.summary}
                    </p>
                )}
                <p className="mt-3 flex flex-wrap items-center gap-x-4 gap-y-1 text-xs text-cream/80">
                    {event.location_name && (
                        <span className="flex items-center gap-1.5">
                            <MapPin
                                className="size-3.5 shrink-0"
                                aria-hidden="true"
                            />
                            {event.location_name}
                        </span>
                    )}
                    <span className="font-semibold text-brand-orange">
                        {event.fee > 0
                            ? formatRupiah(event.fee)
                            : t('events.free')}
                    </span>
                </p>
            </div>

            <div
                aria-hidden="true"
                className="absolute -right-12 -bottom-12 size-52 rounded-full bg-brand-orange"
            />
            <div className="absolute right-5 bottom-5 text-right text-white">
                <p className="text-xs">
                    {part({ day: 'numeric', month: 'short', year: 'numeric' })}
                </p>
                <p className="font-serif text-2xl leading-tight font-bold uppercase">
                    {part({ weekday: 'long' })}
                </p>
                <p className="text-xs font-semibold">
                    {formatTime(event.starts_at, locale)} WIB
                </p>
            </div>
        </Link>
    );
}

export default function EventsIndex({
    calendar,
    events,
    event_venues,
}: {
    calendar: EventCalendarData;
    events: EventSummary[];
    event_venues: EventVenue[];
}) {
    const { t } = useTranslation();
    const featured = events.find((event) => event.image) ?? events[0];

    return (
        <>
            <Head title={t('nav.events')}>
                <meta
                    name="description"
                    content={t('events.pageDescription')}
                />
            </Head>

            <PageTitle
                eyebrow={t('events.eyebrow')}
                title={t('nav.events')}
                description={t('events.pageDescription')}
            />

            <EventCalendar calendar={calendar} />

            <section
                aria-labelledby="events-upcoming"
                className="mt-14 grid gap-8 lg:grid-cols-[minmax(0,5fr)_minmax(0,7fr)] lg:items-start"
            >
                <div className="flex flex-col lg:sticky lg:top-28">
                    <h2
                        id="events-upcoming"
                        className="font-serif text-3xl leading-tight font-semibold text-forest-900 uppercase sm:text-4xl"
                    >
                        {t('events.upcoming')}
                    </h2>

                    {featured && (
                        <>
                            {featured.image && (
                                <div className="mt-6 aspect-[4/3] overflow-hidden rounded-lg border border-forest-100 bg-forest-50">
                                    <Media
                                        src={featured.image}
                                        alt={featured.title}
                                        width={800}
                                        height={600}
                                        className="object-contain"
                                    />
                                </div>
                            )}
                            <Link
                                href={show(featured.slug)}
                                className="mt-3 flex items-center justify-between gap-3 rounded-md bg-brand-orange px-5 py-4 text-sm font-semibold tracking-wide text-white uppercase transition hover:bg-brand-orange/90 focus-visible:ring-2 focus-visible:ring-forest-600 focus-visible:outline-none"
                            >
                                {t('events.nextCta')}
                                <ArrowRight
                                    className="size-5"
                                    aria-hidden="true"
                                />
                            </Link>
                        </>
                    )}
                </div>

                {events.length === 0 ? (
                    <p className="rounded-2xl border bg-white p-8 text-center text-muted-foreground">
                        {t('events.none')}
                    </p>
                ) : (
                    <ul className="grid gap-4">
                        {events.map((event) => (
                            <li key={event.slug}>
                                <EventCard event={event} />
                            </li>
                        ))}
                    </ul>
                )}
            </section>

            <HostEvent venues={event_venues} className="mt-14 rounded-2xl" />
        </>
    );
}
