import { router } from '@inertiajs/react';
import type { FormEvent } from 'react';
import { useState } from 'react';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { useTranslation } from '@/hooks/useTranslation';
import type { BookingFinance } from '@/types';

/**
 * Phase 8 — Commission & Financial Settlements.
 *
 * Shows the money side of one booking. The commission split is only
 * ever passed in for the assigned worker and admins — the customer
 * receives a finance object with payments only, so the split can
 * never leak to them through this component.
 */
interface Props {
    finance: BookingFinance | null;
    bookingId: number;
    isCompleted: boolean;
    canRecordPayment: boolean;
}

function money(value: string | number | null | undefined): string {
    if (value === null || value === undefined) return '—';
    return `Rs ${Number(value).toLocaleString('en-PK', { maximumFractionDigits: 2 })}`;
}

export function FinanceCard({ finance, bookingId, isCompleted, canRecordPayment }: Props) {
    const { t } = useTranslation();
    const [amount, setAmount] = useState('');
    const [reference, setReference] = useState('');

    if (!finance) return null;

    const submitPayment = (e: FormEvent) => {
        e.preventDefault();
        router.post(
            `/bookings/${bookingId}/payments`,
            { amount: Number(amount), reference: reference || undefined },
            {
                onSuccess: () => {
                    setAmount('');
                    setReference('');
                },
            },
        );
    };

    return (
        <Card>
            <CardHeader>
                <CardTitle>{t('finance.title')}</CardTitle>
            </CardHeader>
            <CardContent className="space-y-4 text-sm">
                {finance.commission ? (
                    <dl className="space-y-1">
                        <div className="flex justify-between gap-2">
                            <dt>{t('finance.gross')}</dt>
                            <dd className="font-medium">{money(finance.commission.gross_amount)}</dd>
                        </div>
                        <div className="flex justify-between gap-2">
                            <dt>
                                {t('finance.commission')} ({finance.commission.commission_rate}%)
                            </dt>
                            <dd className="font-medium">{money(finance.commission.commission_amount)}</dd>
                        </div>
                        <div className="flex justify-between gap-2">
                            <dt>{t('finance.worker_earnings')}</dt>
                            <dd className="font-medium">{money(finance.commission.worker_amount)}</dd>
                        </div>
                        <div className="flex justify-between gap-2">
                            <dt>{t('finance.owed')}</dt>
                            <dd className="font-medium">{money(finance.commission.outstanding_amount)}</dd>
                        </div>
                    </dl>
                ) : (
                    <p className="text-[#64748B]">{t('bookings.no_commission')}</p>
                )}

                {finance.reversal && (
                    <p className="rounded-lg bg-[#EAF3F8] px-3 py-2 text-xs">
                        {t('bookings.cancelled')} — {t('finance.commission')}: {money(finance.reversal.commission_amount)}
                    </p>
                )}

                <div>
                    <h3 className="mb-2 font-medium">{t('payments.title')}</h3>
                    {finance.payments.length === 0 ? (
                        <p className="text-[#64748B]">{t('payments.empty')}</p>
                    ) : (
                        <ul className="space-y-2">
                            {finance.payments.map((p) => (
                                <li key={p.id} className="flex flex-wrap justify-between gap-2 border-b border-[#64748B]/10 pb-2">
                                    <span>
                                        {money(p.amount)} · {p.method}
                                        {p.reference ? ` · ${p.reference}` : ''}
                                        {p.recorded_by_name ? ` (${p.recorded_by_name})` : ''}
                                    </span>
                                    <span className="text-xs text-[#64748B]">{p.received_at}</span>
                                </li>
                            ))}
                        </ul>
                    )}
                </div>

                {canRecordPayment && isCompleted && (
                    <form onSubmit={submitPayment} className="space-y-3 border-t border-[#64748B]/10 pt-4">
                        <div className="space-y-2">
                            <Label htmlFor={`payment-amount-${bookingId}`}>{t('payments.record')}</Label>
                            <Input
                                id={`payment-amount-${bookingId}`}
                                type="number"
                                min="0.01"
                                step="0.01"
                                value={amount}
                                onChange={(e) => setAmount(e.target.value)}
                                placeholder={t('payments.amount')}
                                required
                            />
                        </div>
                        <div className="space-y-2">
                            <Label htmlFor={`payment-reference-${bookingId}`}>{t('payments.reference')}</Label>
                            <Input
                                id={`payment-reference-${bookingId}`}
                                value={reference}
                                onChange={(e) => setReference(e.target.value)}
                                maxLength={120}
                            />
                        </div>
                        <Button type="submit">{t('payments.record')}</Button>
                    </form>
                )}
            </CardContent>
        </Card>
    );
}
