<?php

namespace App\Models;

use App\Enums\ComplaintCategory;
use App\Enums\ComplaintStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Complaint extends Model
{
    use HasFactory;

    protected $fillable = [
        'booking_id',
        'filed_by',
        'category',
        'description',
        'status',
        'admin_notes',
        'resolved_at',
        'resolved_by',
    ];

    protected function casts(): array
    {
        return [
            'category' => ComplaintCategory::class,
            'status' => ComplaintStatus::class,
            'resolved_at' => 'datetime',
        ];
    }

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class, 'booking_id');
    }

    public function filer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'filed_by');
    }

    public function resolver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'resolved_by');
    }

    public function isFiledBy(User $user): bool
    {
        return $this->filed_by === $user->id;
    }

    /** The other booking participant (the person the complaint was not filed by). */
    public function otherParticipant(User $user): ?User
    {
        $booking = $this->booking;

        if ($booking === null) {
            return null;
        }

        if ($booking->isOwnedBy($user)) {
            return $booking->workerProfile?->user;
        }

        if ($booking->isWorker($user)) {
            return $booking->customer;
        }

        return null;
    }

    /**
     * Viewer-scoped projection. Complaints are never public. Admin notes
     * (the resolution) are shown to participants only once the complaint
     * is resolved or rejected; while it is open/under review only admins
     * see them. No phone, email, or address is ever included.
     *
     * @return array<string, mixed>
     */
    public function toArrayFor(User $viewer): array
    {
        $isAdmin = $viewer->can('complaints.manage');
        $showAdminNotes = $isAdmin || $this->status->isTerminal();

        return [
            'id' => $this->id,
            'booking_id' => $this->booking_id,
            'booking_number' => $this->booking?->booking_number,
            'filed_by_name' => $this->filer?->name,
            'category' => $this->category->value,
            'description' => $this->description,
            'status' => $this->status->value,
            'admin_notes' => $showAdminNotes ? $this->admin_notes : null,
            'resolved_at' => $this->resolved_at?->toDateTimeString(),
            'created_at' => $this->created_at?->toDateTimeString(),
        ];
    }
}
