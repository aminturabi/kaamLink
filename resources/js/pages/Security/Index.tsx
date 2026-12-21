import { Head, router, useForm } from '@inertiajs/react';
import type { FormEvent } from 'react';
import { useState } from 'react';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { useTranslation } from '@/hooks/useTranslation';
import { AppLayout } from '@/layouts/AppLayout';

/**
 * Phase 11 — account security settings.
 *
 * Password changes and two-factor authentication run through Fortify's
 * own endpoints. This page only renders state: it never sees a secret
 * or a code except the one the user types into the confirm form.
 */
export default function SecurityIndex({
    twoFactorEnabled,
    twoFactorConfirmed,
}: {
    twoFactorEnabled: boolean;
    twoFactorConfirmed: boolean;
}) {
    const { t, brand } = useTranslation();
    const [recoveryCodes, setRecoveryCodes] = useState<string[] | null>(null);
    const [codesError, setCodesError] = useState('');

    const passwordForm = useForm({
        current_password: '',
        password: '',
        password_confirmation: '',
    });

    const confirmForm = useForm({ code: '' });

    const submitPassword = (e: FormEvent) => {
        e.preventDefault();
        passwordForm.put('/user/password', {
            // Fortify validates the password change into the
            // 'updatePassword' error bag; without this, Inertia would
            // not surface the errors on this form.
            errorBag: 'updatePassword',
            preserveScroll: true,
            onSuccess: () => passwordForm.reset(),
        });
    };

    const submitConfirm = (e: FormEvent) => {
        e.preventDefault();
        confirmForm.post('/user/confirmed-two-factor-authentication', {
            // Fortify validates the confirm code into the
            // 'confirmTwoFactorAuthentication' error bag.
            errorBag: 'confirmTwoFactorAuthentication',
            preserveScroll: true,
        });
    };

    const fetchRecoveryCodes = () => {
        setCodesError('');
        fetch('/user/two-factor-recovery-codes', { headers: { Accept: 'application/json' } })
            .then((r) => {
                if (!r.ok) {
                    throw new Error('load-failed');
                }
                return r.json() as Promise<string[]>;
            })
            .then((codes) => setRecoveryCodes(codes))
            .catch(() => setCodesError(t('security.recovery_codes_error', 'Could not load recovery codes.')));
    };

    return (
        <AppLayout>
            <Head title={`${t('security.title')} — ${brand.name}`} />

            <div className="mx-auto max-w-3xl space-y-6 px-4 py-8 sm:px-6">
                <div className="text-start">
                    <h1 className="text-2xl font-bold text-[#142B45]">{t('security.title')}</h1>
                    <p className="mt-1 text-sm text-[#64748B]">{t('security.subtitle')}</p>
                </div>

                <Card>
                    <CardHeader>
                        <CardTitle>{t('security.password_title')}</CardTitle>
                    </CardHeader>
                    <CardContent>
                        <form onSubmit={submitPassword} className="space-y-4">
                            <div className="space-y-1.5">
                                <Label htmlFor="current_password">{t('security.current_password')}</Label>
                                <Input
                                    id="current_password"
                                    type="password"
                                    required
                                    autoComplete="current-password"
                                    value={passwordForm.data.current_password}
                                    onChange={(e) => passwordForm.setData('current_password', e.target.value)}
                                />
                                {passwordForm.errors.current_password && (
                                    <p className="text-xs text-red-600">{passwordForm.errors.current_password}</p>
                                )}
                            </div>
                            <div className="space-y-1.5">
                                <Label htmlFor="password">{t('security.new_password')}</Label>
                                <Input
                                    id="password"
                                    type="password"
                                    required
                                    autoComplete="new-password"
                                    value={passwordForm.data.password}
                                    onChange={(e) => passwordForm.setData('password', e.target.value)}
                                />
                                {passwordForm.errors.password && (
                                    <p className="text-xs text-red-600">{passwordForm.errors.password}</p>
                                )}
                            </div>
                            <div className="space-y-1.5">
                                <Label htmlFor="password_confirmation">{t('security.confirm_password')}</Label>
                                <Input
                                    id="password_confirmation"
                                    type="password"
                                    required
                                    autoComplete="new-password"
                                    value={passwordForm.data.password_confirmation}
                                    onChange={(e) => passwordForm.setData('password_confirmation', e.target.value)}
                                />
                            </div>
                            <Button type="submit" variant="teal" disabled={passwordForm.processing}>
                                {t('security.change_password')}
                            </Button>
                        </form>
                    </CardContent>
                </Card>

                <Card>
                    <CardHeader>
                        <CardTitle>{t('security.two_factor_title')}</CardTitle>
                        <CardDescription>{t('security.two_factor_description')}</CardDescription>
                    </CardHeader>
                    <CardContent className="space-y-4">
                        <p className="text-sm text-[#64748B]">
                            {twoFactorConfirmed
                                ? t('security.two_factor_confirmed')
                                : twoFactorEnabled
                                  ? t('security.two_factor_enabled')
                                  : t('security.two_factor_not_enabled')}
                        </p>

                        {!twoFactorEnabled && (
                            <Button
                                type="button"
                                variant="teal"
                                onClick={() => router.post('/user/two-factor-authentication')}
                            >
                                {t('security.two_factor_enable')}
                            </Button>
                        )}

                        {twoFactorEnabled && !twoFactorConfirmed && (
                            <div className="space-y-4">
                                <p className="text-sm font-medium text-[#142B45]">
                                    {t('security.two_factor_confirm_title')}
                                </p>
                                <p className="text-sm text-[#64748B]">{t('security.two_factor_confirm_body')}</p>
                                <img
                                    src="/user/two-factor-qr-code"
                                    alt={t('security.two_factor_confirm_title')}
                                    className="h-48 w-48 rounded-lg border border-[#64748B]/20 bg-white p-2"
                                />
                                <form onSubmit={submitConfirm} className="space-y-4">
                                    <div className="space-y-1.5">
                                        <Label htmlFor="code">{t('security.two_factor_code')}</Label>
                                        <Input
                                            id="code"
                                            type="text"
                                            required
                                            inputMode="numeric"
                                            autoComplete="one-time-code"
                                            value={confirmForm.data.code}
                                            onChange={(e) => confirmForm.setData('code', e.target.value)}
                                        />
                                        {confirmForm.errors.code && (
                                            <p className="text-xs text-red-600">{confirmForm.errors.code}</p>
                                        )}
                                    </div>
                                    <Button type="submit" variant="teal" disabled={confirmForm.processing}>
                                        {t('security.two_factor_confirm')}
                                    </Button>
                                </form>
                            </div>
                        )}

                        {twoFactorConfirmed && (
                            <div className="space-y-4">
                                <div>
                                    <p className="text-sm font-medium text-[#142B45]">
                                        {t('security.recovery_codes_title')}
                                    </p>
                                    <p className="mt-1 text-sm text-[#64748B]">{t('security.recovery_codes_body')}</p>
                                </div>
                                <div className="flex flex-wrap gap-2">
                                    <Button type="button" variant="outline" onClick={fetchRecoveryCodes}>
                                        {t('security.recovery_codes_show')}
                                    </Button>
                                    <Button
                                        type="button"
                                        variant="outline"
                                        onClick={() => {
                                            router.post('/user/two-factor-recovery-codes', {}, {
                                                preserveScroll: true,
                                                onSuccess: () => fetchRecoveryCodes(),
                                            });
                                        }}
                                    >
                                        {t('security.recovery_codes_regenerate')}
                                    </Button>
                                </div>
                                {codesError && <p className="text-xs text-red-600">{codesError}</p>}
                                {recoveryCodes && (
                                    <div>
                                        <ul className="space-y-1 rounded-lg bg-[#EAF3F8] p-3 font-mono text-sm text-[#142B45]">
                                            {recoveryCodes.map((code) => (
                                                <li key={code}>{code}</li>
                                            ))}
                                        </ul>
                                        <p className="mt-2 text-xs text-[#64748B]">
                                            {t('security.recovery_codes_note')}
                                        </p>
                                    </div>
                                )}
                                <div>
                                    <Button
                                        type="button"
                                        variant="outline"
                                        onClick={() => router.delete('/user/two-factor-authentication')}
                                    >
                                        {t('security.two_factor_disable')}
                                    </Button>
                                </div>
                            </div>
                        )}
                    </CardContent>
                </Card>
            </div>
        </AppLayout>
    );
}
