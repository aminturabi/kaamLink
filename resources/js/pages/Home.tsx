import { Head, Link } from '@inertiajs/react';
import { Globe, Lock, ShieldCheck } from 'lucide-react';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { useTranslation } from '@/hooks/useTranslation';
import { AppLayout } from '@/layouts/AppLayout';

export default function Home() {
    const { t, brand } = useTranslation();

    const pillars = [
        {
            icon: ShieldCheck,
            title: t('features.verified_title'),
            description: t('features.verified_desc'),
        },
        {
            icon: Lock,
            title: t('features.privacy_title'),
            description: t('features.privacy_desc'),
        },
        {
            icon: Globe,
            title: t('features.multilingual_title'),
            description: t('features.multilingual_desc'),
        },
    ];

    return (
        <AppLayout>
            <Head title={`${brand.name} — ${brand.tagline}`} />

            <section className="bg-[#142B45] text-white">
                <div className="mx-auto max-w-7xl px-4 py-16 sm:px-6 sm:py-24 lg:px-8">
                    <div className="max-w-3xl text-start">
                        <Badge className="bg-[#16A6A1]/20 text-[#EAF3F8]">{t('hero.badge')}</Badge>
                        <h1 className="mt-5 text-3xl font-bold tracking-tight sm:text-5xl">
                            {t('hero.title')}
                        </h1>
                        <p className="mt-4 text-base leading-relaxed text-[#EAF3F8]/85 sm:text-lg">
                            {t('hero.subtitle')}
                        </p>
                        <div className="mt-8 flex flex-wrap gap-3">
                            <Button asChild variant="teal" size="lg">
                                <Link href="/register">{t('hero.cta_register')}</Link>
                            </Button>
                            <Button
                                asChild
                                variant="outline"
                                size="lg"
                                className="border-white/30 bg-transparent text-white hover:bg-white/10"
                            >
                                <Link href="/login">{t('hero.cta_login')}</Link>
                            </Button>
                        </div>
                    </div>
                </div>
            </section>

            <section className="mx-auto max-w-7xl px-4 py-14 sm:px-6 lg:px-8">
                <h2 className="text-start text-2xl font-bold text-[#142B45]">{t('features.title')}</h2>
                <div className="mt-8 grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                    {pillars.map((pillar) => {
                        const Icon = pillar.icon;
                        return (
                            <Card key={pillar.title}>
                                <CardHeader>
                                    <div className="inline-flex h-11 w-11 items-center justify-center rounded-lg bg-[#EAF3F8] text-[#16A6A1]">
                                        <Icon className="h-5 w-5" aria-hidden="true" />
                                    </div>
                                    <CardTitle className="pt-2">{pillar.title}</CardTitle>
                                </CardHeader>
                                <CardContent>
                                    <p className="text-sm leading-relaxed text-[#64748B]">
                                        {pillar.description}
                                    </p>
                                </CardContent>
                            </Card>
                        );
                    })}
                </div>
            </section>
        </AppLayout>
    );
}
