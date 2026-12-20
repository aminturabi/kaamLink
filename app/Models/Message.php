<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Message extends Model
{
    use HasFactory;

    protected $fillable = [
        'conversation_id',
        'sender_id',
        'body',
        'read_at',
    ];

    protected function casts(): array
    {
        return [
            'read_at' => 'datetime',
        ];
    }

    public function conversation(): BelongsTo
    {
        return $this->belongsTo(Conversation::class, 'conversation_id');
    }

    public function sender(): BelongsTo
    {
        return $this->belongsTo(User::class, 'sender_id');
    }

    /**
     * Viewer-scoped projection. No phone/email/address is ever attached
     * to a message — only the sender's display name and role, which the
     * other participant is already allowed to see.
     *
     * @return array<string, mixed>
     */
    public function toArrayFor(?Conversation $conversation = null): array
    {
        $sender = $this->sender;
        $conversation ??= $this->conversation;

        $role = 'customer';
        if ($conversation !== null && $sender !== null && $conversation->isWorker($sender)) {
            $role = 'worker';
        }

        return [
            'id' => $this->id,
            'sender_id' => $this->sender_id,
            'sender_name' => $sender?->name,
            'sender_role' => $role,
            'body' => $this->body,
            'read_at' => $this->read_at?->toDateTimeString(),
            'created_at' => $this->created_at?->toDateTimeString(),
        ];
    }
}
