import { Form, Head, setLayoutProps } from '@inertiajs/react';
import { Lock } from 'lucide-react';
import {
    index as confirmOptions,
    store as confirmStore,
} from '@/actions/Laravel/Passkeys/Http/Controllers/PasskeyConfirmationController';
import AuthField from '@/components/auth/auth-field';
import AuthSubmit from '@/components/auth/auth-submit';
import PasskeyVerify from '@/components/passkey-verify';
import { useTranslation } from '@/lib/i18n';
import { store } from '@/routes/password/confirm';

export default function ConfirmPassword() {
    const { t } = useTranslation();

    setLayoutProps({
        title: t('auth.confirm.title'),
        description: t('auth.confirm.description'),
    });

    return (
        <>
            <Head title={t('auth.confirm.title')} />

            <PasskeyVerify
                routes={{
                    options: confirmOptions(),
                    submit: confirmStore(),
                }}
                label={t('auth.passkey.confirm')}
                loadingLabel={t('auth.passkey.verifying')}
                separator={t('auth.or')}
            />

            <Form
                {...store.form()}
                resetOnSuccess={['password']}
                noValidate
                className="grid gap-5"
            >
                {({ processing, errors }) => (
                    <>
                        <AuthField
                            id="password"
                            type="password"
                            label={t('auth.password')}
                            icon={Lock}
                            error={errors.password}
                            required
                            autoFocus
                            autoComplete="current-password"
                        />
                        <AuthSubmit
                            processing={processing}
                            data-test="confirm-password-button"
                        >
                            {t('auth.confirm.submit')}
                        </AuthSubmit>
                    </>
                )}
            </Form>
        </>
    );
}
