import type { LucideIcon } from 'lucide-react';
import { CircleAlert } from 'lucide-react';
import type { ComponentProps, ReactNode } from 'react';
import PasswordInput from '@/components/password-input';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { cn } from '@/lib/utils';

export const authInput =
    'h-12 rounded-lg bg-white text-base md:text-sm focus-visible:border-forest-600 focus-visible:ring-forest-600/30';

export function FieldError({ id, message }: { id?: string; message?: string }) {
    if (!message) {
        return null;
    }

    return (
        <p
            id={id}
            // Remounting on a new message replays the animation.
            key={message}
            role="alert"
            className="auth-shake flex items-start gap-1.5 text-sm font-medium text-red-700"
        >
            <CircleAlert
                className="mt-0.5 size-4 shrink-0"
                aria-hidden="true"
            />
            {message}
        </p>
    );
}

type Props = Omit<ComponentProps<'input'>, 'id'> & {
    id: string;
    label: string;
    icon: LucideIcon;
    error?: string;
    /** Marks the field as wrong without repeating a message shown elsewhere. */
    invalid?: boolean;
    hint?: ReactNode;
};

/** A labelled input with a leading icon and its own error; type="password" gets the show button. */
export default function AuthField({
    id,
    label,
    icon: Icon,
    error,
    invalid,
    hint,
    type = 'text',
    className,
    ...props
}: Props) {
    const errorId = `${id}-error`;
    const shared = {
        id,
        name: id,
        ...props,
        'aria-invalid': error || invalid ? true : undefined,
        'aria-describedby': error ? errorId : undefined,
        className: cn(authInput, 'pl-11', className),
    };

    return (
        <div className="grid gap-2">
            <Label htmlFor={id} className="text-forest-900">
                {label}
            </Label>
            <div className="group relative">
                <Icon
                    className="pointer-events-none absolute top-1/2 left-3.5 z-10 size-4 -translate-y-1/2 text-forest-700/60 transition-colors group-focus-within:text-forest-600"
                    aria-hidden="true"
                />
                {type === 'password' ? (
                    <PasswordInput {...shared} />
                ) : (
                    <Input type={type} {...shared} />
                )}
            </div>
            {hint}
            <FieldError id={errorId} message={error} />
        </div>
    );
}
