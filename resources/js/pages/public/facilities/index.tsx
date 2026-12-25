import { Head, router } from '@inertiajs/react';
import { Home, Store } from 'lucide-react';
import BusinessUnitCard, {
    type BusinessUnitData,
} from '@/components/site/business-unit-card';
import FacilityCard, {
    type FacilityCardData,
} from '@/components/site/facility-card';
import PageTabs, { type PageTab } from '@/components/site/page-tabs';
import PageTitle from '@/components/site/page-title';
import { useTranslation } from '@/lib/i18n';
import { index } from '@/routes/facilities';

type Tab = 'fasilitas' | 'unit-usaha';

const urlFor = (tab: Tab): string =>
    index(tab === 'unit-usaha' ? { query: { tab: 'unit-usaha' } } : undefined)
        .url;

export default function FacilitiesIndex({
    tab,
    facilities,
    business_units,
}: {
    tab: Tab;
    facilities: FacilityCardData[];
    business_units: BusinessUnitData[];
}) {
    const { t } = useTranslation();
    const isUnits = tab === 'unit-usaha';
    const tabs: PageTab<Tab>[] = [
        { id: 'fasilitas', label: 'units.tabFacilities', icon: Home },
        {
            id: 'unit-usaha',
            label: 'units.tabUnits',
            icon: Store,
            count: business_units.length,
        },
    ];

    // Only the URL (?tab=unit-usaha) changes, so a tab can be shared without a reload.
    const selectTab = (next: Tab) => {
        if (next === tab) {
            return;
        }

        router.replace({
            url: urlFor(next),
            props: (props) => ({ ...props, tab: next }),
            preserveScroll: true,
            preserveState: true,
        });
    };

    const title = isUnits ? t('units.title') : t('nav.facilities');
    const description = isUnits
        ? t('units.description')
        : t('facilities.description');

    return (
        <>
            <Head title={isUnits ? t('units.tabUnits') : t('nav.facilities')}>
                <meta name="description" content={description} />
            </Head>

            <PageTitle
                eyebrow={isUnits ? t('units.eyebrow') : t('facilities.eyebrow')}
                title={title}
                description={description}
            />

            <div className="mb-8 border-b border-forest-100">
                <PageTabs
                    tabs={tabs}
                    active={tab}
                    label={title}
                    onSelect={selectTab}
                />
            </div>

            <div
                role="tabpanel"
                id={`panel-${tab}`}
                aria-labelledby={`tab-${tab}`}
            >
                {isUnits ? (
                    business_units.length > 0 ? (
                        <ul className="grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
                            {business_units.map((unit) => (
                                <BusinessUnitCard key={unit.id} unit={unit} />
                            ))}
                        </ul>
                    ) : (
                        <div className="rounded-2xl border border-dashed border-forest-200 bg-white/60 px-6 py-14 text-center">
                            <span className="mx-auto flex size-14 items-center justify-center rounded-full bg-forest-100 text-forest-700">
                                <Store className="size-6" aria-hidden="true" />
                            </span>
                            <h3 className="mt-4 font-serif text-xl font-semibold text-forest-900">
                                {t('units.emptyTitle')}
                            </h3>
                            <p className="mx-auto mt-2 max-w-md text-sm text-forest-800/80">
                                {t('units.emptyText')}
                            </p>
                        </div>
                    )
                ) : facilities.length === 0 ? (
                    <p className="rounded-2xl border bg-white p-8 text-center text-muted-foreground">
                        {t('facilities.none')}
                    </p>
                ) : (
                    <ul className="grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
                        {facilities.map((facility) => (
                            <FacilityCard
                                key={facility.slug}
                                facility={facility}
                            />
                        ))}
                    </ul>
                )}
            </div>
        </>
    );
}
