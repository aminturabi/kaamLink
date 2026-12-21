import { Head, Link, router } from '@inertiajs/react';
import { useState } from 'react';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { ConfirmDialog } from '@/components/ConfirmDialog';
import { useTranslation } from '@/hooks/useTranslation';
import { AdminLayout } from '@/layouts/AdminLayout';

interface AuditHistoryItem {
    id: number;
    action: string;
    actor_name: string | null;
    before_changes: Record<string, unknown> | null;
    after_changes: Record<string, unknown> | null;
    created_at: string | null;
}

interface AdminUser {
    id: number;
    name: string;
    email: string;
    roles: string[];
    status: string;
    preferred_locale: string;
    email_verified_at: string | null;
    created_at: string | null;
    worker_profile: {
        display_name: string;
        verification_status: string;
        publication_status: string;
        average_rating: string;
        total_completed_jobs: number;
    } | null;
}

export default function UserShow({
    user,
    history,
    isSelf,
    assignableRoles,
}: {
    user: AdminUser;
    history: AuditHistoryItem[];
    isSelf: boolean;
    assignableRoles: string[];
}) {
    const { t, brand } = useTranslation();
    const [confirmSuspend, setConfirmSuspend] = useState(false);
    const [confirmReactivate, setConfirmReactivate] = useState(false);
    const [role, setRole] = useState(user.roles[0] ?? 'customer');

    const suspended = user.status === 'suspended';
    const isSuperAdmin = user.roles.includes('super_admin');

    return (
        <AdminLayout>
            <Head title={`${user.name} — ${brand.name}`} />

            <div className="space-y-6">
                <div className="text-start">
                    <Link href="/admin/users" className="text-xs font-semibold text-[#16A6A1] hover:underline">
                        ← {t('admin.users.title')}
                    </Link>
                    <h1 className="mt-2 text-2xl font-bold text-[#142B45]">{user.name}</h1>
                    <p className="mt-1 text-sm text-[#64748B]">{user.email}</p>
                </div>

                <Card>
                    <CardHeader>
                        <CardTitle>{t('admin.users.title')}</CardTitle>
                    </CardHeader>
                    <CardContent>
                        <dl className="grid gap-3 text-sm sm:grid-cols-2">
                            <div>
                                <dt className="text-xs font-medium text-[#64748B]">{t('admin.users.role')}</dt>
                                <dd className="mt-1 font-medium text-[#142B45]">{user.roles.join(', ') || '-'}</dd>
                            </div>
                            <div>
                                <dt className="text-xs font-medium text-[#64748B]">{t('admin.users.status')}</dt>
                                <dd className="mt-1">
                                    <Badge variant={suspended ? 'default' : 'teal'}>
                                        {suspended ? t('admin.users.suspended') : t('admin.users.active')}
                                    </Badge>
                                </dd>
                            </div>
                            <div>
                                <dt className="text-xs font-medium text-[#64748B]">{t('admin.users.member_since')}</dt>
                                <dd className="mt-1 font-medium text-[#142B45]">{user.created_at ?? '-'}</dd>
                            </div>
                            <div>
                                <dt className="text-xs font-medium text-[#64748B]">{t('auth.email')}</dt>
                                <dd className="mt-1 font-medium text-[#142B45]">
                                    {user.email_verified_at ?? '-'}
                                </dd>
                            </div>
                        </dl>

                        {user.worker_profile && (
                            <div className="mt-6 border-t border-[#64748B]/15 pt-4">
                                <h3 className="text-sm font-semibold text-[#142B45]">{t('admin.users.worker_profile')}</h3>
                                <p className="mt-1 text-sm text-[#64748B]">
                                    {user.worker_profile.display_name} · {user.worker_profile.verification_status} ·{' '}
                                    {user.worker_profile.publication_status} · ★ {user.worker_profile.average_rating} ·{' '}
                                    {user.worker_profile.total_completed_jobs} {t('admin.stats.workers')}
                                </p>
                            </div>
                        )}
                        {!user.worker_profile && (
                            <p className="mt-6 text-sm text-[#64748B]">{t('admin.users.no_worker_profile')}</p>
                        )}
                    </CardContent>
                </Card>

                {!isSelf && (
                    <Card>
                        <CardHeader>
                            <CardTitle>{t('admin.common.actions')}</CardTitle>
                        </CardHeader>
                        <CardContent>
                            <div className="flex flex-wrap items-center gap-3">
                                {suspended ? (
                                    <Button type="button" onClick={() => setConfirmReactivate(true)}>
                                        {t('admin.users.reactivate')}
                                    </Button>
                                ) : (
                                    <Button type="button" onClick={() => setConfirmSuspend(true)}>
                                        {t('admin.users.suspend')}
                                    </Button>
                                )}

                                {!isSuperAdmin && (
                                    <form
                                        className="flex flex-wrap items-center gap-2"
                                        onSubmit={(e) => {
                                            e.preventDefault();
                                            router.patch(`/admin/users/${user.id}/role`, { role });
                                        }}
                                    >
                                        <select
                                            value={role}
                                            onChange={(e) => setRole(e.target.value)}
                                            className="h-10 rounded-lg border border-[#64748B]/30 bg-white px-3 text-sm text-[#142B45]"
                                            aria-label={t('admin.users.change_role')}
                                        >
                                            {assignableRoles.map((r) => (
                                                <option key={r} value={r}>
                                                    {r}
                                                </option>
                                            ))}
                                        </select>
                                        <Button type="submit" variant="outline">
                                            {t('admin.users.change_role')}
                                        </Button>
                                    </form>
                                )}
                            </div>
                            {isSuperAdmin && (
                                <p className="mt-3 text-xs text-[#64748B]">{t('admin.users.super_admin_role_locked')}</p>
                            )}
                        </CardContent>
                    </Card>
                )}
                {isSelf && (
                    <p className="text-sm text-[#64748B]">{t('admin.users.cannot_change_self')}</p>
                )}

                <Card>
                    <CardHeader>
                        <CardTitle>{t('admin.users.recent_admin_actions')}</CardTitle>
                    </CardHeader>
                    <CardContent>
                        {history.length === 0 ? (
                            <p className="text-sm text-[#64748B]">{t('admin.common.empty')}</p>
                        ) : (
                            <div className="divide-y divide-[#64748B]/15">
                                {history.map((item) => (
                                    <div key={item.id} className="flex flex-wrap items-center justify-between gap-2 py-2.5 text-sm">
                                        <div>
                                            <span className="font-semibold text-[#142B45]">{item.action}</span>{' '}
                                            <span className="text-xs text-[#64748B]">
                                                {JSON.stringify(item.before_changes)} → {JSON.stringify(item.after_changes)}
                                            </span>
                                        </div>
                                        <div className="text-xs text-[#64748B]">
                                            {item.actor_name ?? t('admin.audit.system')} •{' '}
                                            {item.created_at ? new Date(item.created_at).toLocaleString() : '-'}
                                        </div>
                                    </div>
                                ))}
                            </div>
                        )}
                    </CardContent>
                </Card>
            </div>

            <ConfirmDialog
                open={confirmSuspend}
                onOpenChange={setConfirmSuspend}
                title={t('admin.users.suspend')}
                description={t('admin.users.confirm_suspend')}
                onConfirm={() => {
                    setConfirmSuspend(false);
                    router.patch(`/admin/users/${user.id}/suspend`);
                }}
            />
            <ConfirmDialog
                open={confirmReactivate}
                onOpenChange={setConfirmReactivate}
                title={t('admin.users.reactivate')}
                description={t('admin.users.confirm_reactivate')}
                onConfirm={() => {
                    setConfirmReactivate(false);
                    router.patch(`/admin/users/${user.id}/reactivate`);
                }}
            />
        </AdminLayout>
    );
}
