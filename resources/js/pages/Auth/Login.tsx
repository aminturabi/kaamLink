import { Head, Link, useForm } from '@inertiajs/react';
import type { FormEvent } from 'react';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { useTranslation } from '@/hooks/useTranslation';
import { AppLayout } from '@/layouts/AppLayout';

export default function Login() {
    const { t, brand } = useTranslation();
    const { data, setData, post, processing, errors } = useForm({
        email: '',
        password: '',
        remember: false,
    });

    const submit = (e: FormEvent) => {
        e.preventDefault();
        post('/login');
    };

    return (
        <AppLayout>
            <Head title={`${t('auth.login_title')} — ${brand.name}`} />

            <div className="mx-auto flex max-w-md flex-col justify-center px-4 py-12 sm:px-6">
                <Card>
                    <CardHeader>
                        <CardTitle className="text-2xl font-bold">{t('auth.login_title')}</CardTitle>
                        <CardDescription>{t('auth.login_subtitle')}</CardDescription>
                    </CardHeader>
                    <CardContent>
                        <form onSubmit={submit} className="space-y-4">
                            <div className="space-y-1.5">
                                <Label htmlFor="email">{t('auth.email')}</Label>
                                <Input
                                    id="email"
                                    type="email"
                                    required
                                    autoComplete="email"
                                    value={data.email}
                                    onChange={(e) => setData('email', e.target.value)}
                                />
                                {errors.email && <p className="text-xs text-red-600">{errors.email}</p>}
                            </div>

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

                            <label className="flex items-center gap-2 text-sm text-[#64748B]">
                                <input
                                    type="checkbox"
                                    checked={data.remember}
                                    onChange={(e) => setData('remember', e.target.checked)}
                                    className="h-4 w-4 rounded border-[#64748B]/40 text-[#16A6A1] focus:ring-[#16A6A1]"
                                />
                                {t('auth.remember')}
                            </label>

                            <Button type="submit" variant="teal" className="w-full" disabled={processing}>
                                {t('auth.submit_login')}
                            </Button>
                        </form>

                        <p className="mt-6 text-center text-sm text-[#64748B]">
                            {t('auth.no_account')}{' '}
                            <Link href="/register" className="font-semibold text-[#16A6A1] hover:underline">
                                {t('nav.register')}
                            </Link>
                        </p>
                    </CardContent>
                </Card>
            </div>
        </AppLayout>
    );
}
