<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CommissionSettlementItem extends Model
{
    use HasFactory;

    protected $fillable = [
        'settlement_id',
        'commission_transaction_id',
        'amount_applied',
    ];

    protected function casts(): array
    {
        return [
            'amount_applied' => 'decimal:2',
        ];
    }

    public function settlement(): BelongsTo
    {
        return $this->belongsTo(CommissionSettlement::class, 'settlement_id');
    }

    public function transaction(): BelongsTo
    {
        return $this->belongsTo(CommissionTransaction::class, 'commission_transaction_id');
    }

    /**
     * @return array<string, mixed>
     */
    public function toArrayFor(): array
    {
        return [
            'id' => $this->id,
            'commission_transaction_id' => $this->commission_transaction_id,
            'booking_number' => $this->transaction?->booking?->booking_number,
            'amount_applied' => $this->amount_applied,
        ];
    }
}
