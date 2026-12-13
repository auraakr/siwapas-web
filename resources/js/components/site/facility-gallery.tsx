import { useState } from 'react';
import Media from '@/components/landing/media';
import { useTranslation } from '@/lib/i18n';
import { cn } from '@/lib/utils';

/**
 * The main photo of a facility, with clickable thumbnails when it has more than one. Without any
 * photo a green placeholder keeps the page balanced.
 */
export default function FacilityGallery({
    images,
    name,
}: {
    images: string[];
    name: string;
}) {
    const { t } = useTranslation();
    const [current, setCurrent] = useState(0);
    const selected = images[Math.min(current, images.length - 1)] ?? null;

    return (
        <div className="space-y-3">
            <div className="aspect-[4/3] overflow-hidden rounded-2xl border border-forest-100 bg-forest-50 shadow-sm">
                <Media
                    key={selected ?? 'placeholder'}
                    src={selected}
                    alt={name}
                    width={1200}
                    height={900}
                    eager
                />
            </div>
            {images.length > 1 && (
                <ul className="grid grid-cols-4 gap-2 sm:grid-cols-5">
                    {images.map((image, index) => (
                        <li key={image}>
                            <button
                                type="button"
                                onClick={() => setCurrent(index)}
                                aria-label={t('facilities.photoOf', {
                                    number: index + 1,
                                    total: images.length,
                                })}
                                aria-pressed={index === current}
                                className={cn(
                                    'block aspect-[4/3] min-h-11 w-full cursor-pointer overflow-hidden rounded-lg border-2 transition focus-visible:ring-2 focus-visible:ring-forest-600 focus-visible:outline-none',
                                    index === current
                                        ? 'border-clay-dark'
                                        : 'border-transparent opacity-80 hover:opacity-100',
                                )}
                            >
                                <Media
                                    src={image}
                                    alt={`${name} ${index + 1}`}
                                    width={240}
                                    height={180}
                                />
                            </button>
                        </li>
                    ))}
                </ul>
            )}
        </div>
    );
}
