import { Head, usePage } from '@inertiajs/react';
import { Badge } from '@/components/ui/badge';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { useTranslation } from '@/hooks/useTranslation';
import { AppLayout } from '@/layouts/AppLayout';
import type { SharedPageProps } from '@/types';

export default function Dashboard() {
    const { auth } = usePage<SharedPageProps>().props;
    const { t, brand } = useTranslation();

    return (
        <AppLayout>
            <Head title={`${t('dashboard.title')} — ${brand.name}`} />

            <div className="mx-auto max-w-7xl px-4 py-10 sm:px-6 lg:px-8">
                <Card>
                    <CardHeader>
                        <CardTitle className="text-2xl font-bold">{t('dashboard.welcome')}</CardTitle>
                    </CardHeader>
                    <CardContent>
                        <p className="text-start text-sm text-[#64748B]">
                            {auth.user?.name} ({auth.user?.email})
                        </p>
                        <div className="mt-4 flex flex-wrap items-center gap-2">
                            <span className="text-xs font-semibold text-[#142B45]">{t('dashboard.roles')}:</span>
                            {(auth.user?.roles ?? []).map((role) => (
                                <Badge key={role} variant="ice">
                                    {role}
                                </Badge>
                            ))}
                        </div>
                    </CardContent>
                </Card>
            </div>
        </AppLayout>
    );
}
