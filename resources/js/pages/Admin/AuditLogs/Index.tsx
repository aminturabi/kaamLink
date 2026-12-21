import { Head, router } from '@inertiajs/react';
import type { FormEvent } from 'react';
import { useState } from 'react';
import { Pagination } from '@/components/Pagination';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { useTranslation } from '@/hooks/useTranslation';
import { AdminLayout } from '@/layouts/AdminLayout';
import type { Paginated } from '@/types';

interface AuditRow {
    id: number;
    action: string;
    entity_type: string;
    entity_id: number | null;
    actor_name: string | null;
    before_changes: Record<string, unknown> | null;
    after_changes: Record<string, unknown> | null;
    metadata: Record<string, unknown> | null;
    created_at: string | null;
}

export default function AuditLogsIndex({
    logs,
    filters,
}: {
    logs: Paginated<AuditRow>;
    filters: { action: string; entity_type: string; actor: string; from: string; to: string };
}) {
    const { t, brand } = useTranslation();
    const [action, setAction] = useState(filters.action);
    const [entityType, setEntityType] = useState(filters.entity_type);
    const [actor, setActor] = useState(filters.actor);
    const [from, setFrom] = useState(filters.from);
    const [to, setTo] = useState(filters.to);

    const applyFilters = (e: FormEvent) => {
        e.preventDefault();
        router.get(
            '/admin/audit-logs',
            {
                action: action || undefined,
                entity_type: entityType || undefined,
                actor: actor || undefined,
                from: from || undefined,
                to: to || undefined,
            },
            { preserveState: true, replace: true },
        );
    };

    // Phase 9 — plain-language summary of what changed: one line per
    // changed field ("status: active → suspended"). Falls back to the
    // raw JSON when a log carries no before/after snapshot.
    const describeChanges = (log: AuditRow): string[] => {
        const before = log.before_changes ?? {};
        const after = log.after_changes ?? {};
        const keys = Array.from(new Set([...Object.keys(before), ...Object.keys(after)]));
        const lines = keys
            .filter((key) => JSON.stringify(before[key]) !== JSON.stringify(after[key]))
            .map((key) => {
                const fmt = (value: unknown) =>
                    value === undefined || value === null
                        ? '-'
                        : Array.isArray(value)
                          ? value.join(', ')
                          : String(value);
                return `${key}: ${fmt(before[key])} → ${fmt(after[key])}`;
            });
        return lines.length > 0 ? lines : ['-'];
    };

    return (
        <AdminLayout>
            <Head title={`${t('admin.audit.title')} — ${brand.name}`} />

            <div className="space-y-6">
                <div className="text-start">
                    <h1 className="text-2xl font-bold text-[#142B45]">{t('admin.audit.title')}</h1>
                    <p className="mt-1 text-sm text-[#64748B]">{t('admin.audit.subtitle')}</p>
                </div>

                <Card>
                    <CardContent className="pt-6">
                        <form onSubmit={applyFilters} className="grid gap-3 sm:grid-cols-3">
                            <Input
                                placeholder={t('admin.audit.action')}
                                value={action}
                                onChange={(e) => setAction(e.target.value)}
                            />
                            <Input
                                placeholder={t('admin.audit.entity')}
                                value={entityType}
                                onChange={(e) => setEntityType(e.target.value)}
                            />
                            <Input
                                placeholder={t('admin.audit.actor_search')}
                                value={actor}
                                onChange={(e) => setActor(e.target.value)}
                            />
                            <Input
                                type="date"
                                value={from}
                                onChange={(e) => setFrom(e.target.value)}
                                aria-label={t('admin.audit.from')}
                            />
                            <Input
                                type="date"
                                value={to}
                                onChange={(e) => setTo(e.target.value)}
                                aria-label={t('admin.audit.to')}
                            />
                            <div className="flex gap-2">
                                <Button type="submit" className="flex-1">
                                    {t('admin.common.filter')}
                                </Button>
                                <Button
                                    type="button"
                                    variant="outline"
                                    onClick={() => {
                                        setAction('');
                                        setEntityType('');
                                        setActor('');
                                        setFrom('');
                                        setTo('');
                                        router.get('/admin/audit-logs');
                                    }}
                                >
                                    {t('admin.common.reset')}
                                </Button>
                            </div>
                        </form>
                    </CardContent>
                </Card>

                <Card>
                    <CardContent className="overflow-x-auto pt-6">
                        {logs.data.length === 0 ? (
                            <p className="py-8 text-center text-sm text-[#64748B]">{t('admin.common.empty')}</p>
                        ) : (
                            <table className="w-full text-start text-sm">
                                <thead>
                                    <tr className="border-b border-[#64748B]/20 text-xs uppercase text-[#64748B]">
                                        <th className="pb-3 text-start">{t('admin.audit.action')}</th>
                                        <th className="pb-3 text-start">{t('admin.audit.entity')}</th>
                                        <th className="pb-3 text-start">{t('admin.audit.actor')}</th>
                                        <th className="pb-3 text-start">{t('admin.audit.changes')}</th>
                                        <th className="pb-3 text-start">{t('admin.audit.timestamp')}</th>
                                    </tr>
                                </thead>
                                <tbody className="divide-y divide-[#64748B]/15">
                                    {logs.data.map((log) => (
                                        <tr key={log.id} className="align-top hover:bg-[#EAF3F8]/40">
                                            <td className="py-3">
                                                <Badge variant="ice">{log.action}</Badge>
                                            </td>
                                            <td className="py-3 text-xs text-[#142B45]">
                                                {log.entity_type} #{log.entity_id ?? '-'}
                                            </td>
                                            <td className="py-3 text-xs text-[#64748B]">
                                                {log.actor_name ?? t('admin.audit.system')}
                                            </td>
                                            <td className="py-3 text-xs text-[#64748B]">
                                                <ul className="max-w-xs space-y-0.5">
                                                    {describeChanges(log).map((line) => (
                                                        <li key={line}>{line}</li>
                                                    ))}
                                                </ul>
                                            </td>
                                            <td className="py-3 text-xs text-[#64748B]">
                                                {log.created_at ? new Date(log.created_at).toLocaleString() : '-'}
                                            </td>
                                        </tr>
                                    ))}
                                </tbody>
                            </table>
                        )}
                        <Pagination links={logs.links} />
                    </CardContent>
                </Card>
            </div>
        </AdminLayout>
    );
}
