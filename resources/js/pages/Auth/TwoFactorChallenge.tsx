import { Head, useForm } from '@inertiajs/react';
import type { FormEvent } from 'react';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { useTranslation } from '@/hooks/useTranslation';
import { AppLayout } from '@/layouts/AppLayout';

/** Phase 11 — Fortify two-factor challenge, rendered inside the app. */
export default function TwoFactorChallenge() {
    const { t, brand } = useTranslation();
    const codeForm = useForm({ code: '' });
    const recoveryForm = useForm({ recovery_code: '' });

    const submitCode = (e: FormEvent) => {
        e.preventDefault();
        codeForm.post('/two-factor-challenge');
    };

    const submitRecovery = (e: FormEvent) => {
        e.preventDefault();
        recoveryForm.post('/two-factor-challenge');
    };

    return (
        <AppLayout>
            <Head title={`${t('security.two_factor_challenge_title')} — ${brand.name}`} />

            <div className="mx-auto flex max-w-md flex-col justify-center px-4 py-12 sm:px-6">
                <Card>
                    <CardHeader>
                        <CardTitle className="text-2xl font-bold">
                            {t('security.two_factor_challenge_title')}
                        </CardTitle>
                        <CardDescription>{t('security.two_factor_challenge_body')}</CardDescription>
                    </CardHeader>
                    <CardContent className="space-y-6">
                        <form onSubmit={submitCode} className="space-y-4">
                            <div className="space-y-1.5">
                                <Label htmlFor="code">{t('security.two_factor_code')}</Label>
                                <Input
                                    id="code"
                                    type="text"
                                    required
                                    inputMode="numeric"
                                    autoComplete="one-time-code"
                                    value={codeForm.data.code}
                                    onChange={(e) => codeForm.setData('code', e.target.value)}
                                />
                                {codeForm.errors.code && (
                                    <p className="text-xs text-red-600">{codeForm.errors.code}</p>
                                )}
                            </div>
                            <Button type="submit" variant="teal" className="w-full" disabled={codeForm.processing}>
                                {t('security.sign_in')}
                            </Button>
                        </form>

                        <div className="border-t border-[#64748B]/20 pt-6">
                            <p className="mb-4 text-sm font-medium text-[#142B45]">
                                {t('security.two_factor_recovery_title')}
                            </p>
                            <form onSubmit={submitRecovery} className="space-y-4">
                                <div className="space-y-1.5">
                                    <Label htmlFor="recovery_code">{t('security.recovery_code')}</Label>
                                    <Input
                                        id="recovery_code"
                                        type="text"
                                        required
                                        autoComplete="one-time-code"
                                        value={recoveryForm.data.recovery_code}
                                        onChange={(e) => recoveryForm.setData('recovery_code', e.target.value)}
                                    />
                                    {recoveryForm.errors.recovery_code && (
                                        <p className="text-xs text-red-600">{recoveryForm.errors.recovery_code}</p>
                                    )}
                                </div>
                                <Button
                                    type="submit"
                                    variant="outline"
                                    className="w-full"
                                    disabled={recoveryForm.processing}
                                >
                                    {t('security.sign_in')}
                                </Button>
                            </form>
                        </div>
                    </CardContent>
                </Card>
            </div>
        </AppLayout>
    );
}
