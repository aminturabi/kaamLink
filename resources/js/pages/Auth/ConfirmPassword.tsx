import { Head, useForm } from '@inertiajs/react';
import type { FormEvent } from 'react';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { useTranslation } from '@/hooks/useTranslation';
import { AppLayout } from '@/layouts/AppLayout';

/** Phase 11 — Fortify password confirmation, rendered inside the app. */
export default function ConfirmPassword() {
    const { t, brand } = useTranslation();
    const { data, setData, post, processing, errors } = useForm({ password: '' });

    const submit = (e: FormEvent) => {
        e.preventDefault();
        post('/user/confirm-password');
    };

    return (
        <AppLayout>
            <Head title={`${t('security.confirm_password_title')} — ${brand.name}`} />

            <div className="mx-auto flex max-w-md flex-col justify-center px-4 py-12 sm:px-6">
                <Card>
                    <CardHeader>
                        <CardTitle className="text-2xl font-bold">
                            {t('security.confirm_password_title')}
                        </CardTitle>
                        <CardDescription>{t('security.confirm_password_body')}</CardDescription>
                    </CardHeader>
                    <CardContent>
                        <form onSubmit={submit} className="space-y-4">
                            <div className="space-y-1.5">
                                <Label htmlFor="password">{t('auth.password')}</Label>
                                <Input
                                    id="password"
                                    type="password"
                                    required
                                    autoComplete="current-password"
                                    value={data.password}
                                    onChange={(e) => setData('password', e.target.value)}
                                />
                                {errors.password && <p className="text-xs text-red-600">{errors.password}</p>}
                            </div>
                            <Button type="submit" variant="teal" className="w-full" disabled={processing}>
                                {t('security.confirm')}
                            </Button>
                        </form>
                    </CardContent>
                </Card>
            </div>
        </AppLayout>
    );
}
