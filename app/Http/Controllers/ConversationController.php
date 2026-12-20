<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\Conversation;
use App\Services\AuditLogger;
use App\Services\MessagingService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Phase 6 — Communication & Notifications.
 *
 * One conversation per booking, reached through the booking itself —
 * there is no open chat with any worker and no conversation without a
 * booking. Participants are the booking's customer and its currently
 * assigned worker; anyone else gets 403. Admins view for moderation
 * only (audit-logged, never marked read, never allowed to send).
 */
class ConversationController extends Controller
{
    public function __construct(
        private readonly MessagingService $messaging,
        private readonly AuditLogger $auditLogger,
    ) {}

    /** Participant view: messages ordered oldest-first, paginated. */
    public function show(Request $request, Booking $booking): Response
    {
        Gate::authorize('view', $booking);

        $user = $request->user();
        $conversation = Conversation::forBooking($booking);

        // Participants only here — an admin who is not a participant
        // must use the moderation route, which audit-logs the view.
        abort_unless($conversation->isParticipant($user), 403, 'Only the customer and the assigned worker can view this conversation.');

        $this->messaging->markReadFor($conversation, $user);

        $messages = $conversation->messages()
            ->with('sender:id,name')
            ->paginate(20)
            ->withQueryString()
            ->through(fn ($m) => $m->toArrayFor($conversation));

        return Inertia::render('Bookings/Conversation', [
            'booking' => $booking->toArrayFor($user),
            'conversation' => [
                'id' => $conversation->id,
                'can_send' => $conversation->canSend($user),
            ],
            'messages' => $messages,
            'is_moderator' => false,
        ]);
    }

    /** Participant sends a text message inside their own booking only. */
    public function store(Request $request, Booking $booking): RedirectResponse
    {
        Gate::authorize('view', $booking);

        $validated = $request->validate([
            'body' => ['required', 'string', 'max:2000'],
        ]);

        try {
            $this->messaging->sendMessage($booking, $request->user(), $validated['body']);
        } catch (AuthorizationException $e) {
            abort(403, $e->getMessage());
        } catch (ValidationException $e) {
            return back()->withErrors($e->errors());
        }

        return back()->with('success', 'Message sent.');
    }

    /**
     * Admin moderation view: read-only, audit-logged, and it never
     * marks messages read (the admin is not a participant).
     */
    public function moderate(Request $request, Booking $booking): Response
    {
        Gate::authorize('manage', $booking);

        $user = $request->user();
        $conversation = Conversation::forBooking($booking);

        $this->auditLogger->record(
            $user,
            'conversation.moderated_view',
            Conversation::class,
            $conversation->id,
            null,
            ['booking_number' => $booking->booking_number, 'booking_id' => $booking->id]
        );

        $messages = $conversation->messages()
            ->with('sender:id,name')
            ->paginate(20)
            ->withQueryString()
            ->through(fn ($m) => $m->toArrayFor($conversation));

        return Inertia::render('Bookings/Conversation', [
            'booking' => $booking->toArrayFor($user),
            'conversation' => [
                'id' => $conversation->id,
                'can_send' => false,
            ],
            'messages' => $messages,
            'is_moderator' => true,
        ]);
    }
}
