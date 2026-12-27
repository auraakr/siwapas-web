import { isValidElement, type ReactNode } from 'react';
import InputError from '@/components/input-error';
import { Label } from '@/components/ui/label';

/**
 * The small red asterisk that marks a mandatory field.
 */
export function RequiredMark() {
    return (
        <span
            className="ml-1.5 text-base leading-none font-bold text-destructive"
            aria-hidden="true"
        >
            *
        </span>
    );
}

/**
 * Label, control, optional hint and validation error stacked the same way on every booking form.
 * A control that is marked `required` gets a small red asterisk after its label.
 */
export default function FormField({
    id,
    label,
    error,
    hint,
    children,
}: {
    id: string;
    label: string;
    error?: string;
    hint?: string;
    children: ReactNode;
}) {
    const required =
        isValidElement<{ required?: boolean }>(children) &&
        Boolean(children.props.required);

    return (
        <div className="grid gap-2">
            <Label htmlFor={id}>
                {label}
                {required && <RequiredMark />}
            </Label>
            {children}
            {hint && !error && (
                <p className="text-xs text-muted-foreground">{hint}</p>
            )}
            <InputError message={error} />
        </div>
    );
}
