import { Form, Head, setLayoutProps } from '@inertiajs/react';
import { Mail } from 'lucide-react';
import AuthAlert from '@/components/auth/auth-alert';
import AuthField from '@/components/auth/auth-field';
import AuthSubmit from '@/components/auth/auth-submit';
import TextLink from '@/components/text-link';
import { useTranslation } from '@/lib/i18n';
import { login } from '@/routes';
import { email } from '@/routes/password';

export default function ForgotPassword({ status }: { status?: string }) {
    const { t } = useTranslation();

    setLayoutProps({
        title: t('auth.forgot.title'),
        description: t('auth.forgot.description'),
    });

    return (
        <>
            <Head title={t('auth.forgot.title')} />

            <Form {...email.form()} noValidate className="grid gap-5">
                {({ processing, errors }) => (
                    <>
                        <AuthAlert tone="success" message={status} />
                        <AuthField
                            id="email"
                            type="email"
                            label={t('auth.email')}
                            icon={Mail}
                            error={errors.email}
                            required
                            autoFocus
                            autoComplete="email"
                            inputMode="email"
                            placeholder="nama@email.com"
                        />
                        <AuthSubmit
                            processing={processing}
                            data-test="email-password-reset-link-button"
                        >
                            {t('auth.forgot.submit')}
                        </AuthSubmit>
                    </>
                )}
            </Form>

            <p className="mt-4 text-center">
                <TextLink
                    href={login()}
                    className="inline-flex min-h-11 items-center text-sm font-semibold text-clay-dark decoration-clay/40"
                >
                    {t('auth.backToLogin')}
                </TextLink>
            </p>
        </>
    );
}
