<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Refund extends Model
{
    protected $fillable = [
        'invoice_id', 'branch_id', 'customer_id', 'amount',
        'refund_method', 'reason', 'processed_by', 'refund_date',
    ];

    protected function casts(): array
    {
        return ['amount' => 'decimal:2', 'refund_date' => 'datetime'];
    }

    public function invoice()
    {
        return $this->belongsTo(Invoice::class);
    }

    public function branch()
    {
        return $this->belongsTo(Branch::class);
    }

    public function customer()
    {
        return $this->belongsTo(Customer::class);
    }
}
