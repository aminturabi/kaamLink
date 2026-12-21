import { Head, Link, router } from '@inertiajs/react';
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

interface UserRow {
    id: number;
    name: string;
    email: string;
    roles: string[];
    status: string;
    created_at: string | null;
}

export default function UsersIndex({
    users,
    filters,
    roles,
}: {
    users: Paginated<UserRow>;
    filters: { search: string; role: string; status: string };
    roles: string[];
}) {
    const { t, brand } = useTranslation();
    const [search, setSearch] = useState(filters.search);
    const [role, setRole] = useState(filters.role);
    const [status, setStatus] = useState(filters.status);

    const applyFilters = (e: FormEvent) => {
        e.preventDefault();
        router.get(
            '/admin/users',
            {
                search: search || undefined,
                role: role || undefined,
                status: status || undefined,
            },
            { preserveState: true, replace: true },
        );
    };

    return (
        <AdminLayout>
            <Head title={`${t('admin.users.title')} — ${brand.name}`} />

            <div className="space-y-6">
                <div className="text-start">
                    <h1 className="text-2xl font-bold text-[#142B45]">{t('admin.users.title')}</h1>
                    <p className="mt-1 text-sm text-[#64748B]">{t('admin.users.subtitle')}</p>
                </div>

                <Card>
                    <CardContent className="pt-6">
                        <form onSubmit={applyFilters} className="grid gap-3 sm:grid-cols-4">
                            <Input
                                placeholder={t('admin.users.search')}
                                value={search}
                                onChange={(e) => setSearch(e.target.value)}
                            />
                            <select
                                value={role}
                                onChange={(e) => setRole(e.target.value)}
                                className="h-10 rounded-lg border border-[#64748B]/30 bg-white px-3 text-sm text-[#142B45]"
                            >
                                <option value="">{t('admin.users.role')}</option>
                                {roles.map((r) => (
                                    <option key={r} value={r}>
                                        {r}
                                    </option>
                                ))}
                            </select>
                            <select
                                value={status}
                                onChange={(e) => setStatus(e.target.value)}
                                className="h-10 rounded-lg border border-[#64748B]/30 bg-white px-3 text-sm text-[#142B45]"
                            >
                                <option value="">{t('admin.users.status')}</option>
                                <option value="active">{t('admin.users.active')}</option>
                                <option value="suspended">{t('admin.users.suspended')}</option>
                            </select>
                            <div className="flex gap-2">
                                <Button type="submit" className="flex-1">
                                    {t('admin.common.filter')}
                                </Button>
                                <Button
                                    type="button"
                                    variant="outline"
                                    onClick={() => {
                                        setSearch('');
                                        setRole('');
                                        setStatus('');
                                        router.get('/admin/users');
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
                        {users.data.length === 0 ? (
                            <p className="py-8 text-center text-sm text-[#64748B]">{t('admin.common.empty')}</p>
                        ) : (
                            <table className="w-full text-start text-sm">
                                <thead>
                                    <tr className="border-b border-[#64748B]/20 text-xs uppercase text-[#64748B]">
                                        <th className="pb-3 text-start">{t('auth.name')}</th>
                                        <th className="pb-3 text-start">{t('auth.email')}</th>
                                        <th className="pb-3 text-start">{t('admin.users.role')}</th>
                                        <th className="pb-3 text-start">{t('admin.users.status')}</th>
                                        <th className="pb-3 text-start">{t('admin.common.actions')}</th>
                                    </tr>
                                </thead>
                                <tbody className="divide-y divide-[#64748B]/15">
                                    {users.data.map((row) => (
                                        <tr key={row.id} className="align-top hover:bg-[#EAF3F8]/40">
                                            <td className="py-3 font-medium text-[#142B45]">{row.name}</td>
                                            <td className="py-3 text-xs text-[#64748B]">{row.email}</td>
                                            <td className="py-3 text-xs text-[#64748B]">{row.roles.join(', ') || '-'}</td>
                                            <td className="py-3">
                                                <Badge variant={row.status === 'suspended' ? 'default' : 'teal'}>
                                                    {row.status === 'suspended'
                                                        ? t('admin.users.suspended')
                                                        : t('admin.users.active')}
                                                </Badge>
                                            </td>
                                            <td className="py-3">
                                                <Link
                                                    href={`/admin/users/${row.id}`}
                                                    className="text-xs font-semibold text-[#16A6A1] hover:underline"
                                                >
                                                    {t('admin.users.view')}
                                                </Link>
                                            </td>
                                        </tr>
                                    ))}
                                </tbody>
                            </table>
                        )}
                        <Pagination links={users.links} />
                    </CardContent>
                </Card>
            </div>
        </AdminLayout>
    );
}
