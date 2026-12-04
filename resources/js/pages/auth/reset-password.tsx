import { Form, Head, setLayoutProps } from '@inertiajs/react';
import { Lock, Mail } from 'lucide-react';
import AuthField from '@/components/auth/auth-field';
import AuthSubmit from '@/components/auth/auth-submit';
import { useTranslation } from '@/lib/i18n';
import { update } from '@/routes/password';

type Props = {
    token: string;
    email: string;
    passwordRules: string;
};

export default function ResetPassword({ token, email, passwordRules }: Props) {
    const { t } = useTranslation();

    setLayoutProps({
        title: t('auth.reset.title'),
        description: t('auth.reset.description'),
    });

    return (
        <>
            <Head title={t('auth.reset.title')} />

            <Form
                {...update.form()}
                transform={(data) => ({ ...data, token, email })}
                resetOnSuccess={['password', 'password_confirmation']}
                noValidate
                className="grid gap-5"
            >
                {({ processing, errors }) => (
                    <>
                        <AuthField
                            id="email"
                            type="email"
                            label={t('auth.email')}
                            icon={Mail}
                            error={errors.email}
                            autoComplete="email"
                            value={email}
                            readOnly
                        />
                        <AuthField
                            id="password"
                            type="password"
                            label={t('auth.newPassword')}
                            icon={Lock}
                            error={errors.password}
                            required
                            autoFocus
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
                            data-test="reset-password-button"
                        >
                            {t('auth.reset.submit')}
                        </AuthSubmit>
                    </>
                )}
            </Form>
        </>
    );
}
