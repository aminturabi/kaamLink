<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Conversation extends Model
{
    use HasFactory;

    protected $fillable = [
        'booking_id',
        'customer_id',
        'worker_profile_id',
    ];

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class, 'booking_id');
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'customer_id');
    }

    public function workerProfile(): BelongsTo
    {
        return $this->belongsTo(WorkerProfile::class, 'worker_profile_id');
    }

    public function messages(): HasMany
    {
        return $this->hasMany(Message::class, 'conversation_id')->orderBy('created_at')->orderBy('id');
    }

    /**
     * One conversation per booking, created lazily the first time a
     * participant opens or sends a message. Participants are copied
     * from the booking at creation time and kept in step on reassign.
     */
    public static function forBooking(Booking $booking): self
    {
        return static::firstOrCreate(
            ['booking_id' => $booking->id],
            [
                'customer_id' => $booking->customer_id,
                'worker_profile_id' => $booking->worker_profile_id,
            ]
        );
    }

    public function isCustomer(User $user): bool
    {
        return $this->customer_id === $user->id;
    }

    public function isWorker(User $user): bool
    {
        return $this->worker_profile_id !== null
            && $this->workerProfile !== null
            && $this->workerProfile->user_id === $user->id;
    }

    /** Participants are exactly the booking's customer and its currently assigned worker. */
    public function isParticipant(User $user): bool
    {
        return $this->isCustomer($user) || $this->isWorker($user);
    }

    /** Admins may view for moderation only (audit-logged by the controller); they never participate. */
    public function isModerator(User $user): bool
    {
        return $user->can('bookings.manage');
    }

    public function canBeViewedBy(User $user): bool
    {
        return $this->isParticipant($user) || $this->isModerator($user);
    }

    /** Sending is for participants only, and never on a cancelled/declined booking. */
    public function canSend(User $user): bool
    {
        if (! $this->isParticipant($user)) {
            return false;
        }

        $booking = $this->booking;

        return $booking !== null && ! in_array($booking->status->value, ['cancelled', 'declined'], true);
    }

    /**
     * The other participant (for message notifications and read marking).
     * Returns null when the booking has no worker yet.
     */
    public function otherParticipant(User $user): ?User
    {
        if ($this->isCustomer($user)) {
            return $this->workerProfile?->user;
        }

        if ($this->isWorker($user)) {
            return $this->customer;
        }

        return null;
    }
}
