import { Link, usePage } from '@inertiajs/react';
import { useTranslation, type MessageKey } from '@/lib/i18n';
import { home } from '@/routes';
import destinations from '@/routes/destinations';
import events from '@/routes/events';
import facilities from '@/routes/facilities';

// Mirrors the header; "Sewa Fasilitas" and "Kunjungan" live in the Services column.
const exploreLinks: { label: MessageKey; href: string }[] = [
    { label: 'nav.home', href: home().url },
    { label: 'nav.profile', href: '/profil-desa' },
    { label: 'nav.explore.destinations', href: destinations.index().url },
    { label: 'nav.gallery', href: '/galeri' },
];

export default function SiteFooter() {
    const { site } = usePage().props;
    const { t } = useTranslation();
    const contact = site.contact;
    const socials = [
        { label: 'Instagram', href: contact.instagram },
        { label: 'Facebook', href: contact.facebook },
        { label: 'YouTube', href: contact.youtube },
        { label: 'TikTok', href: contact.tiktok },
    ].filter((item) => item.href);

    const phoneHref = contact.phone
        ? `tel:${contact.phone.replace(/[^\d+]/g, '')}`
        : undefined;

    return (
        <footer className="bg-forest-950 text-forest-100">
            <div className="mx-auto grid max-w-6xl gap-10 px-4 py-14 sm:px-6 md:grid-cols-2 lg:grid-cols-4">
                <div className="space-y-4">
                    <Link
                        href={home()}
                        aria-label="SIWAPAS Pasirnanjung Geulis"
                        className="inline-block"
                    >
                        <img
                            src="/images/brand/logo.png"
                            alt=""
                            width={1200}
                            height={405}
                            loading="lazy"
                            className="h-16 w-auto"
                        />
                    </Link>
                    <p className="text-sm leading-relaxed text-forest-200">
                        {t('footer.about')}
                    </p>
                </div>

                <div>
                    <h3 className="mb-4 text-sm font-semibold tracking-wider text-cream uppercase">
                        {t('footer.explore')}
                    </h3>
                    <ul className="space-y-2 text-sm text-forest-200">
                        {exploreLinks.map((link) => (
                            <li key={link.label}>
                                <a
                                    href={link.href}
                                    className="transition hover:text-cream"
                                >
                                    {t(link.label)}
                                </a>
                            </li>
                        ))}
                    </ul>
                </div>

                <div>
                    <h3 className="mb-4 text-sm font-semibold tracking-wider text-cream uppercase">
                        {t('footer.services')}
                    </h3>
                    <ul className="space-y-2 text-sm text-forest-200">
                        <li>
                            <Link
                                href={facilities.index()}
                                className="transition hover:text-cream"
                            >
                                {t('nav.facilities')}
                            </Link>
                        </li>
                        <li>
                            <Link
                                href={events.index()}
                                className="transition hover:text-cream"
                            >
                                {t('nav.events')}
                            </Link>
                        </li>
                        <li>
                            <Link
                                href="/kunjungan"
                                className="transition hover:text-cream"
                            >
                                {t('nav.visit')}
                            </Link>
                        </li>
                        <li>
                            <Link
                                href="/kontak"
                                className="transition hover:text-cream"
                            >
                                {t('nav.contact')}
                            </Link>
                        </li>
                    </ul>
                </div>

                <div id="kontak" className="space-y-3 text-sm text-forest-200">
                    <h3 className="mb-4 text-sm font-semibold tracking-wider text-cream uppercase">
                        {t('footer.contact')}
                    </h3>
                    {contact.address &&
                        (contact.maps_url ? (
                            <p>
                                <a
                                    href={contact.maps_url}
                                    target="_blank"
                                    rel="noopener noreferrer"
                                    className="transition hover:text-cream"
                                >
                                    {contact.address}
                                </a>
                            </p>
                        ) : (
                            <p>{contact.address}</p>
                        ))}
                    {contact.hours && <p>{contact.hours}</p>}
                    {contact.phone && (
                        <p>
                            {t('footer.phone')}:{' '}
                            <a
                                href={phoneHref}
                                className="underline hover:text-cream"
                            >
                                {contact.phone}
                            </a>
                        </p>
                    )}
                    {contact.whatsapp_url && (
                        <p>
                            <a
                                href={contact.whatsapp_url}
                                target="_blank"
                                rel="noopener noreferrer"
                                className="underline hover:text-cream"
                            >
                                WhatsApp {contact.whatsapp}
                            </a>
                        </p>
                    )}
                    {contact.email && (
                        <p>
                            <a
                                href={`mailto:${contact.email}`}
                                className="underline hover:text-cream"
                            >
                                {contact.email}
                            </a>
                        </p>
                    )}
                    {socials.length > 0 && (
                        <p className="flex flex-wrap gap-x-4 gap-y-1 pt-1">
                            {socials.map((item) => (
                                <a
                                    key={item.label}
                                    href={item.href}
                                    target="_blank"
                                    rel="noopener noreferrer"
                                    className="underline hover:text-cream"
                                >
                                    {item.label}
                                </a>
                            ))}
                        </p>
                    )}
                    {Object.keys(contact).length === 0 && (
                        <p>{t('footer.noContact')}</p>
                    )}
                </div>
            </div>

            <div className="border-t border-forest-800">
                <div className="mx-auto flex max-w-6xl flex-col gap-2 px-4 py-5 text-xs text-forest-200 sm:px-6 md:flex-row md:items-center md:justify-between">
                    <p>
                        © {new Date().getFullYear()} Desa Wisata Pasirnanjung
                        Geulis. {t('footer.rights')}
                    </p>
                    <p className="md:max-w-md md:text-right">
                        {t('footer.credit')}
                    </p>
                </div>
            </div>
        </footer>
    );
}
