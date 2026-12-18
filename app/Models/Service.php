<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Service extends Model
{
    use HasFactory;

    protected $fillable = [
        'category_id',
        'name',
        'name_ar',
        'slug',
        'description',
        'description_ar',
        'duration_minutes',
        'price',
        'discount_price',
        'tax_rate',
        'commission_type',
        'commission_value',
        'required_skill',
        'required_equipment',
        'image',
        'is_package',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
            'discount_price' => 'decimal:2',
            'tax_rate' => 'decimal:2',
            'commission_value' => 'decimal:2',
            'is_package' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    public function category()
    {
        return $this->belongsTo(ServiceCategory::class, 'category_id');
    }

    public function branches()
    {
        return $this->belongsToMany(Branch::class, 'branch_service')
            ->withPivot(['custom_price', 'is_available'])
            ->withTimestamps();
    }

    public function packageItems()
    {
        return $this->belongsToMany(Service::class, 'service_package_items', 'package_service_id', 'included_service_id')
            ->withPivot('quantity')
            ->withTimestamps();
    }

    public function effectivePrice(?int $branchId = null): float
    {
        if ($branchId) {
            $pivot = $this->branches()->where('branch_id', $branchId)->first()?->pivot;
            if ($pivot && $pivot->custom_price !== null) {
                return (float) $pivot->custom_price;
            }
        }

        return (float) ($this->discount_price ?? $this->price);
    }
}
