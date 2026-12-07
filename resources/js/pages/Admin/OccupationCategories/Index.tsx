import { Head, Link, router, useForm } from '@inertiajs/react';
import { Eye, Pencil, Plus, Power, Trash2 } from 'lucide-react';
import type { FormEvent } from 'react';
import { useState } from 'react';
import { ConfirmDialog } from '@/components/ConfirmDialog';
import { Pagination } from '@/components/Pagination';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { Dialog } from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Textarea } from '@/components/ui/textarea';
import { useTranslation } from '@/hooks/useTranslation';
import { AdminLayout } from '@/layouts/AdminLayout';
import { localizedName, type LocalizedNamed, type Paginated } from '@/types';

interface CategoryRow extends LocalizedNamed {
    id: number;
    slug: string;
    description_en: string | null;
    description_ur: string | null;
    description_ps: string | null;
    icon: string | null;
    sort_order: number;
    is_active: boolean;
    occupations_count: number;
}

export default function OccupationCategoriesIndex({
    categories,
    filters,
}: {
    categories: Paginated<CategoryRow>;
    filters: { search: string; status: string };
}) {
    const { t, locale, brand } = useTranslation();
    const [search, setSearch] = useState(filters.search);
    const [statusFilter, setStatusFilter] = useState(filters.status);
    const [modalOpen, setModalOpen] = useState(false);
    const [editing, setEditing] = useState<CategoryRow | null>(null);
    const [deleteTarget, setDeleteTarget] = useState<CategoryRow | null>(null);

    const form = useForm({
        slug: '',
        name_en: '',
        name_ur: '',
        name_ps: '',
        description_en: '',
        description_ur: '',
        description_ps: '',
        icon: '',
        sort_order: 0,
        is_active: true,
    });

    const openCreate = () => {
        setEditing(null);
        form.reset();
        form.clearErrors();
        setModalOpen(true);
    };

    const openEdit = (cat: CategoryRow) => {
        setEditing(cat);
        form.setData({
            slug: cat.slug,
            name_en: cat.name_en,
            name_ur: cat.name_ur ?? '',
            name_ps: cat.name_ps ?? '',
            description_en: cat.description_en ?? '',
            description_ur: cat.description_ur ?? '',
            description_ps: cat.description_ps ?? '',
            icon: cat.icon ?? '',
            sort_order: cat.sort_order,
            is_active: cat.is_active,
        });
        form.clearErrors();
        setModalOpen(true);
    };

    const submitForm = (e: FormEvent) => {
        e.preventDefault();
        if (editing) {
            form.put(`/admin/occupation-categories/${editing.id}`, {
                onSuccess: () => setModalOpen(false),
            });
        } else {
            form.post('/admin/occupation-categories', {
                onSuccess: () => setModalOpen(false),
            });
        }
    };

    const applyFilters = (e: FormEvent) => {
        e.preventDefault();
        router.get(
            '/admin/occupation-categories',
            { search, status: statusFilter },
            { preserveState: true, replace: true },
        );
    };

    return (
        <AdminLayout>
            <Head title={`${t('admin.categories.title')} — ${brand.name}`} />

            <div className="space-y-6">
                <div className="flex flex-wrap items-center justify-between gap-4">
                    <div className="text-start">
                        <h1 className="text-2xl font-bold text-[#142B45]">{t('admin.categories.title')}</h1>
                        <p className="mt-1 text-sm text-[#64748B]">{t('admin.categories.subtitle')}</p>
                    </div>
                    <Button type="button" variant="teal" onClick={openCreate}>
                        <Plus className="h-4 w-4" aria-hidden="true" />
                        {t('admin.categories.add')}
                    </Button>
                </div>

                <Card>
                    <CardContent className="pt-6">
                        <form onSubmit={applyFilters} className="grid gap-3 sm:grid-cols-3">
                            <Input
                                placeholder={t('admin.common.search')}
                                value={search}
                                onChange={(e) => setSearch(e.target.value)}
                            />
                            <select
                                value={statusFilter}
                                onChange={(e) => setStatusFilter(e.target.value)}
                                className="h-10 rounded-lg border border-[#64748B]/30 bg-white px-3 text-sm text-[#142B45]"
                            >
                                <option value="">{t('admin.common.all')}</option>
                                <option value="active">{t('admin.common.active')}</option>
                                <option value="inactive">{t('admin.common.inactive')}</option>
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
                                        setStatusFilter('');
                                        router.get('/admin/occupation-categories');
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
                        {categories.data.length === 0 ? (
                            <p className="py-8 text-center text-sm text-[#64748B]">{t('admin.common.empty')}</p>
                        ) : (
                            <table className="w-full text-start text-sm">
                                <thead>
                                    <tr className="border-b border-[#64748B]/20 text-xs uppercase text-[#64748B]">
                                        <th className="pb-3 text-start">{t('admin.common.name_en')}</th>
                                        <th className="pb-3 text-start">{t('admin.categories.occupations_count')}</th>
                                        <th className="pb-3 text-start">{t('admin.common.sort_order')}</th>
                                        <th className="pb-3 text-start">{t('admin.common.status')}</th>
                                        <th className="pb-3 text-end">{t('admin.common.actions')}</th>
                                    </tr>
                                </thead>
                                <tbody className="divide-y divide-[#64748B]/15">
                                    {categories.data.map((cat) => (
                                        <tr key={cat.id} className="hover:bg-[#EAF3F8]/40">
                                            <td className="py-3">
                                                <div className="font-semibold text-[#142B45]">
                                                    {localizedName(cat, locale)}
                                                </div>
                                                <div className="text-xs text-[#64748B]">{cat.slug}</div>
                                            </td>
                                            <td className="py-3">{cat.occupations_count}</td>
                                            <td className="py-3">{cat.sort_order}</td>
                                            <td className="py-3">
                                                <Badge variant={cat.is_active ? 'teal' : 'ice'}>
                                                    {cat.is_active ? t('admin.common.active') : t('admin.common.inactive')}
                                                </Badge>
                                            </td>
                                            <td className="py-3">
                                                <div className="flex justify-end gap-1">
                                                    <Button asChild variant="ghost" size="sm" title={t('admin.categories.view_details')}>
                                                        <Link href={`/admin/occupation-categories/${cat.id}`}>
                                                            <Eye className="h-4 w-4" />
                                                        </Link>
                                                    </Button>
                                                    <Button
                                                        type="button"
                                                        variant="ghost"
                                                        size="sm"
                                                        onClick={() => router.patch(`/admin/occupation-categories/${cat.id}/toggle`)}
                                                    >
                                                        <Power className="h-4 w-4" />
                                                    </Button>
                                                    <Button type="button" variant="ghost" size="sm" onClick={() => openEdit(cat)}>
                                                        <Pencil className="h-4 w-4" />
                                                    </Button>
                                                    <Button type="button" variant="ghost" size="sm" onClick={() => setDeleteTarget(cat)}>
                                                        <Trash2 className="h-4 w-4 text-red-600" />
                                                    </Button>
                                                </div>
                                            </td>
                                        </tr>
                                    ))}
                                </tbody>
                            </table>
                        )}
                        <Pagination links={categories.links} />
                    </CardContent>
                </Card>
            </div>

            <Dialog
                open={modalOpen}
                onOpenChange={setModalOpen}
                title={editing ? t('admin.categories.edit') : t('admin.categories.add')}
            >
                <form onSubmit={submitForm} className="space-y-4">
                    <div className="space-y-1.5">
                        <Label htmlFor="cat-name-en">{t('admin.common.name_en')}</Label>
                        <Input
                            id="cat-name-en"
                            required
                            value={form.data.name_en}
                            onChange={(e) => form.setData('name_en', e.target.value)}
                        />
                        {form.errors.name_en && <p className="text-xs text-red-600">{form.errors.name_en}</p>}
                    </div>

                    <div className="grid gap-4 sm:grid-cols-2">
                        <div className="space-y-1.5">
                            <Label htmlFor="cat-name-ur">{t('admin.common.name_ur')}</Label>
                            <Input
                                id="cat-name-ur"
                                dir="rtl"
                                value={form.data.name_ur}
                                onChange={(e) => form.setData('name_ur', e.target.value)}
                            />
                        </div>
                        <div className="space-y-1.5">
                            <Label htmlFor="cat-name-ps">{t('admin.common.name_ps')}</Label>
                            <Input
                                id="cat-name-ps"
                                dir="rtl"
                                value={form.data.name_ps}
                                onChange={(e) => form.setData('name_ps', e.target.value)}
                            />
                        </div>
                    </div>

                    <div className="space-y-1.5">
                        <Label htmlFor="cat-desc-en">{t('admin.common.desc_en')}</Label>
                        <Textarea
                            id="cat-desc-en"
                            value={form.data.description_en}
                            onChange={(e) => form.setData('description_en', e.target.value)}
                        />
                    </div>

                    <div className="grid gap-4 sm:grid-cols-3">
                        <div className="space-y-1.5">
                            <Label htmlFor="cat-icon">{t('admin.categories.icon')}</Label>
                            <Input
                                id="cat-icon"
                                value={form.data.icon}
                                onChange={(e) => form.setData('icon', e.target.value)}
                            />
                        </div>
                        <div className="space-y-1.5">
                            <Label htmlFor="cat-slug">{t('admin.common.slug')}</Label>
                            <Input
                                id="cat-slug"
                                value={form.data.slug}
                                onChange={(e) => form.setData('slug', e.target.value)}
                            />
                        </div>
                        <div className="space-y-1.5">
                            <Label htmlFor="cat-sort">{t('admin.common.sort_order')}</Label>
                            <Input
                                id="cat-sort"
                                type="number"
                                min={0}
                                value={form.data.sort_order}
                                onChange={(e) => form.setData('sort_order', Number(e.target.value))}
                            />
                        </div>
                    </div>

                    <label className="flex items-center gap-2 text-sm">
                        <input
                            type="checkbox"
                            checked={form.data.is_active}
                            onChange={(e) => form.setData('is_active', e.target.checked)}
                            className="h-4 w-4 rounded border-[#64748B]/40 text-[#16A6A1]"
                        />
                        {t('admin.common.active')}
                    </label>

                    <div className="flex justify-end gap-2 pt-2">
                        <Button type="button" variant="outline" onClick={() => setModalOpen(false)}>
                            {t('admin.common.cancel')}
                        </Button>
                        <Button type="submit" variant="teal" disabled={form.processing}>
                            {t('admin.common.save')}
                        </Button>
                    </div>
                </form>
            </Dialog>

            <ConfirmDialog
                open={deleteTarget !== null}
                onOpenChange={(open) => !open && setDeleteTarget(null)}
                onConfirm={() => {
                    if (!deleteTarget) return;
                    router.delete(`/admin/occupation-categories/${deleteTarget.id}`, {
                        onFinish: () => setDeleteTarget(null),
                    });
                }}
            />
        </AdminLayout>
    );
}
