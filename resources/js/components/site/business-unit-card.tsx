import { Store } from 'lucide-react';
import { useRef, useState } from 'react';
import Media from '@/components/landing/media';
import PhotoLightbox from '@/components/site/photo-lightbox';
import { useTranslation } from '@/lib/i18n';

export type BusinessUnitData = {
    id: number;
    name: string;
    description: string | null;
    images: string[];
};

/**
 * One supporting facility (playground, prayer room, toilets...): its main photo, which opens a
 * zoomable viewer with the other photos, and its description.
 */
export default function BusinessUnitCard({ unit }: { unit: BusinessUnitData }) {
    const { t } = useTranslation();
    const [open, setOpen] = useState(false);
    const [current, setCurrent] = useState(0);
    const photoButton = useRef<HTMLButtonElement>(null);
    const cover = unit.images[0] ?? null;

    return (
        <li className="flex flex-col overflow-hidden rounded-2xl border border-forest-100 bg-white shadow-sm">
            <div className="relative aspect-[4/3] overflow-hidden bg-forest-50">
                {cover ? (
                    <button
                        ref={photoButton}
                        type="button"
                        aria-haspopup="dialog"
                        aria-label={t('lightbox.open')}
                        onClick={() => setOpen(true)}
                        className="block size-full cursor-zoom-in focus-visible:ring-2 focus-visible:ring-forest-600 focus-visible:outline-none focus-visible:ring-inset"
                    >
                        <Media
                            src={cover}
                            alt={unit.name}
                            width={800}
                            height={600}
                        />
                    </button>
                ) : (
                    <Media
                        src={null}
                        alt={unit.name}
                        icon={Store}
                        width={800}
                        height={600}
                    />
                )}
                {unit.images.length > 1 && (
                    <span className="pointer-events-none absolute right-3 bottom-3 rounded-full bg-forest-950/70 px-2.5 py-1 text-xs font-semibold text-white">
                        {t('units.photos', { count: unit.images.length })}
                    </span>
                )}
            </div>
            <div className="p-5">
                <h3 className="font-serif text-lg font-semibold text-forest-900">
                    {unit.name}
                </h3>
                {unit.description && (
                    <p className="mt-2 text-sm leading-relaxed whitespace-pre-line text-forest-800/80">
                        {unit.description}
                    </p>
                )}
            </div>
            {open && (
                <PhotoLightbox
                    images={unit.images}
                    index={Math.min(current, unit.images.length - 1)}
                    name={unit.name}
                    onIndexChange={setCurrent}
                    onClose={() => setOpen(false)}
                    returnFocus={photoButton}
                />
            )}
        </li>
    );
}
