import { CircleAlert, CircleCheck } from 'lucide-react';
import { cn } from '@/lib/utils';

/** A summary above the form: a wrong sign-in, or news such as "link sent". */
export default function AuthAlert({
    tone,
    message,
}: {
    tone: 'error' | 'success';
    message?: string;
}) {
    if (!message) {
        return null;
    }

    const Icon = tone === 'error' ? CircleAlert : CircleCheck;

    return (
        <div
            key={message}
            role={tone === 'error' ? 'alert' : 'status'}
            className={cn(
                'flex items-start gap-2.5 rounded-lg border p-3.5 text-sm font-medium',
                tone === 'error'
                    ? 'auth-shake border-red-200 bg-red-50 text-red-800'
                    : 'border-forest-200 bg-forest-50 text-forest-800',
            )}
        >
            <Icon className="mt-0.5 size-4 shrink-0" aria-hidden="true" />
            {message}
        </div>
    );
}
