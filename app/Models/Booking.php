<?php

namespace App\Models;

use App\Enums\BookingStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Str;

class Booking extends Model
{
    use HasFactory;

    protected $fillable = [
        'booking_number',
        'service_request_id',
        'customer_id',
        'worker_profile_id',
        'occupation_id',
        'location_id',
        'scheduled_at',
        'status',
        'quoted_amount',
        'final_amount',
        'customer_notes',
        'admin_notes',
        'completed_at',
        'cancelled_at',
        'cancellation_reason',
    ];

    protected function casts(): array
    {
        return [
            'scheduled_at' => 'datetime',
            'status' => BookingStatus::class,
            'quoted_amount' => 'decimal:2',
            'final_amount' => 'decimal:2',
            'completed_at' => 'datetime',
            'cancelled_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Booking $booking): void {
            if (empty($booking->booking_number)) {
                $booking->booking_number = self::generateNumber();
            }
        });
    }

    public static function generateNumber(): string
    {
        do {
            $number = 'BKG-'.now()->format('Ymd').'-'.Str::upper(Str::random(6));
        } while (static::where('booking_number', $number)->exists());

        return $number;
    }

    public function serviceRequest(): BelongsTo
    {
        return $this->belongsTo(ServiceRequest::class, 'service_request_id');
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'customer_id');
    }

    public function workerProfile(): BelongsTo
    {
        return $this->belongsTo(WorkerProfile::class, 'worker_profile_id');
    }

    public function occupation(): BelongsTo
    {
        return $this->belongsTo(Occupation::class, 'occupation_id');
    }

    public function location(): BelongsTo
    {
        return $this->belongsTo(Location::class, 'location_id');
    }

    public function statusHistories(): HasMany
    {
        return $this->hasMany(BookingStatusHistory::class, 'booking_id')->latest('created_at');
    }

    public function assignments(): HasMany
    {
        return $this->hasMany(BookingAssignment::class, 'booking_id')->latest('created_at');
    }

    public function conversation(): HasOne
    {
        return $this->hasOne(Conversation::class, 'booking_id');
    }

    public function review(): HasOne
    {
        return $this->hasOne(Review::class, 'booking_id');
    }

    public function complaints(): HasMany
    {
        return $this->hasMany(Complaint::class, 'booking_id')->latest('created_at');
    }

    public function commissionTransactions(): HasMany
    {
        return $this->hasMany(CommissionTransaction::class, 'booking_id')->latest('created_at');
    }

    public function payments(): HasMany
    {
        return $this->hasMany(BookingPayment::class, 'booking_id')->latest('received_at');
    }

    public function scopeForCustomer(Builder $query, int $customerId): Builder
    {
        return $query->where('customer_id', $customerId);
    }

    public function scopeForWorkerProfile(Builder $query, int $workerProfileId): Builder
    {
        return $query->where('worker_profile_id', $workerProfileId);
    }

    public function isOwnedBy(User $user): bool
    {
        return $this->customer_id === $user->id;
    }

    public function isWorker(User $user): bool
    {
        return $this->worker_profile_id !== null
            && $this->workerProfile !== null
            && $this->workerProfile->user_id === $user->id;
    }

    public function isParticipant(User $user): bool
    {
        return $this->isOwnedBy($user) || $this->isWorker($user) || $user->can('bookings.manage');
    }

    /**
     * Contact details between customer and worker are revealed only once
     * the booking is accepted or later. Before acceptance neither side
     * sees the other's phone/email. Admin sees them only with
     * contacts.view_private (audit-logged by the controller).
     */
    public function contactVisibleTo(User $viewer, bool $adminPrivateAccess = false): bool
    {
        if ($adminPrivateAccess && $viewer->can('bookings.manage') && $viewer->can('contacts.view_private')) {
            return true;
        }

        if (! in_array($this->status->value, ['accepted', 'confirmed', 'in_progress', 'completed'], true)) {
            return false;
        }

        return $this->isOwnedBy($viewer) || $this->isWorker($viewer);
    }

    /**
     * Viewer-scoped projection. Phone/email/address are included only when
     * contactVisibleTo() allows it; the other party's contact is exposed
     * to this viewer, never to anyone else.
     *
     * @return array<string, mixed>
     */
    public function toArrayFor(User $viewer, ?string $locale = null, bool $adminPrivateAccess = false): array
    {
        $locale = $locale ?? app()->getLocale();
        $contactVisible = $this->contactVisibleTo($viewer, $adminPrivateAccess);
        $request = $this->serviceRequest;

        return [
            'id' => $this->id,
            'booking_number' => $this->booking_number,
            'status' => $this->status->value,
            'scheduled_at' => $this->scheduled_at?->toDateTimeString(),
            'quoted_amount' => $this->quoted_amount,
            'final_amount' => $this->final_amount,
            'customer_notes' => $this->customer_notes,
            'admin_notes' => $this->isOwnedBy($viewer) || $this->isWorker($viewer) ? null : $this->admin_notes,
            'completed_at' => $this->completed_at?->toDateTimeString(),
            'cancelled_at' => $this->cancelled_at?->toDateTimeString(),
            'cancellation_reason' => $this->cancellation_reason,
            'occupation' => $this->occupation ? [
                'id' => $this->occupation->id,
                'name' => $this->occupation->localizedName($locale),
            ] : null,
            'location' => $this->location ? [
                'id' => $this->location->id,
                'name' => $this->location->localizedName($locale),
            ] : null,
            'customer' => $this->customer ? [
                'id' => $this->customer->id,
                'name' => $this->customer->name,
                // Own contact is always visible to oneself; the other
                // party's contact only once contactVisibleTo() allows it.
                'phone' => ($this->isOwnedBy($viewer) || $contactVisible) ? $this->customer->phone : null,
                'email' => ($this->isOwnedBy($viewer) || $contactVisible) ? $this->customer->email : null,
            ] : null,
            'worker' => $this->workerProfile ? [
                'id' => $this->workerProfile->id,
                'display_name' => $this->workerProfile->display_name,
                'phone' => ($this->isWorker($viewer) || $contactVisible) ? $this->workerProfile->user?->phone : null,
                'email' => ($this->isWorker($viewer) || $contactVisible) ? $this->workerProfile->user?->email : null,
            ] : null,
            'service_request' => $request ? [
                'id' => $request->id,
                'request_number' => $request->request_number,
                'title' => $request->title,
                'description' => $request->description,
                // Exact address only once contact is visible to this viewer.
                'address_summary' => $contactVisible ? $request->address_summary : null,
            ] : null,
            'created_at' => $this->created_at?->toDateTimeString(),
        ];
    }
}
