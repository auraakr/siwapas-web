import { Link, usePage } from '@inertiajs/react';
import { ArrowLeft } from 'lucide-react';
import LanguageSwitcher from '@/components/site/language-switcher';
import { useTranslation } from '@/lib/i18n';
import { home } from '@/routes';
import type { AuthLayoutProps } from '@/types';

function Logo({ className }: { className: string }) {
    return (
        <Link
            href={home()}
            aria-label="SIWAPAS Pasirnanjung Geulis"
            className="inline-flex min-h-11 items-center rounded-md focus-visible:ring-2 focus-visible:ring-cream focus-visible:outline-none"
        >
            {/* The light logo: this always sits on the dark forest panel. */}
            <img
                src="/images/brand/logo-light-navbar.png"
                alt=""
                width={300}
                height={101}
                className={className}
            />
        </Link>
    );
}

/** The village photo from Pengaturan Situs, or a forest gradient with a quiet leaf-like pattern. */
function Backdrop({ image }: { image: string | null }) {
    return (
        <div className="absolute inset-0 -z-10" aria-hidden="true">
            {image ? (
                <>
                    <img
                        src={image}
                        alt=""
                        className="size-full object-cover"
                    />
                    <div className="absolute inset-0 bg-linear-to-t from-forest-950/95 via-forest-950/60 to-forest-950/50" />
                </>
            ) : (
                <>
                    <div className="absolute inset-0 bg-linear-to-br from-forest-950 via-forest-800 to-forest-600" />
                    <div className="auth-pattern absolute inset-0" />
                </>
            )}
        </div>
    );
}

export default function AuthSimpleLayout({
    children,
    title,
    description,
}: AuthLayoutProps) {
    const { authImage } = usePage().props;
    const { t } = useTranslation();

    return (
        <div className="auth-theme flex min-h-svh flex-col bg-cream text-forest-950 lg:grid lg:grid-cols-[1.05fr_1fr]">
            <aside className="relative isolate flex flex-col items-center justify-between gap-2 overflow-hidden px-6 py-5 text-center text-cream lg:items-start lg:p-12 lg:text-left">
                <Backdrop image={authImage} />

                <Logo className="h-14 w-auto lg:h-20" />

                <div className="hidden max-w-md lg:block">
                    <p className="font-serif text-4xl leading-tight font-semibold">
                        Desa Wisata Pasirnanjung Geulis
                    </p>
                    <p className="mt-4 text-lg leading-relaxed text-forest-100">
                        {t('auth.welcome')}
                    </p>
                </div>

                <p className="font-serif text-sm font-medium lg:hidden">
                    Desa Wisata Pasirnanjung Geulis
                </p>

                <p className="hidden text-xs text-forest-200 lg:block">
                    © {new Date().getFullYear()} Desa Wisata Pasirnanjung Geulis
                </p>
            </aside>

            <main className="flex flex-1 flex-col">
                <div className="flex items-center justify-between gap-3 px-4 py-3 md:px-8">
                    <Link
                        href={home()}
                        className="flex min-h-11 items-center gap-1.5 text-sm font-medium text-forest-800 hover:text-forest-600"
                    >
                        <ArrowLeft className="size-4" aria-hidden="true" />
                        {t('auth.back')}
                    </Link>
                    {/* The shared switcher is smaller; the auth pages need 44px targets. */}
                    <div className="[&_button]:min-h-11">
                        <LanguageSwitcher />
                    </div>
                </div>

                <div className="flex flex-1 items-center justify-center px-4 pt-2 pb-10 md:px-8">
                    <div className="w-full max-w-md animate-in rounded-2xl border border-forest-100 bg-white p-6 shadow-sm duration-500 fade-in slide-in-from-bottom-3 motion-reduce:animate-none sm:p-8">
                        <div className="mb-7 space-y-2">
                            <h1 className="font-serif text-3xl font-semibold text-forest-900">
                                {title}
                            </h1>
                            {description && (
                                <p className="text-sm leading-relaxed text-muted-foreground">
                                    {description}
                                </p>
                            )}
                        </div>
                        {children}
                    </div>
                </div>
            </main>
        </div>
    );
}
