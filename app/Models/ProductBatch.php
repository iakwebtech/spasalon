<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ProductBatch extends Model
{
    protected $fillable = ['branch_id', 'product_id', 'batch_number', 'quantity', 'expiry_date', 'purchase_price'];

    protected function casts(): array
    {
        return ['quantity' => 'decimal:2', 'expiry_date' => 'date', 'purchase_price' => 'decimal:2'];
    }

    public function branch()
    {
        return $this->belongsTo(Branch::class);
    }

    public function product()
    {
        return $this->belongsTo(Product::class);
    }
}
