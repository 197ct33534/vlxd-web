<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

class Customer extends Model
{
    use HasFactory;
    protected $fillable = ['name', 'address', 'phone', 'email', 'status', 'credit_limit', 'credit_days'];

    protected $casts = [
        'credit_limit' => 'decimal:2',
        'credit_days' => 'integer',
    ];

    public function projects()
    {
        return $this->hasMany(Project::class);
    }

    public function advances()
    {
        return $this->hasMany(CustomerAdvance::class);
    }

    public function advanceReceipts()
    {
        return $this->advances()->where('payment_method', '!=', Payment::DEBT_ADJUSTMENT);
    }

    public function projectReceipts()
    {
        return $this->hasManyThrough(Payment::class, Project::class)->receipts();
    }

    public function scopeWithAccountTotals(Builder $query): Builder
    {
        return $query->withSum('projects as account_invoiced', 'total_invoice')
            ->withSum('projects as account_project_paid', 'total_paid')
            ->withSum('advances as account_advanced', 'amount');
    }

    public function accountBalance(): float
    {
        return round((float) $this->account_invoiced - (float) $this->account_project_paid - (float) $this->account_advanced, 2);
    }

    public static function totalOutstandingDebt(): float
    {
        // Tổng hợp riêng từng nguồn để không nhân số tiền khi khách có nhiều công trình và khoản ứng.
        $projects = Project::query()->groupBy('customer_id')
            ->selectRaw('customer_id, SUM(total_invoice) AS invoiced, SUM(total_paid) AS paid');
        $advances = CustomerAdvance::query()->groupBy('customer_id')
            ->selectRaw('customer_id, SUM(amount) AS advanced');
        $accounts = static::query()
            ->leftJoinSub($projects, 'p', 'p.customer_id', '=', 'customers.id')
            ->leftJoinSub($advances, 'a', 'a.customer_id', '=', 'customers.id')
            ->selectRaw('COALESCE(p.invoiced, 0) - COALESCE(p.paid, 0) - COALESCE(a.advanced, 0) AS balance');

        return (float) DB::query()->fromSub($accounts, 'accounts')
            ->where('balance', '>', 0)->sum('balance');
    }

    public function invoices()
    {
        return $this->hasManyThrough(Invoice::class, Project::class);
    }

    public function orders()
    {
        return $this->hasMany(Order::class);
    }

    public function pushSubscriptions(): \Illuminate\Database\Eloquent\Relations\MorphMany
    {
        return $this->morphMany(PushSubscription::class, 'subscriber');
    }
}
