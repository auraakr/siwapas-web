import { Form, Head, setLayoutProps } from '@inertiajs/react';
import { MailCheck } from 'lucide-react';
import AuthAlert from '@/components/auth/auth-alert';
import AuthSubmit from '@/components/auth/auth-submit';
import TextLink from '@/components/text-link';
import { useTranslation } from '@/lib/i18n';
import { logout } from '@/routes';
import { send } from '@/routes/verification';

export default function VerifyEmail({ status }: { status?: string }) {
    const { t } = useTranslation();

    setLayoutProps({
        title: t('auth.verify.title'),
        description: t('auth.verify.description'),
    });

    return (
        <>
            <Head title={t('auth.verify.title')} />

            <div className="mx-auto mb-5 flex size-16 items-center justify-center rounded-full bg-forest-50 text-forest-600">
                <MailCheck className="size-8" aria-hidden="true" />
            </div>

            <Form {...send.form()} className="grid gap-4 text-center">
                {({ processing }) => (
                    <>
                        <AuthAlert
                            tone="success"
                            message={
                                status === 'verification-link-sent'
                                    ? t('auth.verify.sent')
                                    : undefined
                            }
                        />
                        <AuthSubmit processing={processing}>
                            {t('auth.verify.resend')}
                        </AuthSubmit>
                        <TextLink
                            href={logout()}
                            as="button"
                            className="mx-auto inline-flex min-h-11 cursor-pointer items-center text-sm text-clay-dark decoration-clay/40"
                        >
                            {t('auth.logout')}
                        </TextLink>
                    </>
                )}
            </Form>
        </>
    );
}
