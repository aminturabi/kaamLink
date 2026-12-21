import { Head, Link } from '@inertiajs/react';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Pagination } from '@/components/Pagination';
import { useTranslation } from '@/hooks/useTranslation';
import { AppLayout } from '@/layouts/AppLayout';
import type { ComplaintItem, Paginated } from '@/types';

export default function ComplaintsIndex({ complaints }: { complaints: Paginated<ComplaintItem> }) {
    const { t, brand } = useTranslation();

    return (
        <AppLayout>
            <Head title={`${t('complaints.my_complaints')} — ${brand.name}`} />

            <div className="mx-auto max-w-3xl space-y-6 px-4 py-10 sm:px-6 lg:px-8">
                <h1 className="text-2xl font-bold">{t('complaints.my_complaints')}</h1>

                {complaints.data.length === 0 ? (
                    <Card>
                        <CardContent className="pt-6 text-sm text-[#64748B]">{t('complaints.empty')}</CardContent>
                    </Card>
                ) : (
                    <Card>
                        <CardHeader>
                            <CardTitle>{t('complaints.title')}</CardTitle>
                        </CardHeader>
                        <CardContent>
                            <ul className="space-y-3 text-sm">
                                {complaints.data.map((complaint) => (
                                    <li key={complaint.id} className="flex flex-wrap justify-between gap-2 border-b border-[#64748B]/10 pb-3">
                                        <Link href={`/complaints/${complaint.id}`} className="text-[#16A6A1] hover:underline">
                                            {complaint.booking_number} · {t(`complaints.categories.${complaint.category}`, complaint.category)} ·{' '}
                                            {t(`complaints.${complaint.status}`, complaint.status)}
                                        </Link>
                                        <span className="text-xs text-[#64748B]">{complaint.created_at}</span>
                                    </li>
                                ))}
                            </ul>
                            <Pagination links={complaints.links} />
                        </CardContent>
                    </Card>
                )}
            </div>
        </AppLayout>
    );
}
