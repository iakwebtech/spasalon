<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SessionPackage extends Model
{
    protected $fillable = ['name', 'name_ar', 'service_id', 'total_sessions', 'price', 'validity_days', 'is_active'];

    protected function casts(): array
    {
        return ['price' => 'decimal:2', 'is_active' => 'boolean'];
    }

    public function service()
    {
        return $this->belongsTo(Service::class);
    }
}
