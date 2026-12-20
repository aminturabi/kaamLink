import { Link, usePage } from '@inertiajs/react';
import { Bell } from 'lucide-react';
import { useTranslation } from '@/hooks/useTranslation';
import type { SharedPageProps } from '@/types';

/**
 * Phase 6 — notification bell. Shows the unread database-notification
 * count shared on every Inertia response and links to the notification
 * centre. The badge is capped at 99 and hidden when there is nothing
 * unread.
 */
export function NotificationBell() {
    const { auth } = usePage<SharedPageProps>().props;
    const { t } = useTranslation();

    if (!auth.user) {
        return null;
    }

    const count = auth.user.unread_notifications_count ?? 0;

    return (
        <Link
            href="/notifications"
            aria-label={t('notifications.title')}
            className="relative rounded-lg p-2 text-[#142B45] hover:bg-[#EAF3F8] focus:outline-none"
        >
            <Bell className="h-5 w-5" aria-hidden="true" />
            {count > 0 && (
                <span className="absolute -end-0.5 -top-0.5 flex h-5 min-w-5 items-center justify-center rounded-full bg-[#16A6A1] px-1 text-[11px] font-bold text-white">
                    {count > 99 ? '99+' : count}
                </span>
            )}
        </Link>
    );
}
