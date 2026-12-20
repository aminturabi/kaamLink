import { Head, Link, router, usePage } from '@inertiajs/react';
import type { FormEvent } from 'react';
import { useState } from 'react';
import { Pagination } from '@/components/Pagination';
import { StatusBadge } from '@/components/StatusBadge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Textarea } from '@/components/ui/textarea';
import { useTranslation } from '@/hooks/useTranslation';
import { AdminLayout } from '@/layouts/AdminLayout';
import { AppLayout } from '@/layouts/AppLayout';
import type {
    BookingItem,
    ConversationInfo,
    MessageItem,
    Paginated,
    SharedPageProps,
} from '@/types';

interface ConversationProps {
    booking: BookingItem;
    conversation: ConversationInfo;
    messages: Paginated<MessageItem>;
    is_moderator: boolean;
}

export default function BookingConversation({ booking, conversation, messages, is_moderator }: ConversationProps) {
    const { t, brand } = useTranslation();
    const { auth } = usePage<SharedPageProps>().props;
    const [body, setBody] = useState('');

    const backHref = is_moderator
        ? `/admin/bookings/${booking.id}`
        : auth.user?.id === booking.customer?.id
          ? `/bookings/${booking.id}`
          : `/worker/bookings/${booking.id}`;

    const send = (e: FormEvent) => {
        e.preventDefault();
        const text = body.trim();
        if (text === '') {
            return;
        }

        router.post(
            `/bookings/${booking.id}/messages`,
            { body: text },
            {
                preserveScroll: true,
                onSuccess: () => setBody(''),
            },
        );
    };

    const content = (
        <div className="mx-auto max-w-3xl space-y-6 px-4 py-10 sm:px-6 lg:px-8">
            <div className="flex flex-wrap items-center justify-between gap-3">
                <h1 className="text-2xl font-bold">{t('messages.conversation')}</h1>
                <StatusBadge status={booking.status} kind="booking" />
            </div>

            <p className="text-sm text-[#64748B]">
                {booking.booking_number} · {booking.occupation?.name} · {booking.location?.name}
            </p>

            {is_moderator && (
                <Card>
                    <CardContent className="py-4 text-sm font-medium text-[#142B45]">
                        {t('messages.moderator_notice')}
                    </CardContent>
                </Card>
            )}

            <Card>
                <CardHeader>
                    <CardTitle>{t('messages.title')}</CardTitle>
                </CardHeader>
                <CardContent className="space-y-4">
                    {messages.data.length === 0 ? (
                        <p className="text-sm text-[#64748B]">{t('messages.empty')}</p>
                    ) : (
                        <div className="space-y-3">
                            {messages.data.map((message) => {
                                const mine = auth.user?.id === message.sender_id;
                                return (
                                    <div
                                        key={message.id}
                                        className={`flex flex-col ${mine ? 'items-end' : 'items-start'}`}
                                    >
                                        <div
                                            className={`max-w-[85%] rounded-lg px-4 py-2 text-sm ${
                                                mine
                                                    ? 'bg-[#16A6A1] text-white'
                                                    : 'bg-[#EAF3F8] text-[#142B45]'
                                            }`}
                                        >
                                            <p className="mb-1 text-xs font-semibold opacity-80">
                                                {mine
                                                    ? t('messages.you')
                                                    : `${message.sender_name ?? ''} · ${t(`messages.${message.sender_role}`)}`}
                                            </p>
                                            <p className="whitespace-pre-wrap break-words">{message.body}</p>
                                        </div>
                                        {message.created_at && (
                                            <span className="mt-1 text-[11px] text-[#64748B]">
                                                {message.created_at}
                                            </span>
                                        )}
                                    </div>
                                );
                            })}
                        </div>
                    )}

                    <Pagination links={messages.links} />

                    {conversation.can_send ? (
                        <form onSubmit={send} className="space-y-3 border-t border-[#64748B]/20 pt-4">
                            <Textarea
                                value={body}
                                onChange={(e) => setBody(e.target.value)}
                                placeholder={t('messages.type_message')}
                                maxLength={2000}
                                rows={3}
                            />
                            <div className="flex justify-end">
                                <Button type="submit" variant="teal" disabled={body.trim() === ''}>
                                    {t('messages.send')}
                                </Button>
                            </div>
                        </form>
                    ) : (
                        !is_moderator && (
                            <p className="border-t border-[#64748B]/20 pt-4 text-sm text-[#64748B]">
                                {t('messages.cannot_send')}
                            </p>
                        )
                    )}
                </CardContent>
            </Card>

            <div>
                <Button asChild variant="outline" size="sm">
                    <Link href={backHref}>{t('messages.back_to_booking')}</Link>
                </Button>
            </div>
        </div>
    );

    // Admins view the conversation inside the admin shell; everyone
    // else inside the normal app shell.
    return is_moderator ? (
        <AdminLayout>
            <Head title={`${t('messages.conversation')} — ${brand.name}`} />
            {content}
        </AdminLayout>
    ) : (
        <AppLayout>
            <Head title={`${t('messages.conversation')} — ${brand.name}`} />
            {content}
        </AppLayout>
    );
}
