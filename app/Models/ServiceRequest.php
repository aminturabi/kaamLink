<?php

namespace App\Models;

use App\Enums\ServiceRequestStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class ServiceRequest extends Model
{
    use HasFactory;

    protected $fillable = [
        'request_number',
        'customer_id',
        'occupation_id',
        'location_id',
        'preferred_worker_profile_id',
        'title',
        'description',
        'address_summary',
        'preferred_date',
        'preferred_time_slot',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'preferred_date' => 'date',
            'status' => ServiceRequestStatus::class,
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (ServiceRequest $request): void {
            if (empty($request->request_number)) {
                $request->request_number = self::generateNumber();
            }
        });
    }

    public static function generateNumber(): string
    {
        do {
            $number = 'REQ-'.now()->format('Ymd').'-'.Str::upper(Str::random(6));
        } while (static::where('request_number', $number)->exists());

        return $number;
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'customer_id');
    }

    public function occupation(): BelongsTo
    {
        return $this->belongsTo(Occupation::class, 'occupation_id');
    }

    public function location(): BelongsTo
    {
        return $this->belongsTo(Location::class, 'location_id');
    }

    public function preferredWorker(): BelongsTo
    {
        return $this->belongsTo(WorkerProfile::class, 'preferred_worker_profile_id');
    }

    public function attachments(): HasMany
    {
        return $this->hasMany(ServiceRequestAttachment::class, 'service_request_id')->latest('created_at');
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class, 'service_request_id')->latest('created_at');
    }

    public function assignments(): HasMany
    {
        return $this->hasMany(BookingAssignment::class, 'service_request_id')->latest('created_at');
    }

    public function activeBooking(): ?Booking
    {
        return $this->bookings()
            ->whereIn('status', ['pending', 'accepted', 'confirmed', 'in_progress'])
            ->first();
    }

    public function scopeForCustomer(Builder $query, int $customerId): Builder
    {
        return $query->where('customer_id', $customerId);
    }

    /**
     * Incoming requests relevant to a worker: directly selected, or open
     * requests matching one of the worker's active occupations AND one of
     * their active locations. Documented matching model (Phase 5).
     */
    public function scopeIncomingForWorker(Builder $query, WorkerProfile $worker): Builder
    {
        $occupationIds = $worker->occupations()
            ->wherePivot('is_active', true)
            ->pluck('occupations.id')
            ->all();
        $locationIds = $worker->locations()
            ->wherePivot('is_active', true)
            ->pluck('locations.id')
            ->all();

        return $query->where('status', ServiceRequestStatus::Open)
            ->where(function (Builder $q) use ($worker, $occupationIds, $locationIds): void {
                $q->where('preferred_worker_profile_id', $worker->id);
                if ($occupationIds !== [] && $locationIds !== []) {
                    $q->orWhere(function (Builder $inner) use ($occupationIds, $locationIds): void {
                        $inner->whereNull('preferred_worker_profile_id')
                            ->whereIn('occupation_id', $occupationIds)
                            ->whereIn('location_id', $locationIds);
                    });
                }
            });
    }

    public function isOwnedBy(User $user): bool
    {
        return $this->customer_id === $user->id;
    }

    public function isAdmin(User $user): bool
    {
        return $user->can('bookings.manage');
    }

    /**
     * The worker currently attached to this request, if any: the active
     * booking's worker, else the customer's preferred worker.
     */
    public function attachedWorkerProfile(): ?WorkerProfile
    {
        $booking = $this->activeBooking();

        return $booking?->workerProfile ?? $this->preferredWorker;
    }

    /**
     * Private data (exact address + customer contact) is visible only to
     * the customer, the attached worker once a booking is accepted or
     * later, and permission-gated admin (audit-logged by the controller).
     */
    public function privateVisibleTo(User $viewer, bool $adminPrivateAccess = false): bool
    {
        if ($this->isOwnedBy($viewer)) {
            return true;
        }

        if ($adminPrivateAccess && $this->isAdmin($viewer) && $viewer->can('contacts.view_private')) {
            return true;
        }

        $booking = $this->activeBooking();

        return $booking !== null
            && $booking->workerProfile !== null
            && $booking->workerProfile->user_id === $viewer->id
            && in_array($booking->status->value, ['accepted', 'confirmed', 'in_progress', 'completed'], true);
    }

    /**
     * Viewer-scoped projection. Never exposes address_summary or customer
     * phone/email unless privateVisibleTo() allows it.
     *
     * @return array<string, mixed>
     */
    public function toArrayFor(User $viewer, ?string $locale = null, bool $adminPrivateAccess = false): array
    {
        $locale = $locale ?? app()->getLocale();
        $private = $this->privateVisibleTo($viewer, $adminPrivateAccess);
        $worker = $this->attachedWorkerProfile();

        return [
            'id' => $this->id,
            'request_number' => $this->request_number,
            'title' => $this->title,
            'description' => $this->description,
            'status' => $this->status->value,
            'preferred_date' => $this->preferred_date?->toDateString(),
            'preferred_time_slot' => $this->preferred_time_slot,
            'occupation' => $this->occupation ? [
                'id' => $this->occupation->id,
                'name' => $this->occupation->localizedName($locale),
            ] : null,
            'location' => $this->location ? [
                'id' => $this->location->id,
                'name' => $this->location->localizedName($locale),
            ] : null,
            'preferred_worker' => $worker ? [
                'id' => $worker->id,
                'display_name' => $worker->display_name,
            ] : null,
            'address_summary' => $private ? $this->address_summary : null,
            'customer' => $private && $this->customer ? [
                'name' => $this->customer->name,
                'phone' => $this->customer->phone,
                'email' => $this->customer->email,
            ] : null,
            'has_attachments' => $this->relationLoaded('attachments') ? $this->attachments->isNotEmpty() : null,
            'created_at' => $this->created_at?->toDateTimeString(),
        ];
    }
}
