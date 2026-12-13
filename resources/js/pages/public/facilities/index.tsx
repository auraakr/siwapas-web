import { Head } from '@inertiajs/react';
import FacilityCard, {
    type FacilityCardData,
} from '@/components/site/facility-card';
import PageTitle from '@/components/site/page-title';
import { useTranslation } from '@/lib/i18n';

export default function FacilitiesIndex({
    facilities,
}: {
    facilities: FacilityCardData[];
}) {
    const { t } = useTranslation();

    return (
        <>
            <Head title={t('nav.facilities')}>
                <meta
                    name="description"
                    content={t('facilities.description')}
                />
            </Head>

            <PageTitle
                eyebrow={t('facilities.eyebrow')}
                title={t('nav.facilities')}
                description={t('facilities.description')}
            />

            {facilities.length === 0 ? (
                <p className="rounded-2xl border bg-white p-8 text-center text-muted-foreground">
                    {t('facilities.none')}
                </p>
            ) : (
                <ul className="grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
                    {facilities.map((facility) => (
                        <FacilityCard key={facility.slug} facility={facility} />
                    ))}
                </ul>
            )}
        </>
    );
}
