<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class EquipmentMaintenance extends Model
{
    protected $fillable = ['equipment_id', 'maintenance_date', 'description', 'cost', 'performed_by', 'next_due_date'];

    protected function casts(): array
    {
        return ['maintenance_date' => 'date', 'next_due_date' => 'date', 'cost' => 'decimal:2'];
    }

    public function equipment()
    {
        return $this->belongsTo(Equipment::class);
    }
}
