import { Head, Link } from '@inertiajs/react';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Pagination } from '@/components/Pagination';
import { useTranslation } from '@/hooks/useTranslation';
import { AppLayout } from '@/layouts/AppLayout';
import type { CommissionEntryItem, FinanceSummary, Paginated, SettlementListItem } from '@/types';

interface Props {
    summary: FinanceSummary;
    transactions: Paginated<CommissionEntryItem>;
    settlements: Paginated<SettlementListItem>;
}

function money(value: number | string): string {
    return `Rs ${Number(value).toLocaleString('en-PK', { maximumFractionDigits: 2 })}`;
}

export default function WorkerEarningsIndex({ summary, transactions, settlements }: Props) {
    const { t, brand } = useTranslation();

    return (
        <AppLayout>
            <Head title={`${t('earnings.title')} — ${brand.name}`} />

            <div className="mx-auto max-w-5xl space-y-6 px-4 py-10 sm:px-6 lg:px-8">
                <h1 className="text-2xl font-bold">{t('earnings.title')}</h1>
                <p className="text-sm text-[#64748B]">{t('earnings.subtitle')}</p>

                <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                    <Card>
                        <CardContent className="pt-6">
                            <p className="text-xs text-[#64748B]">{t('earnings.gross')}</p>
                            <p className="text-xl font-bold">{money(summary.gross_amount)}</p>
                        </CardContent>
                    </Card>
                    <Card>
                        <CardContent className="pt-6">
                            <p className="text-xs text-[#64748B]">{t('earnings.commission')}</p>
                            <p className="text-xl font-bold">{money(summary.commission_amount)}</p>
                        </CardContent>
                    </Card>
                    <Card>
                        <CardContent className="pt-6">
                            <p className="text-xs text-[#64748B]">{t('earnings.net')}</p>
                            <p className="text-xl font-bold">{money(summary.worker_amount)}</p>
                        </CardContent>
                    </Card>
                    <Card>
                        <CardContent className="pt-6">
                            <p className="text-xs text-[#64748B]">{t('earnings.owed')}</p>
                            <p className="text-xl font-bold">{money(summary.commission_owed)}</p>
                            <p className="text-xs text-[#64748B]">
                                {t('earnings.collected')}: {money(summary.commission_collected)}
                            </p>
                        </CardContent>
                    </Card>
                </div>

                <Card>
                    <CardHeader>
                        <CardTitle>{t('earnings.transactions')}</CardTitle>
                    </CardHeader>
                    <CardContent>
                        {transactions.data.length === 0 ? (
                            <p className="text-sm text-[#64748B]">{t('earnings.empty')}</p>
                        ) : (
                            <>
                                <ul className="space-y-2 text-sm">
                                    {transactions.data.map((entry) => (
                                        <li key={entry.id} className="flex flex-wrap justify-between gap-2 border-b border-[#64748B]/10 pb-2">
                                            <span>
                                                {entry.booking_number} · {t(`finance.${entry.entry_type}`, entry.entry_type)} · {entry.commission_rate}%
                                            </span>
                                            <span className="font-medium">
                                                {money(entry.gross_amount)} / {money(entry.commission_amount)}
                                            </span>
                                        </li>
                                    ))}
                                </ul>
                                <Pagination links={transactions.links} />
                            </>
                        )}
                    </CardContent>
                </Card>

                <Card>
                    <CardHeader>
                        <CardTitle>{t('earnings.settlements')}</CardTitle>
                    </CardHeader>
                    <CardContent>
                        {settlements.data.length === 0 ? (
                            <p className="text-sm text-[#64748B]">{t('settlements.empty')}</p>
                        ) : (
                            <ul className="space-y-2 text-sm">
                                {settlements.data.map((s) => (
                                    <li key={s.id} className="flex flex-wrap justify-between gap-2 border-b border-[#64748B]/10 pb-2">
                                        <span>
                                            {s.settlement_number} · {t(`settlements.${s.status}`, s.status)}
                                        </span>
                                        <span className="font-medium">
                                            {money(s.paid_amount)} / {money(s.total_amount)}
                                        </span>
                                    </li>
                                ))}
                            </ul>
                        )}
                        <Button asChild variant="outline" size="sm" className="mt-4">
                            <Link href="/worker/bookings">{t('nav.worker_bookings')}</Link>
                        </Button>
                    </CardContent>
                </Card>
            </div>
        </AppLayout>
    );
}
