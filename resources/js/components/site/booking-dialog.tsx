import { Check, X } from 'lucide-react';
import { useEffect, type ReactNode, type RefObject } from 'react';
import { useTranslation } from '@/lib/i18n';
import { cn } from '@/lib/utils';

/**
 * Opens the booking dialog and keeps the page behind it from scrolling. The native <dialog> element
 * keeps its form fields while it is closed, so a renter who closes it by accident loses nothing.
 */
export function openBookingDialog(dialog: RefObject<HTMLDialogElement | null>) {
    document.body.style.overflow = 'hidden';
    dialog.current?.showModal();
}

export default function BookingDialog({
    dialogRef,
    title,
    subtitle,
    steps,
    step,
    onStepClick,
    children,
}: {
    dialogRef: RefObject<HTMLDialogElement | null>;
    title: string;
    subtitle: string;
    steps: string[];
    step: number;
    /** Only earlier steps can be revisited; the next one has to pass its own validation first. */
    onStepClick: (index: number) => void;
    children: ReactNode;
}) {
    const { t } = useTranslation();

    useEffect(() => {
        const dialog = dialogRef.current;
        const unlock = () => {
            document.body.style.overflow = '';
        };

        dialog?.addEventListener('close', unlock);

        return () => {
            dialog?.removeEventListener('close', unlock);
            unlock();
        };
    }, [dialogRef]);

    return (
        <dialog
            ref={dialogRef}
            aria-labelledby="booking-dialog-title"
            onClick={(event) => {
                if (event.target === event.currentTarget) {
                    event.currentTarget.close();
                }
            }}
            className="m-auto hidden h-dvh max-h-dvh w-full max-w-none flex-col overflow-hidden bg-white p-0 text-foreground backdrop:bg-forest-950/60 backdrop:backdrop-blur-sm open:flex sm:h-auto sm:max-h-[90dvh] sm:max-w-xl sm:rounded-2xl sm:shadow-2xl"
        >
            <header className="shrink-0 border-b px-5 pt-5 pb-4 sm:px-6">
                <div className="flex items-start justify-between gap-4">
                    <div className="min-w-0">
                        <h2
                            id="booking-dialog-title"
                            className="font-serif text-xl font-semibold text-forest-900"
                        >
                            {title}
                        </h2>
                        <p className="mt-0.5 truncate text-sm text-muted-foreground">
                            {subtitle}
                        </p>
                    </div>
                    <button
                        type="button"
                        onClick={() => dialogRef.current?.close()}
                        aria-label={t('booking.close')}
                        className="-mt-1 -mr-2 inline-flex size-10 shrink-0 items-center justify-center rounded-full text-forest-800 transition hover:bg-forest-50 focus-visible:ring-2 focus-visible:ring-forest-600 focus-visible:outline-none"
                    >
                        <X className="size-5" aria-hidden="true" />
                    </button>
                </div>

                <ol
                    className="mt-4 grid gap-2"
                    style={{
                        gridTemplateColumns: `repeat(${steps.length}, minmax(0, 1fr))`,
                    }}
                    aria-label={t('booking.stepOf', {
                        step: step + 1,
                        total: steps.length,
                    })}
                >
                    {steps.map((label, index) => {
                        const done = index < step;
                        const current = index === step;

                        return (
                            <li key={label}>
                                <button
                                    type="button"
                                    disabled={index > step}
                                    onClick={() => onStepClick(index)}
                                    aria-current={current ? 'step' : undefined}
                                    className="group grid w-full gap-1.5 text-left disabled:cursor-default"
                                >
                                    <span
                                        className={cn(
                                            'h-1.5 rounded-full transition-colors',
                                            done || current
                                                ? 'bg-forest-700'
                                                : 'bg-forest-100',
                                        )}
                                    />
                                    <span
                                        className={cn(
                                            'flex items-center gap-1.5 text-xs font-medium',
                                            current
                                                ? 'text-forest-900'
                                                : 'text-muted-foreground',
                                        )}
                                    >
                                        <span
                                            className={cn(
                                                'inline-flex size-5 shrink-0 items-center justify-center rounded-full text-[11px]',
                                                done
                                                    ? 'bg-forest-700 text-white'
                                                    : current
                                                      ? 'bg-forest-100 text-forest-900'
                                                      : 'bg-muted text-muted-foreground',
                                            )}
                                        >
                                            {done ? (
                                                <Check
                                                    className="size-3"
                                                    aria-hidden="true"
                                                />
                                            ) : (
                                                index + 1
                                            )}
                                        </span>
                                        <span className="truncate">
                                            {label}
                                        </span>
                                    </span>
                                </button>
                            </li>
                        );
                    })}
                </ol>
            </header>
            {children}
        </dialog>
    );
}
