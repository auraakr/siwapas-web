import { Link } from '@inertiajs/react';
import { ArrowLeft } from 'lucide-react';
import { home } from '@/routes';
import type { AuthLayoutProps } from '@/types';

export default function AuthSimpleLayout({
    children,
    title,
    description,
}: AuthLayoutProps) {
    return (
        <div className="auth-theme flex min-h-svh flex-col bg-cream text-forest-950">
            <div className="flex justify-end p-6 md:px-10">
                <Link
                    href={home()}
                    className="flex items-center gap-1.5 text-sm font-medium text-forest-800 hover:text-forest-600"
                >
                    <ArrowLeft className="size-4" />
                    Kembali ke beranda
                </Link>
            </div>

            <div className="flex flex-1 items-center justify-center px-6 pb-12">
                <div className="w-full max-w-md rounded-2xl border border-forest-100 bg-white p-8 shadow-sm">
                    <Link
                        href={home()}
                        aria-label="SIWAPAS Pasirnanjung Geulis"
                        className="mb-6 flex justify-center"
                    >
                        <img
                            src="/images/brand/logo-navbar.png"
                            alt=""
                            width={300}
                            height={101}
                            className="h-16 w-auto"
                        />
                    </Link>
                    <div className="mb-8 space-y-2">
                        <h1 className="font-serif text-2xl font-semibold text-forest-900">
                            {title}
                        </h1>
                        {description && (
                            <p className="text-sm text-muted-foreground">
                                {description}
                            </p>
                        )}
                    </div>
                    {children}
                </div>
            </div>
        </div>
    );
}
