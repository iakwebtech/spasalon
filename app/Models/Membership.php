<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Membership extends Model
{
    protected $fillable = ['name', 'name_ar', 'duration_type', 'duration_days', 'price', 'discount_percentage', 'benefits', 'is_active'];

    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
            'discount_percentage' => 'decimal:2',
            'benefits' => 'array',
            'is_active' => 'boolean',
        ];
    }
}
