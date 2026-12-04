import type { ComponentProps } from 'react';
import { Button } from '@/components/ui/button';
import { Spinner } from '@/components/ui/spinner';
import { cn } from '@/lib/utils';

/** The main button: shows a spinner and stays disabled while sending, so it cannot be sent twice. */
export default function AuthSubmit({
    processing,
    className,
    children,
    ...props
}: ComponentProps<typeof Button> & { processing: boolean }) {
    return (
        <Button
            type="submit"
            className={cn(
                'h-12 w-full rounded-lg text-base font-semibold hover:bg-forest-700',
                className,
            )}
            disabled={processing}
            aria-busy={processing}
            {...props}
        >
            {processing && <Spinner />}
            {children}
        </Button>
    );
}
