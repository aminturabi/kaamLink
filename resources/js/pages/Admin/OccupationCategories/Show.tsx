import { Head, Link } from '@inertiajs/react';
import { ArrowLeft } from 'lucide-react';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { useTranslation } from '@/hooks/useTranslation';
import { AdminLayout } from '@/layouts/AdminLayout';
import { localizedName, type LocalizedNamed } from '@/types';

interface CategoryDetail extends LocalizedNamed {
    id: number;
    slug: string;
    description_en: string | null;
    description_ur: string | null;
    description_ps: string | null;
    is_active: boolean;
    occupations: Array<
        LocalizedNamed & {
            id: number;
            slug: string;
            is_featured: boolean;
            is_active: boolean;
            aliases: string[];
        }
    >;
}

export default function OccupationCategoryShow({ category }: { category: CategoryDetail }) {
    const { t, locale, brand } = useTranslation();

    return (
        <AdminLayout>
            <Head title={`${localizedName(category, locale)} — ${brand.name}`} />

            <div className="space-y-6">
                <div className="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <h1 className="text-2xl font-bold text-[#142B45]">
                            {localizedName(category, locale)}
                        </h1>
                        <p className="mt-1 text-sm text-[#64748B]">{category.slug}</p>
                    </div>
                    <Button asChild variant="outline">
                        <Link href="/admin/occupation-categories">
                            <ArrowLeft className="h-4 w-4" aria-hidden="true" />
                            {t('admin.common.back')}
                        </Link>
                    </Button>
                </div>

                <Card>
                    <CardHeader>
                        <CardTitle>{t('admin.occupations.title')}</CardTitle>
                    </CardHeader>
                    <CardContent>
                        {category.occupations.length === 0 ? (
                            <p className="text-sm text-[#64748B]">{t('admin.common.empty')}</p>
                        ) : (
                            <div className="divide-y divide-[#64748B]/15">
                                {category.occupations.map((occ) => (
                                    <div key={occ.id} className="flex flex-wrap items-center justify-between gap-3 py-3">
                                        <div>
                                            <div className="font-semibold text-[#142B45]">
                                                {localizedName(occ, locale)}
                                            </div>
                                            {occ.aliases.length > 0 && (
                                                <div className="mt-1 text-xs text-[#64748B]">
                                                    {occ.aliases.join(', ')}
                                                </div>
                                            )}
                                        </div>
                                        <div className="flex items-center gap-2">
                                            {occ.is_featured && (
                                                <Badge variant="default">{t('admin.occupations.featured')}</Badge>
                                            )}
                                            <Badge variant={occ.is_active ? 'teal' : 'ice'}>
                                                {occ.is_active ? t('admin.common.active') : t('admin.common.inactive')}
                                            </Badge>
                                        </div>
                                    </div>
                                ))}
                            </div>
                        )}
                    </CardContent>
                </Card>
            </div>
        </AdminLayout>
    );
}
