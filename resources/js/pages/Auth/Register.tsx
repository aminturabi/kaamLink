import { Head, Link, useForm } from '@inertiajs/react';
import type { FormEvent } from 'react';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { useTranslation } from '@/hooks/useTranslation';
import { AppLayout } from '@/layouts/AppLayout';

export default function Register() {
    const { t, brand } = useTranslation();
    const { data, setData, post, processing, errors } = useForm({
        name: '',
        email: '',
        password: '',
        password_confirmation: '',
        role: 'customer',
    });

    const submit = (e: FormEvent) => {
        e.preventDefault();
        post('/register');
    };

    return (
        <AppLayout>
            <Head title={`${t('auth.register_title')} — ${brand.name}`} />

            <div className="mx-auto flex max-w-md flex-col justify-center px-4 py-12 sm:px-6">
                <Card>
                    <CardHeader>
                        <CardTitle className="text-2xl font-bold">{t('auth.register_title')}</CardTitle>
                        <CardDescription>{t('auth.register_subtitle')}</CardDescription>
                    </CardHeader>
                    <CardContent>
                        <form onSubmit={submit} className="space-y-4">
                            <div className="space-y-1.5">
                                <Label htmlFor="name">{t('auth.name')}</Label>
                                <Input
                                    id="name"
                                    type="text"
                                    required
                                    autoComplete="name"
                                    value={data.name}
                                    onChange={(e) => setData('name', e.target.value)}
                                />
                                {errors.name && <p className="text-xs text-red-600">{errors.name}</p>}
                            </div>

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
                                <Label htmlFor="role">{t('auth.role', 'Account Type')}</Label>
                                <select
                                    id="role"
                                    value={data.role}
                                    onChange={(e) => setData('role', e.target.value)}
                                    className="h-10 w-full rounded-lg border border-[#64748B]/30 bg-white px-3 text-sm text-[#142B45]"
                                >
                                    <option value="customer">{t('auth.role_customer', 'Customer - I need services')}</option>
                                    <option value="worker">{t('auth.role_worker', 'Worker - I offer services')}</option>
                                </select>
                                {errors.role && <p className="text-xs text-red-600">{errors.role}</p>}
                            </div>

                            <div className="space-y-1.5">
                                <Label htmlFor="password">{t('auth.password')}</Label>
                                <Input
                                    id="password"
                                    type="password"
                                    required
                                    autoComplete="new-password"
                                    value={data.password}
                                    onChange={(e) => setData('password', e.target.value)}
                                />
                                {errors.password && <p className="text-xs text-red-600">{errors.password}</p>}
                            </div>

                            <div className="space-y-1.5">
                                <Label htmlFor="password_confirmation">{t('auth.password_confirm')}</Label>
                                <Input
                                    id="password_confirmation"
                                    type="password"
                                    required
                                    autoComplete="new-password"
                                    value={data.password_confirmation}
                                    onChange={(e) => setData('password_confirmation', e.target.value)}
                                />
                            </div>

                            <Button type="submit" variant="teal" className="w-full" disabled={processing}>
                                {t('auth.submit_register')}
                            </Button>
                        </form>

                        <p className="mt-6 text-center text-sm text-[#64748B]">
                            {t('auth.have_account')}{' '}
                            <Link href="/login" className="font-semibold text-[#16A6A1] hover:underline">
                                {t('nav.login')}
                            </Link>
                        </p>
                    </CardContent>
                </Card>
            </div>
        </AppLayout>
    );
}
