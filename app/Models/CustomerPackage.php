<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CustomerPackage extends Model
{
    protected $fillable = [
        'customer_id', 'package_id', 'branch_id', 'purchase_date',
        'expiry_date', 'total_sessions', 'remaining_sessions', 'price_paid', 'status',
    ];

    protected function casts(): array
    {
        return ['purchase_date' => 'date', 'expiry_date' => 'date', 'price_paid' => 'decimal:2'];
    }

    public function customer()
    {
        return $this->belongsTo(Customer::class);
    }

    public function package()
    {
        return $this->belongsTo(SessionPackage::class, 'package_id');
    }

    public function branch()
    {
        return $this->belongsTo(Branch::class);
    }

    public function usages()
    {
        return $this->hasMany(PackageSessionUsage::class);
    }

    public function isUsable(): bool
    {
        return $this->status === 'active'
            && $this->remaining_sessions > 0
            && $this->expiry_date->endOfDay()->gte(now());
    }
}
