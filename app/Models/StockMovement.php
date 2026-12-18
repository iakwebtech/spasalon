<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StockMovement extends Model
{
    protected $fillable = ['branch_id', 'product_id', 'type', 'quantity', 'reference_type', 'reference_id', 'notes', 'created_by'];

    protected function casts(): array
    {
        return ['quantity' => 'decimal:2'];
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
