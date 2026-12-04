<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Giao dịch tiền vào nhận từ webhook SePay. Đối soát gắn nó với công trình + phiếu thu.
 */
class BankTransferEvent extends Model
{
    public $timestamps = false;

    protected $guarded = ['id'];

    protected $casts = [
        'transaction_at' => 'datetime',
        'created_at' => 'datetime',
        'matched_at' => 'datetime',
        'ignored_at' => 'datetime',
        'amount' => 'integer',
        'debt_before_match' => 'integer',
    ];

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function payment(): BelongsTo
    {
        return $this->belongsTo(Payment::class);
    }

    public function isMatched(): bool
    {
        return $this->payment_id !== null;
    }

    public function isOverpaid(): bool
    {
        return $this->isMatched() && $this->debt_before_match !== null && $this->amount > $this->debt_before_match;
    }
}
