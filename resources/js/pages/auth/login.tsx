import { Form, Head, setLayoutProps } from '@inertiajs/react';
import { Lock, Mail } from 'lucide-react';
import AuthAlert from '@/components/auth/auth-alert';
import AuthField from '@/components/auth/auth-field';
import AuthSubmit from '@/components/auth/auth-submit';
import PasskeyVerify from '@/components/passkey-verify';
import TextLink from '@/components/text-link';
import { Checkbox } from '@/components/ui/checkbox';
import { Label } from '@/components/ui/label';
import { useTranslation } from '@/lib/i18n';
import { register } from '@/routes';
import { store } from '@/routes/login';
import { request } from '@/routes/password';

type Props = {
    status?: string;
    canResetPassword: boolean;
    canRegister: boolean;
};

export default function Login({
    status,
    canResetPassword,
    canRegister,
}: Props) {
    const { t } = useTranslation();

    setLayoutProps({
        title: t('auth.login.title'),
        description: t('auth.login.description'),
    });

    return (
        <>
            <Head title={t('auth.login.submit')} />

            <PasskeyVerify
                label={t('auth.passkey.login')}
                loadingLabel={t('auth.passkey.verifying')}
                separator={t('auth.or')}
            />

            <Form
                {...store.form()}
                resetOnSuccess={['password']}
                noValidate
                className="grid gap-5"
            >
                {({ processing, errors }) => {
                    // Wrong credentials come back on "email" alone: show them as a summary.
                    const summary = errors.password ? undefined : errors.email;

                    return (
                        <>
                            <AuthAlert tone="success" message={status} />
                            <AuthAlert tone="error" message={summary} />

                            <AuthField
                                id="email"
                                type="email"
                                label={t('auth.email')}
                                icon={Mail}
                                error={summary ? undefined : errors.email}
                                invalid={Boolean(summary)}
                                required
                                autoFocus
                                autoComplete="email"
                                inputMode="email"
                                placeholder="nama@email.com"
                            />
                            <AuthField
                                id="password"
                                type="password"
                                label={t('auth.password')}
                                icon={Lock}
                                error={errors.password}
                                invalid={Boolean(summary)}
                                required
                                autoComplete="current-password"
                            />

                            <div className="flex flex-wrap items-center justify-between gap-x-4">
                                <div className="flex min-h-11 items-center gap-2.5">
                                    <Checkbox
                                        id="remember"
                                        name="remember"
                                        className="size-5"
                                    />
                                    <Label
                                        htmlFor="remember"
                                        className="flex min-h-11 items-center"
                                    >
                                        {t('auth.remember')}
                                    </Label>
                                </div>
                                {canResetPassword && (
                                    <TextLink
                                        href={request()}
                                        className="inline-flex min-h-11 items-center text-sm text-clay-dark decoration-clay/40"
                                    >
                                        {t('auth.forgotLink')}
                                    </TextLink>
                                )}
                            </div>

                            <AuthSubmit
                                processing={processing}
                                data-test="login-button"
                            >
                                {t('auth.login.submit')}
                            </AuthSubmit>

                            {canRegister && (
                                <p className="text-center text-sm text-muted-foreground">
                                    {t('auth.noAccount')}{' '}
                                    <TextLink
                                        href={register()}
                                        className="inline-flex min-h-11 items-center font-semibold text-clay-dark decoration-clay/40"
                                    >
                                        {t('auth.register.link')}
                                    </TextLink>
                                </p>
                            )}
                        </>
                    );
                }}
            </Form>
        </>
    );
}
