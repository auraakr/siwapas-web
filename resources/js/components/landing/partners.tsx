import { useTranslation } from '@/lib/i18n';

/**
 * The organisation that runs the tourism area. Only the BUMDes logo is shown; the WebP is the
 * light version and the PNG a fallback for old browsers.
 */
export default function Partners() {
    const { t } = useTranslation();

    return (
        <section
            aria-label={t('partners.title')}
            className="border-y border-forest-200 bg-cream py-10"
        >
            <div data-reveal className="mx-auto max-w-6xl px-4 sm:px-6">
                <p className="mb-6 text-center text-xs font-semibold tracking-[0.2em] text-forest-700 uppercase">
                    {t('partners.title')}
                </p>
                <div className="flex justify-center">
                    <picture>
                        <source
                            srcSet="/images/brand/logo-bumdes.webp"
                            type="image/webp"
                        />
                        <img
                            src="/images/brand/logo-bumdes.png"
                            alt="BUMDes Pasirnanjung – Sawargi Mandiri"
                            width={600}
                            height={178}
                            loading="lazy"
                            className="h-auto w-64 max-w-full sm:w-80"
                        />
                    </picture>
                </div>
            </div>
        </section>
    );
}
