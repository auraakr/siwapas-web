import {
    ChevronLeft,
    ChevronRight,
    Minus,
    Plus,
    RotateCcw,
    X,
} from 'lucide-react';
import {
    useCallback,
    useEffect,
    useRef,
    useState,
    type RefObject,
    type PointerEvent,
} from 'react';
import { createPortal } from 'react-dom';
import { useTranslation } from '@/lib/i18n';

const MIN_SCALE = 1;
const MAX_SCALE = 5;
const BUTTON_STEP = 1.5;
const SWIPE_DISTANCE = 60;

type View = { scale: number; x: number; y: number };

const initialView: View = { scale: 1, x: 0, y: 0 };

const buttonClass =
    'flex size-11 items-center justify-center rounded-full bg-white/10 text-white transition hover:bg-white/25 focus-visible:ring-2 focus-visible:ring-white focus-visible:outline-none aria-disabled:opacity-40';

/**
 * A full-screen photo viewer: zoom with the buttons, the mouse wheel, a double click or a pinch;
 * drag to pan while zoomed; arrows, keys and swipes change the photo; Esc, the close button or a click
 * outside the photo close it. Mount it only while it should be open. Written with CSS transforms and
 * pointer events, so it needs no library.
 */
export default function PhotoLightbox({
    images,
    index,
    name,
    onIndexChange,
    onClose,
    returnFocus,
}: {
    images: string[];
    index: number;
    name: string;
    onIndexChange: (index: number) => void;
    onClose: () => void;
    /** The control to focus again on close (some browsers do not focus a button on click). */
    returnFocus?: RefObject<HTMLElement | null>;
}) {
    const { t } = useTranslation();
    const [view, setView] = useState<View>(initialView);
    const dialogRef = useRef<HTMLDivElement>(null);
    const imageRef = useRef<HTMLImageElement>(null);
    const closeRef = useRef<HTMLButtonElement>(null);
    const pointers = useRef(new Map<number, { x: number; y: number }>());
    const gesture = useRef({
        moved: false,
        startX: 0,
        startY: 0,
        pinchDistance: 0,
    });
    const viewRef = useRef(view);
    viewRef.current = view;

    const count = images.length;
    const src = images[index] ?? null;

    const fit = useCallback((next: View): View => {
        if (next.scale <= MIN_SCALE) {
            return initialView;
        }

        const image = imageRef.current;
        const maxX = image
            ? Math.max(
                  0,
                  (image.offsetWidth * next.scale - window.innerWidth) / 2,
              )
            : 0;
        const maxY = image
            ? Math.max(
                  0,
                  (image.offsetHeight * next.scale - window.innerHeight) / 2,
              )
            : 0;

        return {
            scale: next.scale,
            x: Math.min(maxX, Math.max(-maxX, next.x)),
            y: Math.min(maxY, Math.max(-maxY, next.y)),
        };
    }, []);

    /** Zoom by a factor around a point given relative to the centre of the screen. */
    const zoomBy = useCallback(
        (factor: number, cx = 0, cy = 0) => {
            setView((current) => {
                const scale = Math.min(
                    MAX_SCALE,
                    Math.max(MIN_SCALE, current.scale * factor),
                );
                const ratio = scale / current.scale;

                return fit({
                    scale,
                    x: cx - (cx - current.x) * ratio,
                    y: cy - (cy - current.y) * ratio,
                });
            });
        },
        [fit],
    );

    const go = useCallback(
        (step: number) => {
            if (count > 1) {
                onIndexChange((index + step + count) % count);
            }
        },
        [count, index, onIndexChange],
    );

    // A new photo starts unzoomed.
    useEffect(() => {
        setView(initialView);
    }, [index]);

    // Focus moves into the dialog, the page behind cannot scroll, and focus returns when it closes.
    useEffect(() => {
        const previous = document.activeElement as HTMLElement | null;
        const overflow = document.body.style.overflow;

        document.body.style.overflow = 'hidden';
        closeRef.current?.focus({ preventScroll: true });

        return () => {
            document.body.style.overflow = overflow;
            (returnFocus?.current ?? previous)?.focus({ preventScroll: true });
        };
    }, [returnFocus]);

    // The wheel listener must be non-passive to stop the page from scrolling.
    useEffect(() => {
        const dialog = dialogRef.current;

        if (!dialog) {
            return;
        }

        const onWheel = (event: WheelEvent) => {
            event.preventDefault();
            zoomBy(
                Math.exp(-event.deltaY * 0.002),
                event.clientX - window.innerWidth / 2,
                event.clientY - window.innerHeight / 2,
            );
        };

        dialog.addEventListener('wheel', onWheel, { passive: false });

        return () => dialog.removeEventListener('wheel', onWheel);
    }, [zoomBy]);

    const onKeyDown = (event: globalThis.KeyboardEvent) => {
        switch (event.key) {
            case 'Escape':
                event.stopPropagation();
                onClose();
                break;
            case 'ArrowLeft':
                go(-1);
                break;
            case 'ArrowRight':
                go(1);
                break;
            case '+':
            case '=':
                zoomBy(BUTTON_STEP);
                break;
            case '-':
                zoomBy(1 / BUTTON_STEP);
                break;
            case '0':
                setView(initialView);
                break;
            case 'Tab': {
                const focusable = Array.from(
                    dialogRef.current?.querySelectorAll<HTMLElement>(
                        'button:not(:disabled)',
                    ) ?? [],
                );
                const first = focusable[0];
                const last = focusable[focusable.length - 1];
                const inside = dialogRef.current?.contains(
                    document.activeElement,
                );

                if (!inside) {
                    event.preventDefault();
                    first?.focus();
                } else if (event.shiftKey && document.activeElement === first) {
                    event.preventDefault();
                    last?.focus();
                } else if (!event.shiftKey && document.activeElement === last) {
                    event.preventDefault();
                    first?.focus();
                }

                break;
            }
        }
    };

    // Keys work wherever focus is, so a button losing focus never breaks them.
    const keyHandler = useRef(onKeyDown);
    keyHandler.current = onKeyDown;

    useEffect(() => {
        const listener = (event: globalThis.KeyboardEvent) =>
            keyHandler.current(event);

        document.addEventListener('keydown', listener);

        return () => document.removeEventListener('keydown', listener);
    }, []);

    const onPointerDown = (event: PointerEvent<HTMLDivElement>) => {
        event.currentTarget.setPointerCapture(event.pointerId);
        pointers.current.set(event.pointerId, {
            x: event.clientX,
            y: event.clientY,
        });

        if (pointers.current.size === 1) {
            gesture.current = {
                moved: false,
                startX: event.clientX,
                startY: event.clientY,
                pinchDistance: 0,
            };
        } else if (pointers.current.size === 2) {
            const [a, b] = [...pointers.current.values()];
            gesture.current.pinchDistance = Math.hypot(a.x - b.x, a.y - b.y);
            gesture.current.moved = true;
        }
    };

    const onPointerMove = (event: PointerEvent<HTMLDivElement>) => {
        const previous = pointers.current.get(event.pointerId);

        if (!previous) {
            return;
        }

        const next = { x: event.clientX, y: event.clientY };
        pointers.current.set(event.pointerId, next);

        if (pointers.current.size === 2) {
            const [a, b] = [...pointers.current.values()];
            const distance = Math.hypot(a.x - b.x, a.y - b.y);

            if (gesture.current.pinchDistance > 0) {
                zoomBy(
                    distance / gesture.current.pinchDistance,
                    (a.x + b.x) / 2 - window.innerWidth / 2,
                    (a.y + b.y) / 2 - window.innerHeight / 2,
                );
            }

            gesture.current.pinchDistance = distance;

            return;
        }

        if (
            Math.hypot(
                next.x - gesture.current.startX,
                next.y - gesture.current.startY,
            ) > 4
        ) {
            gesture.current.moved = true;
        }

        if (viewRef.current.scale > MIN_SCALE) {
            const dx = next.x - previous.x;
            const dy = next.y - previous.y;

            setView((current) =>
                fit({ ...current, x: current.x + dx, y: current.y + dy }),
            );
        }
    };

    const onPointerUp = (event: PointerEvent<HTMLDivElement>) => {
        const wasSingle = pointers.current.size === 1;
        pointers.current.delete(event.pointerId);

        if (wasSingle && viewRef.current.scale === MIN_SCALE) {
            const distance = event.clientX - gesture.current.startX;

            if (Math.abs(distance) > SWIPE_DISTANCE) {
                go(distance < 0 ? 1 : -1);
            }
        }

        if (pointers.current.size === 0) {
            gesture.current.pinchDistance = 0;
        }
    };

    if (src === null) {
        return null;
    }

    const zoomed = view.scale > MIN_SCALE;

    return createPortal(
        <div
            ref={dialogRef}
            role="dialog"
            aria-modal="true"
            aria-label={t('lightbox.label', { name })}
            className="fixed inset-0 z-[100] bg-black/95"
        >
            <div
                className="absolute inset-0 flex touch-none items-center justify-center overflow-hidden"
                onPointerDown={onPointerDown}
                onPointerMove={onPointerMove}
                onPointerUp={onPointerUp}
                onPointerCancel={onPointerUp}
                onClick={(event) => {
                    // Pointer capture retargets the click, so test the position, not the target.
                    const photo = imageRef.current?.getBoundingClientRect();
                    const outside =
                        !photo ||
                        event.clientX < photo.left ||
                        event.clientX > photo.right ||
                        event.clientY < photo.top ||
                        event.clientY > photo.bottom;

                    if (outside && !gesture.current.moved) {
                        onClose();
                    }
                }}
            >
                <img
                    ref={imageRef}
                    key={src}
                    src={src}
                    alt={name}
                    draggable={false}
                    onDoubleClick={() =>
                        zoomed ? setView(initialView) : zoomBy(2.5)
                    }
                    style={{
                        transform: `translate(${view.x}px, ${view.y}px) scale(${view.scale})`,
                    }}
                    className={`max-h-[88vh] max-w-[94vw] object-contain select-none ${zoomed ? 'cursor-grab active:cursor-grabbing' : 'cursor-zoom-in'}`}
                />
            </div>

            <div className="absolute top-3 right-3 z-10 flex items-center gap-2">
                {count > 1 && (
                    <span className="mr-1 text-sm text-white/80">
                        {t('lightbox.counter', {
                            current: index + 1,
                            total: count,
                        })}
                    </span>
                )}
                <button
                    type="button"
                    className={buttonClass}
                    aria-label={t('lightbox.zoomOut')}
                    aria-disabled={!zoomed}
                    onClick={() => zoomBy(1 / BUTTON_STEP)}
                >
                    <Minus className="size-5" aria-hidden="true" />
                </button>
                <button
                    type="button"
                    className={buttonClass}
                    aria-label={t('lightbox.zoomIn')}
                    aria-disabled={view.scale >= MAX_SCALE}
                    onClick={() => zoomBy(BUTTON_STEP)}
                >
                    <Plus className="size-5" aria-hidden="true" />
                </button>
                <button
                    type="button"
                    className={buttonClass}
                    aria-label={t('lightbox.reset')}
                    aria-disabled={!zoomed}
                    onClick={() => setView(initialView)}
                >
                    <RotateCcw className="size-5" aria-hidden="true" />
                </button>
                <button
                    ref={closeRef}
                    type="button"
                    className={buttonClass}
                    aria-label={t('lightbox.close')}
                    onClick={onClose}
                >
                    <X className="size-5" aria-hidden="true" />
                </button>
            </div>

            {count > 1 && (
                <>
                    <button
                        type="button"
                        className={`${buttonClass} absolute top-1/2 left-3 z-10 -translate-y-1/2`}
                        aria-label={t('lightbox.previous')}
                        onClick={() => go(-1)}
                    >
                        <ChevronLeft className="size-6" aria-hidden="true" />
                    </button>
                    <button
                        type="button"
                        className={`${buttonClass} absolute top-1/2 right-3 z-10 -translate-y-1/2`}
                        aria-label={t('lightbox.next')}
                        onClick={() => go(1)}
                    >
                        <ChevronRight className="size-6" aria-hidden="true" />
                    </button>
                </>
            )}
        </div>,
        document.body,
    );
}
