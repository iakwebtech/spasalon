<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LoyaltyTransaction extends Model
{
    protected $fillable = ['customer_id', 'invoice_id', 'type', 'points', 'balance_after', 'description', 'created_by'];

    public function customer()
    {
        return $this->belongsTo(Customer::class);
    }
}
