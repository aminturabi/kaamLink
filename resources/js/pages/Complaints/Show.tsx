import { Head, Link } from '@inertiajs/react';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { useTranslation } from '@/hooks/useTranslation';
import { AppLayout } from '@/layouts/AppLayout';
import type { ComplaintItem } from '@/types';

export default function ComplaintsShow({ complaint }: { complaint: ComplaintItem }) {
    const { t, brand } = useTranslation();

    return (
        <AppLayout>
            <Head title={`${complaint.booking_number} — ${brand.name}`} />

            <div className="mx-auto max-w-3xl space-y-6 px-4 py-10 sm:px-6 lg:px-8">
                <h1 className="text-2xl font-bold">
                    {complaint.booking_number} · {t(`complaints.${complaint.status}`, complaint.status)}
                </h1>

                <Card>
                    <CardHeader>
                        <CardTitle>{t(`complaints.categories.${complaint.category}`, complaint.category)}</CardTitle>
                    </CardHeader>
                    <CardContent className="space-y-3 text-sm">
                        <p>
                            <span className="font-semibold">{t('complaints.description')}: </span>
                            {complaint.description}
                        </p>
                        <p>
                            <span className="font-semibold">{t('complaints.status')}: </span>
                            {t(`complaints.${complaint.status}`, complaint.status)}
                        </p>
                        {complaint.admin_notes && (
                            <p>
                                <span className="font-semibold">{t('complaints.admin_notes')}: </span>
                                {complaint.admin_notes}
                            </p>
                        )}
                        {complaint.resolved_at && <p className="text-xs text-[#64748B]">{complaint.resolved_at}</p>}
                        <p className="text-xs text-[#64748B]">{complaint.created_at}</p>
                    </CardContent>
                </Card>

                <Button asChild variant="outline">
                    <Link href="/complaints">{t('common.back')}</Link>
                </Button>
            </div>
        </AppLayout>
    );
}
