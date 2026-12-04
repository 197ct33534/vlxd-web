<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Project extends Model
{
    use HasFactory;
    protected $fillable = [
        'customer_id',
        'name',
        'address',
        'total_invoice',
        'total_paid',
        'total_debt',
        'end_date',
        'credit_limit',
        'credit_days',
    ];

    protected $casts = [
        'credit_limit' => 'decimal:2',
        'credit_days' => 'integer',
        'total_invoice' => 'decimal:2',
        'total_paid' => 'decimal:2',
        'total_debt' => 'decimal:2',
    ];
    /** Nội dung chuyển khoản cố định của công trình, để tự đối soát tiền về. */
    public function paymentCode(): string
    {
        return 'VLXD CT'.$this->id;
    }

    public function customer(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function displayName(): string
    {
        return trim((string) $this->name) ?: (trim((string) $this->address) ?: '—');
    }
    public function invoices()
    {
        return $this->hasMany(Invoice::class);
    }
    public function payments()
    {
        return $this->hasMany(Payment::class);
    }

    public function orders()
    {
        return $this->hasMany(Order::class);
    }
}
