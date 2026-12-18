<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CustomerMembership extends Model
{
    protected $fillable = ['customer_id', 'membership_id', 'branch_id', 'start_date', 'end_date', 'price_paid', 'status'];

    protected function casts(): array
    {
        return ['start_date' => 'date', 'end_date' => 'date', 'price_paid' => 'decimal:2'];
    }

    public function customer()
    {
        return $this->belongsTo(Customer::class);
    }

    public function membership()
    {
        return $this->belongsTo(Membership::class);
    }

    public function branch()
    {
        return $this->belongsTo(Branch::class);
    }
}
