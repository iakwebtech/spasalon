<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PackageSessionUsage extends Model
{
    protected $fillable = ['customer_package_id', 'appointment_id', 'invoice_id', 'sessions_used', 'used_at', 'notes'];

    protected function casts(): array
    {
        return ['used_at' => 'datetime'];
    }

    public function customerPackage()
    {
        return $this->belongsTo(CustomerPackage::class);
    }
}
