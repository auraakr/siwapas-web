import type { FormComponentRef } from '@inertiajs/core';
import { Form, Head, setLayoutProps } from '@inertiajs/react';
import { REGEXP_ONLY_DIGITS } from 'input-otp';
import { KeyRound } from 'lucide-react';
import { useRef, useState } from 'react';
import AuthField, { FieldError } from '@/components/auth/auth-field';
import AuthSubmit from '@/components/auth/auth-submit';
import {
    InputOTP,
    InputOTPGroup,
    InputOTPSlot,
} from '@/components/ui/input-otp';
import { OTP_MAX_LENGTH } from '@/hooks/use-two-factor-auth';
import { useTranslation } from '@/lib/i18n';
import { store } from '@/routes/two-factor/login';

export default function TwoFactorChallenge() {
    const { t } = useTranslation();
    const [recovery, setRecovery] = useState(false);
    const [code, setCode] = useState('');
    const form = useRef<FormComponentRef>(null);

    setLayoutProps({
        title: t(recovery ? 'auth.recovery.title' : 'auth.otp.title'),
        description: t(
            recovery ? 'auth.recovery.description' : 'auth.otp.description',
        ),
    });

    return (
        <>
            <Head title={t('auth.otp.title')} />

            <Form
                ref={form}
                {...store.form()}
                className="grid gap-5"
                resetOnError
                resetOnSuccess={!recovery}
                onError={() => setCode('')}
                noValidate
            >
                {({ errors, processing, clearErrors }) => (
                    <>
                        {recovery ? (
                            <AuthField
                                id="recovery_code"
                                label={t('auth.recovery.label')}
                                icon={KeyRound}
                                error={errors.recovery_code}
                                required
                                autoFocus
                                autoComplete="one-time-code"
                            />
                        ) : (
                            <div className="grid justify-items-center gap-3">
                                <InputOTP
                                    // A new key after an error puts the cursor back in the boxes.
                                    key={errors.code ?? 'code'}
                                    name="code"
                                    aria-label={t('auth.otp.label')}
                                    maxLength={OTP_MAX_LENGTH}
                                    value={code}
                                    onChange={setCode}
                                    // Send as soon as the last digit is typed or pasted.
                                    onComplete={() => {
                                        if (!processing) {
                                            form.current?.submit();
                                        }
                                    }}
                                    readOnly={processing}
                                    pattern={REGEXP_ONLY_DIGITS}
                                    inputMode="numeric"
                                    autoComplete="one-time-code"
                                    autoFocus
                                >
                                    <InputOTPGroup>
                                        {Array.from(
                                            { length: OTP_MAX_LENGTH },
                                            (_, index) => (
                                                <InputOTPSlot
                                                    key={index}
                                                    index={index}
                                                    className="h-13 w-11 bg-white text-xl font-semibold text-forest-900"
                                                />
                                            ),
                                        )}
                                    </InputOTPGroup>
                                </InputOTP>
                                <FieldError message={errors.code} />
                            </div>
                        )}

                        <AuthSubmit processing={processing}>
                            {t('auth.otp.submit')}
                        </AuthSubmit>

                        <button
                            type="button"
                            className="mx-auto min-h-11 cursor-pointer text-sm font-semibold text-clay-dark underline decoration-clay/40 underline-offset-4 hover:decoration-current"
                            onClick={() => {
                                setRecovery(!recovery);
                                clearErrors();
                                setCode('');
                            }}
                        >
                            {t(
                                recovery
                                    ? 'auth.recovery.useCode'
                                    : 'auth.otp.useRecovery',
                            )}
                        </button>
                    </>
                )}
            </Form>
        </>
    );
}
