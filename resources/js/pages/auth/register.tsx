import { Form, Head, setLayoutProps } from '@inertiajs/react';
import { Lock, Mail, User } from 'lucide-react';
import AuthField from '@/components/auth/auth-field';
import AuthSubmit from '@/components/auth/auth-submit';
import TextLink from '@/components/text-link';
import { useTranslation } from '@/lib/i18n';
import { login } from '@/routes';
import { store } from '@/routes/register';

type Props = {
    passwordRules: string;
};

export default function Register({ passwordRules }: Props) {
    const { t } = useTranslation();

    setLayoutProps({
        title: t('auth.register.title'),
        description: t('auth.register.description'),
    });

    return (
        <>
            <Head title={t('auth.register.link')} />
            <Form
                {...store.form()}
                resetOnSuccess={['password', 'password_confirmation']}
                disableWhileProcessing
                noValidate
                className="grid gap-5"
            >
                {({ processing, errors }) => (
                    <>
                        <AuthField
                            id="name"
                            label={t('auth.name')}
                            icon={User}
                            error={errors.name}
                            required
                            autoFocus
                            autoComplete="name"
                        />
                        <AuthField
                            id="email"
                            type="email"
                            label={t('auth.email')}
                            icon={Mail}
                            error={errors.email}
                            required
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
                            required
                            autoComplete="new-password"
                            passwordrules={passwordRules}
                        />
                        <AuthField
                            id="password_confirmation"
                            type="password"
                            label={t('auth.passwordConfirmation')}
                            icon={Lock}
                            error={errors.password_confirmation}
                            required
                            autoComplete="new-password"
                            passwordrules={passwordRules}
                        />

                        <AuthSubmit
                            processing={processing}
                            data-test="register-user-button"
                        >
                            {t('auth.register.submit')}
                        </AuthSubmit>

                        <p className="text-center text-sm text-muted-foreground">
                            {t('auth.haveAccount')}{' '}
                            <TextLink
                                href={login()}
                                className="inline-flex min-h-11 items-center font-semibold text-clay-dark decoration-clay/40"
                            >
                                {t('auth.login.submit')}
                            </TextLink>
                        </p>
                    </>
                )}
            </Form>
        </>
    );
}
