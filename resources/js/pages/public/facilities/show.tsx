import { Form, Head, Link, router, usePage } from '@inertiajs/react';
import {
    ArrowLeft,
    CalendarX2,
    Check,
    Info,
    ListChecks,
    Package,
    Ruler,
    Users,
    type LucideIcon,
} from 'lucide-react';
import { useEffect, useRef, useState, type FormEvent } from 'react';
import { store } from '@/actions/App/Http/Controllers/Public/ReservationController';
import FacilityGallery from '@/components/site/facility-gallery';
import BookingDialog, {
    openBookingDialog,
} from '@/components/site/booking-dialog';
import {
    AddressField,
    GroupField,
    PaymentAndTerms,
    ScheduleExtras,
    type BookingFormSettings,
} from '@/components/site/booking-form-extras';
import FormField from '@/components/site/form-field';
import PageTitle from '@/components/site/page-title';
import ReservationTerms from '@/components/site/reservation-terms';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Spinner } from '@/components/ui/spinner';
import { facilityPrice, priceNoteKey } from '@/lib/facility-price';
import { formatDate, formatRupiah } from '@/lib/format';
import { useTranslation, type MessageKey } from '@/lib/i18n';
import { validationMessage } from '@/lib/booking-validation';
import { cn } from '@/lib/utils';
import { bookingMessage, withWhatsappText } from '@/lib/whatsapp';
import facilityRoutes from '@/routes/facilities';

type Props = {
    facility: {
        slug: string;
        name: string;
        description: string | null;
        capacity: number | null;
        base_price: number;
        price_label: string | null;
        booking_mode: string;
        details: { type: string; value: string }[];
        images: string[];
        unit: string;
        booking_unit: string;
        block_hours: number;
        checks_availability: boolean;
        requires_activity: boolean;
        rules: string[] | null;
    };
    block: BlockSettings | null;
    window: { open_hour: number; close_hour: number } | null;
    unavailable: { from: string; to: string }[];
    unavailable_slots: { from: string; to: string }[];
    dp_percentage: number;
    booking_form: BookingFormSettings;
    quote?: Quote | null;
};

type BlockSettings = {
    hours: number;
    max_blocks: number;
    open_hour: number;
    close_hour: number;
    step_minutes: number;
};

type Slot = { from: string; to: string };

type Quote = {
    nights: number;
    hours: number | null;
    total: number;
    dp_percentage: number;
    dp_amount: number;
    remaining_amount: number;
    available: boolean;
    too_soon: boolean;
};

const detailIcons: Record<string, LucideIcon> = {
    capacity: Users,
    size: Ruler,
    facilities: ListChecks,
    includes: Package,
};

const pad = (value: number): string => String(value).padStart(2, '0');

const toTime = (minutes: number): string =>
    `${pad(Math.floor(minutes / 60))}:${pad(minutes % 60)}`;

/**
 * The start times (in steps of the configured minutes) that fit the chosen number of blocks before
 * closing, each marked taken when it would run into a booked time range of that date.
 */
function startOptions(
    block: BlockSettings,
    slots: Slot[],
    date: string,
    blocks: number,
): { time: string; minutes: number; taken: boolean }[] {
    const options = [];
    const length = blocks * block.hours * 60;
    const last = block.close_hour * 60 - length;

    for (
        let minutes = block.open_hour * 60;
        minutes <= last;
        minutes += block.step_minutes
    ) {
        const from = `${date} ${toTime(minutes)}`;
        const to = `${date} ${toTime(minutes + length)}`;

        options.push({
            time: toTime(minutes),
            minutes,
            taken:
                date !== '' &&
                slots.some((slot) => slot.from < to && slot.to > from),
        });
    }

    return options;
}

const selectClass =
    'border-input flex h-11 w-full rounded-md border bg-transparent px-3 text-base shadow-xs outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50 aria-invalid:border-destructive md:text-sm';

/**
 * Total, the down payment due now and the rest, priced by the server (weekend and season rules
 * included) as soon as both dates are picked.
 */
function PriceSummary({
    quote,
    loading,
    dpPercentage,
    facilityName,
    isBlock,
    days,
}: {
    quote: Quote | null | undefined;
    loading: boolean;
    dpPercentage: number;
    facilityName: string;
    isBlock: boolean;
    days: number | null;
}) {
    const { t } = useTranslation();
    const { site } = usePage().props;
    const whatsapp = site.contact.whatsapp_url
        ? withWhatsappText(
              site.contact.whatsapp_url,
              t('booking.askMessage', { name: facilityName }),
          )
        : null;

    if (!quote) {
        return (
            <p className="flex gap-2 rounded-lg bg-cream p-3 text-xs text-forest-800/90">
                <Info
                    className="mt-0.5 size-4 shrink-0 text-clay-dark"
                    aria-hidden="true"
                />
                {t('booking.dpIntro', { percent: dpPercentage })}
            </p>
        );
    }

    return (
        <div
            aria-live="polite"
            className={`rounded-lg border border-forest-100 bg-cream p-4 text-sm transition-opacity ${loading ? 'opacity-60' : ''}`}
        >
            <dl className="space-y-1.5">
                <div className="flex justify-between gap-4">
                    <dt className="text-forest-800/80">
                        {quote.hours
                            ? t('booking.totalForHours', { hours: quote.hours })
                            : days !== null
                              ? t('booking.totalForDays', { days })
                              : t('booking.totalFor', { nights: quote.nights })}
                    </dt>
                    <dd className="font-medium text-forest-900">
                        {formatRupiah(quote.total)}
                    </dd>
                </div>
                <div className="flex justify-between gap-4 border-t border-forest-100 pt-1.5">
                    <dt className="font-semibold text-forest-900">
                        {t('booking.dpNow', { percent: quote.dp_percentage })}
                    </dt>
                    <dd className="font-serif text-lg font-semibold text-forest-900">
                        {formatRupiah(quote.dp_amount)}
                    </dd>
                </div>
                <div className="flex justify-between gap-4">
                    <dt className="text-forest-800/80">
                        {t('booking.remainingLater')}
                    </dt>
                    <dd className="font-medium text-forest-900">
                        {formatRupiah(quote.remaining_amount)}
                    </dd>
                </div>
            </dl>
            <p className="mt-2 text-xs text-muted-foreground">
                {t('booking.uniqueCodeNote')}
            </p>

            {(!quote.available || quote.too_soon) && (
                <div className="mt-3 rounded-md bg-clay/10 p-3 text-xs text-clay-dark">
                    <p className="font-semibold">
                        {quote.available
                            ? t(
                                  isBlock
                                      ? 'booking.tooSoonBlock'
                                      : 'booking.tooSoon',
                              )
                            : t(
                                  isBlock
                                      ? 'booking.timeTaken'
                                      : 'booking.datesTaken',
                              )}
                    </p>
                    {whatsapp && (
                        <a
                            href={whatsapp}
                            target="_blank"
                            rel="noopener noreferrer"
                            className="mt-1 inline-block font-semibold underline"
                        >
                            {t('booking.askManager', {
                                phone: site.contact.whatsapp ?? '',
                            })}
                        </a>
                    )}
                </div>
            )}
        </div>
    );
}

/** The form fields (by input name) that belong to each step of the booking dialog. */
const STEP_FIELDS: string[][] = [
    ['group', 'customer_name', 'customer_phone', 'customer_email', 'address'],
    [
        'date',
        'check_in',
        'check_out',
        'days',
        'blocks',
        'start_time',
        'guests',
        'activity',
        'other_facilities',
        'arrival_time',
        'departure_time',
    ],
    ['payment_preference', 'notes', 'terms_accepted'],
];

function firstStepWithError(errors: Record<string, string>): number {
    const index = STEP_FIELDS.findIndex((fields) =>
        fields.some((field) => field in errors),
    );

    return index === -1 ? 0 : index;
}

export default function FacilityShow({
    facility,
    block,
    window,
    unavailable,
    unavailable_slots,
    dp_percentage,
    booking_form,
    quote,
}: Props) {
    const { t } = useTranslation();
    const isBlock = facility.booking_unit === 'per_block' && block !== null;
    const isWindow = facility.booking_unit === 'fixed_window';
    const hoursSource = block ?? window;
    const rentalHours = hoursSource
        ? `${pad(hoursSource.open_hour)}.00–${pad(hoursSource.close_hour)}.00 WIB`
        : undefined;
    const usesDays =
        facility.booking_unit === 'per_person' ||
        (facility.booking_unit === 'per_day' && !facility.checks_availability);
    const isTimed = isBlock || isWindow;
    const [days, setDays] = useState(1);
    const [people, setPeople] = useState(1);
    const [checkIn, setCheckIn] = useState('');
    const [checkOut, setCheckOut] = useState('');
    const [date, setDate] = useState('');
    const [startTime, setStartTime] = useState('');
    const [blocks, setBlocks] = useState(1);
    const [quoting, setQuoting] = useState(false);
    const { site } = usePage().props;
    const price = facilityPrice(facility, t);
    const [waDate, setWaDate] = useState('');
    const priceText = [price.text, price.showUnit ? price.unitLabel : '']
        .filter(Boolean)
        .join(' ');
    const whatsapp = site.contact.whatsapp_url
        ? withWhatsappText(
              site.contact.whatsapp_url,
              bookingMessage(t, {
                  name: facility.name,
                  price: priceText,
                  date: waDate ? formatDate(waDate) : undefined,
              }),
          )
        : null;

    const options =
        isBlock && block
            ? startOptions(block, unavailable_slots, date, blocks)
            : [];
    const chosen = options.find((option) => option.time === startTime);

    // A chosen start time that no longer fits (other duration or date) is cleared.
    useEffect(() => {
        if (startTime && (!chosen || chosen.taken)) {
            setStartTime('');
        }
    }, [startTime, chosen]);

    // Price the booking on the server as soon as the schedule is complete.
    useEffect(() => {
        let data: Record<string, string | number> | null = null;

        if (isBlock) {
            data =
                date && startTime
                    ? { date, start_time: startTime, blocks }
                    : null;
        } else if (isWindow) {
            data = date ? { date } : null;
        } else if (usesDays) {
            data = date ? { date, days, guests: people } : null;
        } else if (checkIn && checkOut && checkOut > checkIn) {
            data = { check_in: checkIn, check_out: checkOut };
        }

        if (!data) {
            return;
        }

        router.reload({
            only: ['quote'],
            data,
            onStart: () => setQuoting(true),
            onFinish: () => setQuoting(false),
        });
    }, [
        isBlock,
        isWindow,
        usesDays,
        date,
        startTime,
        blocks,
        days,
        people,
        checkIn,
        checkOut,
    ]);

    const hasValidDates = isBlock
        ? Boolean(date && startTime)
        : isWindow || usesDays
          ? Boolean(date)
          : Boolean(checkIn && checkOut && checkOut > checkIn);

    const dialogRef = useRef<HTMLDialogElement>(null);
    const stepRefs = useRef<(HTMLDivElement | null)[]>([]);
    const [step, setStep] = useState(0);
    const bookingSteps = [
        t('booking.step.customer'),
        t('booking.step.schedule'),
        t('booking.step.payment'),
    ];
    const lastStep = bookingSteps.length - 1;

    // A field of an earlier step that failed on submit: its message is shown once that step is visible.
    const pendingField = useRef<HTMLElement | null>(null);

    useEffect(() => {
        if (pendingField.current) {
            const field = pendingField.current as HTMLInputElement;
            pendingField.current = null;
            field.focus();
            field.reportValidity();
        }
    }, [step]);

    // Checks one step and tells which input is wrong and why; returns whether the step is valid.
    const validateStep = (index: number): boolean => {
        const fields =
            stepRefs.current[index]?.querySelectorAll<
                HTMLInputElement | HTMLSelectElement | HTMLTextAreaElement
            >('input, select, textarea') ?? [];

        for (const field of fields) {
            field.setCustomValidity('');

            if (field.disabled || field.checkValidity()) {
                continue;
            }

            field.setCustomValidity(validationMessage(field, t));

            if (index === step) {
                field.reportValidity();
            } else {
                pendingField.current = field;
                setStep(index);
            }

            return false;
        }

        return true;
    };

    const goNext = () => {
        if (validateStep(step)) {
            setStep(Math.min(step + 1, lastStep));
        }
    };

    // Browser validation is off (noValidate), so every message comes from validateStep.
    const submitGuard = (event: FormEvent<HTMLFormElement>) => {
        if (step < lastStep) {
            // Enter in an earlier step moves on instead of sending half a form.
            event.preventDefault();
            event.stopPropagation();
            goNext();

            return;
        }

        for (let index = 0; index <= lastStep; index++) {
            if (!validateStep(index)) {
                event.preventDefault();
                event.stopPropagation();

                return;
            }
        }
    };

    return (
        <>
            <Head title={facility.name}>
                <meta
                    name="description"
                    content={
                        facility.description ?? t('facilities.description')
                    }
                />
            </Head>

            <Link
                href={facilityRoutes.index()}
                className="mb-6 inline-flex w-fit items-center gap-2 text-sm font-medium text-forest-800 transition hover:text-forest-900 focus-visible:ring-2 focus-visible:ring-forest-600 focus-visible:ring-offset-2 focus-visible:outline-none"
            >
                <ArrowLeft className="size-4" aria-hidden="true" />
                {t('facilities.back')}
            </Link>

            <PageTitle
                eyebrow={t('facilities.eyebrow')}
                title={facility.name}
            />

            <div className="grid grid-cols-1 gap-8 lg:grid-cols-[1.3fr_1fr] lg:items-start">
                <div className="min-w-0 space-y-5">
                    <FacilityGallery
                        images={facility.images}
                        name={facility.name}
                    />
                    <div className="flex flex-wrap gap-3">
                        <div className="rounded-xl border bg-white px-5 py-4 shadow-sm">
                            {price.showFrom && (
                                <p className="text-xs text-muted-foreground">
                                    {t('facilities.priceFrom')}
                                </p>
                            )}
                            <p className="font-serif text-2xl font-semibold text-forest-900">
                                {price.text}
                                {price.showUnit && (
                                    <span className="ml-1 text-sm font-normal text-muted-foreground">
                                        {price.unitLabel}
                                    </span>
                                )}
                            </p>
                        </div>
                        {facility.capacity !== null && (
                            <div className="flex items-center gap-2 rounded-xl border bg-white px-5 py-4 text-sm font-medium shadow-sm">
                                <Users
                                    className="size-4 text-clay-dark"
                                    aria-hidden="true"
                                />
                                {t('facilities.capacity', {
                                    count: facility.capacity,
                                })}
                            </div>
                        )}
                    </div>
                    {facility.booking_mode === 'form' && (
                        <p className="text-xs text-muted-foreground">
                            {t(priceNoteKey(facility.booking_unit), {
                                hours: facility.block_hours,
                            })}
                        </p>
                    )}
                    {facility.description && (
                        <p className="leading-relaxed whitespace-pre-line text-forest-800/90">
                            {facility.description}
                        </p>
                    )}
                    {facility.details.length > 0 && (
                        <section aria-labelledby="facility-details">
                            <h2
                                id="facility-details"
                                className="mb-3 font-serif text-xl font-semibold text-forest-900"
                            >
                                {t('facilities.detailsTitle')}
                            </h2>
                            <ul className="divide-y divide-forest-100 rounded-2xl border bg-white shadow-sm">
                                {facility.details.map((detail, index) => {
                                    const Icon =
                                        detailIcons[detail.type] ?? Check;

                                    return (
                                        <li
                                            key={`${detail.type}-${index}`}
                                            className="flex gap-3 px-5 py-3 text-sm"
                                        >
                                            <Icon
                                                className="mt-0.5 size-4 shrink-0 text-clay-dark"
                                                aria-hidden="true"
                                            />
                                            <span className="text-forest-800/90">
                                                {detail.type !== 'note' && (
                                                    <strong className="mr-1 font-semibold text-forest-900">
                                                        {t(
                                                            `facilities.detail.${detail.type}` as MessageKey,
                                                        )}
                                                        :
                                                    </strong>
                                                )}
                                                {detail.value}
                                            </span>
                                        </li>
                                    );
                                })}
                            </ul>
                        </section>
                    )}
                </div>

                {facility.booking_mode ===
                'info_only' ? null : facility.booking_mode === 'whatsapp' ? (
                    <div
                        id="reservasi"
                        className="scroll-mt-28 rounded-2xl border bg-white p-6 shadow-sm lg:sticky lg:top-32 lg:col-start-2 lg:row-span-2 lg:row-start-1"
                    >
                        <h2 className="mb-2 font-serif text-xl font-semibold text-forest-900">
                            {t('facilities.contactTitle')}
                        </h2>
                        <p className="mb-5 text-sm leading-relaxed text-forest-800/90">
                            {t('facilities.contactText')}
                        </p>
                        <div className="mb-4">
                            <label
                                htmlFor="wa-date"
                                className="mb-1.5 block text-sm font-medium"
                            >
                                {t('booking.waDate')}
                            </label>
                            <Input
                                id="wa-date"
                                type="date"
                                value={waDate}
                                onChange={(event) =>
                                    setWaDate(event.target.value)
                                }
                                className="h-11"
                            />
                        </div>
                        {whatsapp && (
                            <Button asChild className="h-11 w-full">
                                <a
                                    href={whatsapp}
                                    target="_blank"
                                    rel="noopener noreferrer"
                                >
                                    {t('facilities.contactCta')}
                                </a>
                            </Button>
                        )}
                        <ReservationTerms
                            rentalHours={rentalHours}
                            dpPercentage={dp_percentage}
                            className="mt-5"
                        />
                    </div>
                ) : (
                    <>
                        <div
                            id="reservasi"
                            className="scroll-mt-28 rounded-2xl border bg-white p-6 shadow-sm lg:sticky lg:top-32 lg:col-start-2 lg:row-span-2 lg:row-start-1"
                        >
                            <h2 className="mb-2 font-serif text-xl font-semibold text-forest-900">
                                {t('booking.formTitle')}
                            </h2>
                            <p className="mb-5 text-sm leading-relaxed text-forest-800/90">
                                {t('booking.cardIntro')}
                            </p>
                            <Button
                                type="button"
                                className="h-12 w-full text-base"
                                onClick={() => openBookingDialog(dialogRef)}
                            >
                                {t('booking.open')}
                            </Button>
                            <ReservationTerms
                                rentalHours={rentalHours}
                                dpPercentage={dp_percentage}
                                className="mt-5"
                            />
                        </div>

                        <BookingDialog
                            dialogRef={dialogRef}
                            title={t('booking.formTitle')}
                            subtitle={facility.name}
                            steps={bookingSteps}
                            step={step}
                            onStepClick={setStep}
                        >
                            <Form
                                {...store.form(facility.slug)}
                                className="flex min-h-0 flex-1 flex-col"
                                onError={(formErrors) =>
                                    setStep(firstStepWithError(formErrors))
                                }
                                noValidate
                                onSubmitCapture={submitGuard}
                            >
                                {({ processing, errors }) => (
                                    <>
                                        <div className="min-h-0 flex-1 overflow-y-auto px-5 py-5 sm:px-6">
                                            <div
                                                ref={(element) => {
                                                    stepRefs.current[0] =
                                                        element;
                                                }}
                                                className={cn(
                                                    'grid gap-4',
                                                    step !== 0 && 'hidden',
                                                )}
                                            >
                                                <GroupField
                                                    settings={booking_form}
                                                    errors={errors}
                                                />
                                                <FormField
                                                    id="customer_name"
                                                    label={t(
                                                        'booking.responsible',
                                                    )}
                                                    error={errors.customer_name}
                                                >
                                                    <Input
                                                        id="customer_name"
                                                        name="customer_name"
                                                        autoComplete="name"
                                                        required
                                                        className="h-11"
                                                        aria-invalid={
                                                            errors.customer_name
                                                                ? true
                                                                : undefined
                                                        }
                                                    />
                                                </FormField>
                                                <FormField
                                                    id="customer_phone"
                                                    label={t('booking.phone')}
                                                    error={
                                                        errors.customer_phone
                                                    }
                                                    hint={t(
                                                        'booking.phoneHint',
                                                    )}
                                                >
                                                    <Input
                                                        id="customer_phone"
                                                        name="customer_phone"
                                                        type="tel"
                                                        inputMode="tel"
                                                        autoComplete="tel"
                                                        placeholder="08xxxxxxxxxx"
                                                        pattern="(\+62|62|0)8[0-9]{7,12}"
                                                        required
                                                        className="h-11"
                                                        aria-invalid={
                                                            errors.customer_phone
                                                                ? true
                                                                : undefined
                                                        }
                                                    />
                                                </FormField>
                                                <AddressField
                                                    settings={booking_form}
                                                    errors={errors}
                                                />
                                                <FormField
                                                    id="customer_email"
                                                    label={t('booking.email')}
                                                    error={
                                                        errors.customer_email
                                                    }
                                                >
                                                    <Input
                                                        id="customer_email"
                                                        name="customer_email"
                                                        type="email"
                                                        inputMode="email"
                                                        autoComplete="email"
                                                        className="h-11"
                                                        aria-invalid={
                                                            errors.customer_email
                                                                ? true
                                                                : undefined
                                                        }
                                                    />
                                                </FormField>
                                            </div>

                                            <div
                                                ref={(element) => {
                                                    stepRefs.current[1] =
                                                        element;
                                                }}
                                                className={cn(
                                                    'grid gap-4',
                                                    step !== 1 && 'hidden',
                                                )}
                                            >
                                                {isTimed &&
                                                    unavailable_slots.length >
                                                        0 && (
                                                        <div className="mb-5 rounded-lg bg-cream p-4 text-sm">
                                                            <h3 className="mb-2 flex items-center gap-2 font-semibold text-forest-900">
                                                                <CalendarX2
                                                                    className="size-4 text-clay-dark"
                                                                    aria-hidden="true"
                                                                />
                                                                {t(
                                                                    'booking.slotsTitle',
                                                                )}
                                                            </h3>
                                                            <ul className="max-h-32 space-y-1 overflow-y-auto text-forest-800/90">
                                                                {unavailable_slots.map(
                                                                    (slot) => (
                                                                        <li
                                                                            key={`${slot.from}-${slot.to}`}
                                                                        >
                                                                            {formatDate(
                                                                                slot.from.slice(
                                                                                    0,
                                                                                    10,
                                                                                ),
                                                                            )}{' '}
                                                                            ·{' '}
                                                                            {slot.from.slice(
                                                                                11,
                                                                            )}
                                                                            –
                                                                            {slot.to.slice(
                                                                                11,
                                                                            )}
                                                                        </li>
                                                                    ),
                                                                )}
                                                            </ul>
                                                            <p className="mt-2 text-xs text-muted-foreground">
                                                                {isBlock &&
                                                                block.max_blocks >
                                                                    1
                                                                    ? t(
                                                                          'booking.slotsNote',
                                                                          {
                                                                              hours: facility.block_hours,
                                                                          },
                                                                      )
                                                                    : t(
                                                                          'booking.slotsNoteSingle',
                                                                      )}
                                                            </p>
                                                        </div>
                                                    )}

                                                {unavailable.length > 0 && (
                                                    <div className="mb-5 rounded-lg bg-cream p-4 text-sm">
                                                        <h3 className="mb-2 flex items-center gap-2 font-semibold text-forest-900">
                                                            <CalendarX2
                                                                className="size-4 text-clay-dark"
                                                                aria-hidden="true"
                                                            />
                                                            {t(
                                                                'booking.unavailableTitle',
                                                            )}
                                                        </h3>
                                                        <ul className="max-h-32 space-y-1 overflow-y-auto text-forest-800/90">
                                                            {unavailable.map(
                                                                (range) => (
                                                                    <li
                                                                        key={`${range.from}-${range.to}`}
                                                                    >
                                                                        {formatDate(
                                                                            range.from,
                                                                        )}{' '}
                                                                        –{' '}
                                                                        {formatDate(
                                                                            range.to,
                                                                        )}
                                                                    </li>
                                                                ),
                                                            )}
                                                        </ul>
                                                        <p className="mt-2 text-xs text-muted-foreground">
                                                            {t(
                                                                'booking.unavailableNote',
                                                            )}
                                                        </p>
                                                    </div>
                                                )}

                                                {isBlock ? (
                                                    <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-1">
                                                        <FormField
                                                            id="date"
                                                            label={t(
                                                                'booking.date',
                                                            )}
                                                            error={errors.date}
                                                        >
                                                            <Input
                                                                id="date"
                                                                name="date"
                                                                type="date"
                                                                required
                                                                className="h-11"
                                                                aria-invalid={
                                                                    errors.date
                                                                        ? true
                                                                        : undefined
                                                                }
                                                                onChange={(
                                                                    event,
                                                                ) =>
                                                                    setDate(
                                                                        event
                                                                            .target
                                                                            .value,
                                                                    )
                                                                }
                                                            />
                                                        </FormField>
                                                        <FormField
                                                            id="blocks"
                                                            label={t(
                                                                'booking.duration',
                                                            )}
                                                            error={
                                                                errors.blocks
                                                            }
                                                        >
                                                            <select
                                                                id="blocks"
                                                                name="blocks"
                                                                required
                                                                className={
                                                                    selectClass
                                                                }
                                                                value={blocks}
                                                                onChange={(
                                                                    event,
                                                                ) =>
                                                                    setBlocks(
                                                                        Number(
                                                                            event
                                                                                .target
                                                                                .value,
                                                                        ),
                                                                    )
                                                                }
                                                            >
                                                                {Array.from(
                                                                    {
                                                                        length:
                                                                            block?.max_blocks ??
                                                                            1,
                                                                    },
                                                                    (
                                                                        _,
                                                                        index,
                                                                    ) =>
                                                                        index +
                                                                        1,
                                                                ).map(
                                                                    (count) => (
                                                                        <option
                                                                            key={
                                                                                count
                                                                            }
                                                                            value={
                                                                                count
                                                                            }
                                                                        >
                                                                            {t(
                                                                                'booking.hours',
                                                                                {
                                                                                    hours:
                                                                                        count *
                                                                                        facility.block_hours,
                                                                                },
                                                                            )}
                                                                        </option>
                                                                    ),
                                                                )}
                                                            </select>
                                                        </FormField>
                                                        <FormField
                                                            id="start_time"
                                                            label={t(
                                                                'booking.startTime',
                                                            )}
                                                            error={
                                                                errors.start_time
                                                            }
                                                            hint={
                                                                chosen && block
                                                                    ? t(
                                                                          'booking.endsAt',
                                                                          {
                                                                              time: toTime(
                                                                                  chosen.minutes +
                                                                                      blocks *
                                                                                          block.hours *
                                                                                          60,
                                                                              ),
                                                                          },
                                                                      )
                                                                    : block &&
                                                                        options.length >
                                                                            0
                                                                      ? t(
                                                                            'booking.startWindow',
                                                                            {
                                                                                first: options[0]
                                                                                    .time,
                                                                                last: options[
                                                                                    options.length -
                                                                                        1
                                                                                ]
                                                                                    .time,
                                                                                close: toTime(
                                                                                    block.close_hour *
                                                                                        60,
                                                                                ),
                                                                            },
                                                                        )
                                                                      : undefined
                                                            }
                                                        >
                                                            <select
                                                                id="start_time"
                                                                name="start_time"
                                                                required
                                                                className={
                                                                    selectClass
                                                                }
                                                                value={
                                                                    startTime
                                                                }
                                                                disabled={!date}
                                                                onChange={(
                                                                    event,
                                                                ) =>
                                                                    setStartTime(
                                                                        event
                                                                            .target
                                                                            .value,
                                                                    )
                                                                }
                                                            >
                                                                <option value="">
                                                                    {date
                                                                        ? t(
                                                                              'booking.pickStart',
                                                                          )
                                                                        : t(
                                                                              'booking.pickDateFirst',
                                                                          )}
                                                                </option>
                                                                {options.map(
                                                                    (
                                                                        option,
                                                                    ) => (
                                                                        <option
                                                                            key={
                                                                                option.time
                                                                            }
                                                                            value={
                                                                                option.time
                                                                            }
                                                                            disabled={
                                                                                option.taken
                                                                            }
                                                                        >
                                                                            {
                                                                                option.time
                                                                            }
                                                                            {option.taken
                                                                                ? ` (${t('booking.taken')})`
                                                                                : ''}
                                                                        </option>
                                                                    ),
                                                                )}
                                                            </select>
                                                        </FormField>
                                                    </div>
                                                ) : isWindow ? (
                                                    <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-1">
                                                        <FormField
                                                            id="date"
                                                            label={t(
                                                                'booking.date',
                                                            )}
                                                            error={errors.date}
                                                        >
                                                            <Input
                                                                id="date"
                                                                name="date"
                                                                type="date"
                                                                required
                                                                className="h-11"
                                                                aria-invalid={
                                                                    errors.date
                                                                        ? true
                                                                        : undefined
                                                                }
                                                                onChange={(
                                                                    event,
                                                                ) =>
                                                                    setDate(
                                                                        event
                                                                            .target
                                                                            .value,
                                                                    )
                                                                }
                                                            />
                                                        </FormField>
                                                        {window && (
                                                            <p className="rounded-lg bg-cream p-3 text-xs text-forest-800/90">
                                                                {t(
                                                                    'booking.windowInfo',
                                                                    {
                                                                        open: `${pad(window.open_hour)}.00`,
                                                                        close: `${pad(window.close_hour)}.00`,
                                                                    },
                                                                )}
                                                            </p>
                                                        )}
                                                    </div>
                                                ) : usesDays ? (
                                                    <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-1">
                                                        <FormField
                                                            id="date"
                                                            label={t(
                                                                'booking.date',
                                                            )}
                                                            error={errors.date}
                                                        >
                                                            <Input
                                                                id="date"
                                                                name="date"
                                                                type="date"
                                                                required
                                                                className="h-11"
                                                                aria-invalid={
                                                                    errors.date
                                                                        ? true
                                                                        : undefined
                                                                }
                                                                onChange={(
                                                                    event,
                                                                ) =>
                                                                    setDate(
                                                                        event
                                                                            .target
                                                                            .value,
                                                                    )
                                                                }
                                                            />
                                                        </FormField>
                                                        <FormField
                                                            id="days"
                                                            label={t(
                                                                'booking.days',
                                                            )}
                                                            error={errors.days}
                                                        >
                                                            <Input
                                                                id="days"
                                                                name="days"
                                                                type="number"
                                                                inputMode="numeric"
                                                                min={1}
                                                                max={30}
                                                                value={days}
                                                                required
                                                                className="h-11"
                                                                onChange={(
                                                                    event,
                                                                ) =>
                                                                    setDays(
                                                                        Math.max(
                                                                            1,
                                                                            Number(
                                                                                event
                                                                                    .target
                                                                                    .value,
                                                                            ) ||
                                                                                1,
                                                                        ),
                                                                    )
                                                                }
                                                            />
                                                        </FormField>
                                                    </div>
                                                ) : (
                                                    <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-1">
                                                        <FormField
                                                            id="check_in"
                                                            label={t(
                                                                'booking.checkIn',
                                                            )}
                                                            error={
                                                                errors.check_in
                                                            }
                                                        >
                                                            <Input
                                                                id="check_in"
                                                                name="check_in"
                                                                type="date"
                                                                required
                                                                className="h-11"
                                                                aria-invalid={
                                                                    errors.check_in
                                                                        ? true
                                                                        : undefined
                                                                }
                                                                onChange={(
                                                                    event,
                                                                ) =>
                                                                    setCheckIn(
                                                                        event
                                                                            .target
                                                                            .value,
                                                                    )
                                                                }
                                                            />
                                                        </FormField>
                                                        <FormField
                                                            id="check_out"
                                                            label={t(
                                                                'booking.checkOut',
                                                            )}
                                                            error={
                                                                errors.check_out
                                                            }
                                                        >
                                                            <Input
                                                                id="check_out"
                                                                name="check_out"
                                                                type="date"
                                                                required
                                                                min={
                                                                    checkIn ||
                                                                    undefined
                                                                }
                                                                className="h-11"
                                                                aria-invalid={
                                                                    errors.check_out
                                                                        ? true
                                                                        : undefined
                                                                }
                                                                onChange={(
                                                                    event,
                                                                ) =>
                                                                    setCheckOut(
                                                                        event
                                                                            .target
                                                                            .value,
                                                                    )
                                                                }
                                                            />
                                                        </FormField>
                                                    </div>
                                                )}
                                                <PriceSummary
                                                    quote={
                                                        hasValidDates
                                                            ? quote
                                                            : null
                                                    }
                                                    loading={quoting}
                                                    dpPercentage={dp_percentage}
                                                    facilityName={facility.name}
                                                    isBlock={isTimed}
                                                    days={
                                                        usesDays ? days : null
                                                    }
                                                />
                                                <FormField
                                                    id="guests"
                                                    label={
                                                        facility.booking_unit ===
                                                        'per_person'
                                                            ? t(
                                                                  'booking.people',
                                                              )
                                                            : t(
                                                                  'booking.guests',
                                                              )
                                                    }
                                                    error={errors.guests}
                                                >
                                                    <Input
                                                        id="guests"
                                                        name="guests"
                                                        type="number"
                                                        inputMode="numeric"
                                                        min={1}
                                                        max={
                                                            facility.capacity ??
                                                            undefined
                                                        }
                                                        defaultValue={1}
                                                        onChange={(event) =>
                                                            setPeople(
                                                                Math.max(
                                                                    1,
                                                                    Number(
                                                                        event
                                                                            .target
                                                                            .value,
                                                                    ) || 1,
                                                                ),
                                                            )
                                                        }
                                                        required
                                                        className="h-11"
                                                        aria-invalid={
                                                            errors.guests
                                                                ? true
                                                                : undefined
                                                        }
                                                    />
                                                </FormField>
                                                {facility.requires_activity && (
                                                    <FormField
                                                        id="activity"
                                                        label={t(
                                                            'booking.activity',
                                                        )}
                                                        error={errors.activity}
                                                        hint={t(
                                                            'booking.activityHint',
                                                        )}
                                                    >
                                                        <Input
                                                            id="activity"
                                                            name="activity"
                                                            maxLength={120}
                                                            required
                                                            className="h-11"
                                                            aria-invalid={
                                                                errors.activity
                                                                    ? true
                                                                    : undefined
                                                            }
                                                        />
                                                    </FormField>
                                                )}
                                                <ScheduleExtras
                                                    settings={booking_form}
                                                    errors={errors}
                                                    isTimed={isTimed}
                                                />
                                            </div>

                                            <div
                                                ref={(element) => {
                                                    stepRefs.current[2] =
                                                        element;
                                                }}
                                                className={cn(
                                                    'grid gap-4',
                                                    step !== 2 && 'hidden',
                                                )}
                                            >
                                                <PriceSummary
                                                    quote={
                                                        hasValidDates
                                                            ? quote
                                                            : null
                                                    }
                                                    loading={quoting}
                                                    dpPercentage={dp_percentage}
                                                    facilityName={facility.name}
                                                    isBlock={isTimed}
                                                    days={
                                                        usesDays ? days : null
                                                    }
                                                />
                                                <PaymentAndTerms
                                                    settings={booking_form}
                                                    errors={errors}
                                                />
                                                <FormField
                                                    id="notes"
                                                    label={t('booking.notes')}
                                                    error={errors.notes}
                                                >
                                                    <Input
                                                        id="notes"
                                                        name="notes"
                                                        className="h-11"
                                                    />
                                                </FormField>
                                            </div>
                                        </div>

                                        <footer className="shrink-0 border-t bg-white px-5 py-4 sm:px-6">
                                            <div className="flex gap-3">
                                                {step > 0 && (
                                                    <Button
                                                        type="button"
                                                        variant="outline"
                                                        className="h-12 flex-1 text-base"
                                                        onClick={() =>
                                                            setStep(step - 1)
                                                        }
                                                    >
                                                        {t('booking.back')}
                                                    </Button>
                                                )}
                                                {step < lastStep ? (
                                                    <Button
                                                        type="button"
                                                        className="h-12 flex-[2] text-base"
                                                        onClick={goNext}
                                                    >
                                                        {t('booking.next')}
                                                    </Button>
                                                ) : (
                                                    <Button
                                                        type="submit"
                                                        disabled={processing}
                                                        className="h-12 flex-[2] text-base"
                                                    >
                                                        {processing && (
                                                            <Spinner />
                                                        )}
                                                        {t('booking.submit')}
                                                    </Button>
                                                )}
                                            </div>
                                            {step === lastStep && (
                                                <p className="mt-2 text-center text-xs text-muted-foreground">
                                                    {t('booking.afterSubmit')}
                                                </p>
                                            )}
                                        </footer>
                                    </>
                                )}
                            </Form>
                        </BookingDialog>
                    </>
                )}

                {facility.rules && facility.rules.length > 0 && (
                    <div>
                        <h2 className="mb-3 font-serif text-xl font-semibold text-forest-900">
                            {t('booking.rules')}
                        </h2>
                        <ul className="list-disc space-y-1.5 pl-5 text-forest-800/90">
                            {facility.rules.map((rule) => (
                                <li key={rule}>{rule}</li>
                            ))}
                        </ul>
                    </div>
                )}
            </div>
        </>
    );
}
