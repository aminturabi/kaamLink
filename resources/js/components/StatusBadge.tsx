import { Badge } from '@/components/ui/badge';
import { useTranslation } from '@/hooks/useTranslation';

const STATUS_STYLES: Record<string, string> = {
    open: 'bg-[#EAF3F8] text-[#142B45]',
    assigned: 'bg-[#EAF3F8] text-[#142B45]',
    pending: 'bg-[#EAF3F8] text-[#142B45]',
    accepted: 'bg-[#16A6A1]/15 text-[#128f8b]',
    confirmed: 'bg-[#16A6A1]/15 text-[#128f8b]',
    converted: 'bg-[#16A6A1]/15 text-[#128f8b]',
    in_progress: 'bg-[#16A6A1]/15 text-[#128f8b]',
    completed: 'bg-[#16A6A1]/15 text-[#128f8b]',
    cancelled: 'bg-[#64748B]/15 text-[#64748B]',
    declined: 'bg-[#64748B]/15 text-[#64748B]',
    disputed: 'bg-red-100 text-red-800',
};

export function StatusBadge({ status, kind }: { status: string; kind: 'request' | 'booking' }) {
    const { t } = useTranslation();
    const label =
        kind === 'request'
            ? t(`requests.${status}`, status)
            : t(`bookings.${status}`, status);

    return <Badge className={STATUS_STYLES[status] ?? 'bg-[#EAF3F8] text-[#142B45]'}>{label}</Badge>;
}
