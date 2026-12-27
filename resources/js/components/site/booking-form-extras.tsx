import FormField, { RequiredMark } from '@/components/site/form-field';
import { Input } from '@/components/ui/input';
import { useTranslation } from '@/lib/i18n';

export type BookingFormSettings = {
    fields: Record<string, { enabled: boolean; required: boolean }>;
    terms: string[];
};

type Errors = Partial<Record<string, string>>;

/**
 * The fields of the paper booking form beyond name and phone. The managers switch each one on or
 * off, or make it mandatory, in the admin panel, so every piece renders only when it is enabled.
 */
function useLabel() {
    const { t } = useTranslation();

    return (label: string, required: boolean) =>
        required ? label : `${label} ${t('booking.optionalSuffix')}`;
}

export function GroupField({
    settings,
    errors,
}: {
    settings: BookingFormSettings;
    errors: Errors;
}) {
    const { t } = useTranslation();
    const label = useLabel();
    const field = settings.fields.group;

    if (!field?.enabled) {
        return null;
    }

    return (
        <FormField
            id="group"
            label={label(t('booking.group'), field.required)}
            error={errors.group}
        >
            <Input
                id="group"
                name="group"
                maxLength={255}
                required={field.required}
                className="h-11"
                aria-invalid={errors.group ? true : undefined}
            />
        </FormField>
    );
}

export function AddressField({
    settings,
    errors,
}: {
    settings: BookingFormSettings;
    errors: Errors;
}) {
    const { t } = useTranslation();
    const label = useLabel();
    const field = settings.fields.address;

    if (!field?.enabled) {
        return null;
    }

    return (
        <FormField
            id="address"
            label={label(t('booking.address'), field.required)}
            error={errors.address}
        >
            <Input
                id="address"
                name="address"
                maxLength={500}
                autoComplete="street-address"
                required={field.required}
                className="h-11"
                aria-invalid={errors.address ? true : undefined}
            />
        </FormField>
    );
}

export function ScheduleExtras({
    settings,
    errors,
    isTimed,
}: {
    settings: BookingFormSettings;
    errors: Errors;
    isTimed: boolean;
}) {
    const { t } = useTranslation();
    const label = useLabel();
    const { other_facilities, arrival_time } = settings.fields;

    return (
        <>
            {other_facilities?.enabled && (
                <FormField
                    id="other_facilities"
                    label={label(
                        t('booking.otherFacilities'),
                        other_facilities.required,
                    )}
                    error={errors.other_facilities}
                    hint={t('booking.otherFacilitiesHint')}
                >
                    <Input
                        id="other_facilities"
                        name="other_facilities"
                        maxLength={255}
                        required={other_facilities.required}
                        className="h-11"
                        aria-invalid={
                            errors.other_facilities ? true : undefined
                        }
                    />
                </FormField>
            )}

            {arrival_time?.enabled && !isTimed && (
                <div className="grid grid-cols-2 gap-3">
                    <FormField
                        id="arrival_time"
                        label={label(
                            t('booking.arrivalTime'),
                            arrival_time.required,
                        )}
                        error={errors.arrival_time}
                    >
                        <Input
                            id="arrival_time"
                            name="arrival_time"
                            type="time"
                            required={arrival_time.required}
                            className="h-11"
                        />
                    </FormField>
                    <FormField
                        id="departure_time"
                        label={label(
                            t('booking.departureTime'),
                            arrival_time.required,
                        )}
                        error={errors.departure_time}
                    >
                        <Input
                            id="departure_time"
                            name="departure_time"
                            type="time"
                            required={arrival_time.required}
                            className="h-11"
                        />
                    </FormField>
                </div>
            )}
        </>
    );
}

export function PaymentAndTerms({
    settings,
    errors,
}: {
    settings: BookingFormSettings;
    errors: Errors;
}) {
    const { t } = useTranslation();
    const label = useLabel();
    const { payment_preference } = settings.fields;

    return (
        <>
            {payment_preference?.enabled && (
                <fieldset className="grid gap-2">
                    <legend className="mb-1 text-sm leading-none font-medium">
                        {label(
                            t('booking.paymentMethod'),
                            payment_preference.required,
                        )}
                        {payment_preference.required && <RequiredMark />}
                    </legend>
                    <div className="grid grid-cols-2 gap-3">
                        {(
                            [
                                ['cash', t('booking.payCash')],
                                ['transfer', t('booking.payTransfer')],
                            ] as const
                        ).map(([value, text]) => (
                            <label
                                key={value}
                                className="flex h-11 cursor-pointer items-center gap-2 rounded-md border px-3 text-sm has-[:checked]:border-forest-700 has-[:checked]:bg-forest-50"
                            >
                                <input
                                    type="radio"
                                    name="payment_preference"
                                    value={value}
                                    required={payment_preference.required}
                                    className="accent-forest-700"
                                />
                                {text}
                            </label>
                        ))}
                    </div>
                    <p className="text-xs text-muted-foreground">
                        {t('booking.payHint')}
                    </p>
                    {errors.payment_preference && (
                        <p className="text-sm text-destructive">
                            {errors.payment_preference}
                        </p>
                    )}
                </fieldset>
            )}

            {settings.terms.length > 0 && (
                <div className="grid gap-3 rounded-lg bg-cream p-4 text-sm">
                    <h3 className="font-semibold text-forest-900">
                        {t('booking.termsTitle')}
                    </h3>
                    <ul className="list-disc space-y-1 pl-5 text-forest-800/90">
                        {settings.terms.map((line) => (
                            <li key={line}>{line}</li>
                        ))}
                    </ul>
                    <label className="flex items-start gap-2 font-medium text-forest-900">
                        <input
                            type="checkbox"
                            name="terms_accepted"
                            value="1"
                            required
                            className="mt-1 accent-forest-700"
                        />
                        <span>
                            {t('booking.agree')}
                            <RequiredMark />
                        </span>
                    </label>
                    {errors.terms_accepted && (
                        <p className="text-sm text-destructive">
                            {errors.terms_accepted}
                        </p>
                    )}
                </div>
            )}
        </>
    );
}
