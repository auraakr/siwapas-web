import { useRef, type KeyboardEvent } from 'react';
import { useTranslation, type MessageKey } from '@/lib/i18n';
import { cn } from '@/lib/utils';
import type { LucideIcon } from 'lucide-react';

export type PageTab<T extends string> = {
    id: T;
    label: MessageKey;
    icon: LucideIcon;
    /** A small badge after the label, shown when above zero. */
    count?: number;
};

/**
 * Side-by-side tabs for pages that hold two lists (Destinasi | UMKM, Fasilitas | Unit Usaha). The
 * page keeps the active tab in the URL; the panel it controls must have id "panel-{tab}". Arrow keys
 * move between the tabs.
 */
export default function PageTabs<T extends string>({
    tabs,
    active,
    label,
    onSelect,
}: {
    tabs: PageTab<T>[];
    active: T;
    label: string;
    onSelect: (tab: T) => void;
}) {
    const { t } = useTranslation();
    const refs = useRef<Record<string, HTMLButtonElement | null>>({});

    const onKeyDown = (event: KeyboardEvent<HTMLButtonElement>) => {
        if (event.key !== 'ArrowLeft' && event.key !== 'ArrowRight') {
            return;
        }

        event.preventDefault();
        const index = tabs.findIndex((tab) => tab.id === active);
        const step = event.key === 'ArrowRight' ? 1 : -1;
        const next = tabs[(index + step + tabs.length) % tabs.length];

        onSelect(next.id);
        refs.current[next.id]?.focus();
    };

    return (
        <div role="tablist" aria-label={label} className="flex gap-1">
            {tabs.map(({ id, label: tabLabel, icon: Icon, count }) => {
                const isActive = active === id;

                return (
                    <button
                        key={id}
                        ref={(element) => {
                            refs.current[id] = element;
                        }}
                        type="button"
                        role="tab"
                        id={`tab-${id}`}
                        aria-selected={isActive}
                        aria-controls={`panel-${id}`}
                        tabIndex={isActive ? 0 : -1}
                        onClick={() => onSelect(id)}
                        onKeyDown={onKeyDown}
                        className={cn(
                            '-mb-px flex flex-1 items-center justify-center gap-2 border-b-2 px-2 py-4 text-sm font-semibold whitespace-nowrap transition sm:flex-none sm:px-6',
                            isActive
                                ? 'border-clay text-forest-900'
                                : 'border-transparent text-forest-700/80 hover:text-forest-900',
                        )}
                    >
                        <Icon className="size-4" aria-hidden="true" />
                        {t(tabLabel)}
                        {count !== undefined && count > 0 && (
                            <span
                                className={cn(
                                    'rounded-full px-2 py-0.5 text-[11px]',
                                    isActive
                                        ? 'bg-clay text-cream'
                                        : 'bg-forest-100 text-forest-800',
                                )}
                            >
                                {count}
                            </span>
                        )}
                    </button>
                );
            })}
        </div>
    );
}
