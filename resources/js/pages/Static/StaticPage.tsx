import { Head } from '@inertiajs/react';
import type { ReactNode } from 'react';
import { Card, CardContent } from '@/components/ui/card';
import { useTranslation } from '@/hooks/useTranslation';
import { AppLayout } from '@/layouts/AppLayout';

export function StaticPage({ titleKey, titleFallback, children }: { titleKey: string; titleFallback: string; children: ReactNode }) {
    const { t, brand } = useTranslation();
    const title = t(titleKey, titleFallback);

    return (
        <AppLayout>
            <Head title={`${title} — ${brand.name}`} />
            <div className="mx-auto max-w-3xl px-4 py-10 sm:px-6 lg:px-8">
                <h1 className="text-2xl font-bold text-[#142B45]">{title}</h1>
                <Card className="mt-6">
                    <CardContent className="space-y-4 pt-6 text-sm leading-relaxed text-[#64748B]">
                        {children}
                    </CardContent>
                </Card>
            </div>
        </AppLayout>
    );
}
