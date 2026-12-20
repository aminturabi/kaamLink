import { Head, router, usePage } from '@inertiajs/react';
import type { MouseEvent } from 'react';
import { Pagination } from '@/components/Pagination';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { useTranslation } from '@/hooks/useTranslation';
import { AppLayout } from '@/layouts/AppLayout';
import type { NotificationItem, Paginated, SharedPageProps } from '@/types';

interface IndexProps {
    notifications: Paginated<NotificationItem>;
    unreadCount: number;
}

function interpolate(template: string, params: Record<string, string | number | null>): string {
    return template.replace(/\{(\w+)\}/g, (_match, key: string) => {
        const value = params[key];
        return value === null || value === undefined ? '' : String(value);
    });
}

export default function NotificationsIndex({ notifications, unreadCount }: IndexProps) {
    const { t, brand } = useTranslation();
    const { auth } = usePage<SharedPageProps>().props;
    const roles = auth.user?.roles ?? [];
    const isAdmin = roles.includes('super_admin') || roles.includes('admin_staff');
    const isWorker = roles.includes('worker');

    const targetHref = (item: NotificationItem): string | null => {
        if (item.target_id === null) {
            return null;
        }

        if (item.kind === 'message_received' && item.target_type === 'booking') {
            if (isAdmin) return `/admin/bookings/${item.target_id}/conversation`;
            return `/bookings/${item.target_id}/conversation`;
        }

        if (item.target_type === 'booking') {
            if (isAdmin) return `/admin/bookings/${item.target_id}`;
            if (isWorker) return `/worker/bookings/${item.target_id}`;
            return `/bookings/${item.target_id}`;
        }

        if (item.target_type === 'request') {
            if (isAdmin) return `/admin/requests/${item.target_id}`;
            if (isWorker) return `/worker/requests/${item.target_id}`;
            return `/requests/${item.target_id}`;
        }

        return null;
    };

    const openNotification = (e: MouseEvent, item: NotificationItem) => {
        const href = targetHref(item);
        if (href === null) {
            return;
        }

        e.preventDefault();

        if (item.read_at !== null) {
            router.visit(href);
            return;
        }

        router.patch(
            `/notifications/${item.id}/read`,
            {},
            {
                preserveScroll: true,
                onSuccess: () => router.visit(href),
            },
        );
    };

    const renderBody = (item: NotificationItem): string => {
        const params: Record<string, string | number | null> = { ...item.params };

        // The status inside a notification body reads in the viewer's language.
        if (typeof params.status === 'string') {
            params.status = t(`bookings.${params.status}`, params.status);
        }

        return interpolate(t(item.body_key, item.body_key), params);
    };

    return (
        <AppLayout>
            <Head title={`${t('notifications.title')} — ${brand.name}`} />

            <div className="mx-auto max-w-3xl space-y-6 px-4 py-10 sm:px-6 lg:px-8">
                <div className="flex flex-wrap items-center justify-between gap-3">
                    <h1 className="text-2xl font-bold">{t('notifications.title')}</h1>
                    <div className="flex items-center gap-3">
                        {unreadCount > 0 && (
                            <span className="rounded-full bg-[#16A6A1]/15 px-3 py-1 text-xs font-semibold text-[#142B45]">
                                {unreadCount} {t('notifications.unread')}
                            </span>
                        )}
                        {unreadCount > 0 && (
                            <Button
                                type="button"
                                variant="outline"
                                size="sm"
                                onClick={() => router.post('/notifications/read-all')}
                            >
                                {t('notifications.mark_all_read')}
                            </Button>
                        )}
                    </div>
                </div>

                {notifications.data.length === 0 ? (
                    <Card>
                        <CardContent className="py-10 text-center text-sm text-[#64748B]">
                            {t('notifications.empty')}
                        </CardContent>
                    </Card>
                ) : (
                    <div className="space-y-3">
                        {notifications.data.map((item) => {
                            const href = targetHref(item);
                            const body = (
                                <Card
                                    className={
                                        item.read_at === null
                                            ? 'border-[#16A6A1]/50 bg-[#16A6A1]/5'
                                            : 'bg-white'
                                    }
                                >
                                    <CardContent className="space-y-1 py-4">
                                        <div className="flex flex-wrap items-center justify-between gap-2">
                                            <p className="text-sm font-semibold">
                                                {interpolate(t(item.title_key, item.title_key), item.params)}
                                            </p>
                                            {item.created_at && (
                                                <span className="text-xs text-[#64748B]">{item.created_at}</span>
                                            )}
                                        </div>
                                        <p className="text-sm text-[#64748B]">{renderBody(item)}</p>
                                        {item.read_at === null && (
                                            <p className="text-xs font-medium text-[#16A6A1]">
                                                {t('notifications.unread')}
                                            </p>
                                        )}
                                    </CardContent>
                                </Card>
                            );

                            return href === null ? (
                                <div key={item.id}>{body}</div>
                            ) : (
                                <a key={item.id} href={href} onClick={(e) => openNotification(e, item)}>
                                    {body}
                                </a>
                            );
                        })}
                    </div>
                )}

                <Pagination links={notifications.links} />
            </div>
        </AppLayout>
    );
}
