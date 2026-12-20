import { Head, Link } from '@inertiajs/react';
import { Pagination } from '@/components/Pagination';
import { StatusBadge } from '@/components/StatusBadge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { useTranslation } from '@/hooks/useTranslation';
import { AppLayout } from '@/layouts/AppLayout';
import type { Paginated, ServiceRequestItem } from '@/types';

interface Props {
    requests: Paginated<ServiceRequestItem>;
}

export default function WorkerRequestsIndex({ requests }: Props) {
    const { t, brand } = useTranslation();

    return (
        <AppLayout>
            <Head title={`${t('requests.incoming')} — ${brand.name}`} />

            <div className="mx-auto max-w-7xl space-y-8 px-4 py-10 sm:px-6 lg:px-8">
                <h1 className="text-2xl font-bold">{t('requests.incoming')}</h1>

                <Card>
                    <CardHeader>
                        <CardTitle>{t('requests.title')}</CardTitle>
                    </CardHeader>
                    <CardContent>
                        {requests.data.length === 0 ? (
                            <p className="text-sm text-[#64748B]">{t('requests.incoming_empty')}</p>
                        ) : (
                            <ul className="divide-y divide-[#64748B]/15">
                                {requests.data.map((r) => (
                                    <li key={r.id} className="flex flex-wrap items-center justify-between gap-3 py-3">
                                        <div>
                                            <p className="font-semibold">{r.title}</p>
                                            <p className="text-xs text-[#64748B]">
                                                {r.request_number} · {r.occupation?.name} · {r.location?.name}
                                                {r.preferred_date ? ` · ${r.preferred_date}` : ''}
                                            </p>
                                        </div>
                                        <div className="flex items-center gap-3">
                                            <StatusBadge status={r.status} kind="request" />
                                            <Button asChild variant="outline" size="sm">
                                                <Link href={`/worker/requests/${r.id}`}>{t('common.view')}</Link>
                                            </Button>
                                        </div>
                                    </li>
                                ))}
                            </ul>
                        )}
                        <Pagination links={requests.links} />
                    </CardContent>
                </Card>
            </div>
        </AppLayout>
    );
}
