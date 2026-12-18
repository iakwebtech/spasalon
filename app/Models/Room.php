<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Room extends Model
{
    protected $fillable = ['branch_id', 'name', 'room_number', 'type', 'capacity', 'status', 'is_active'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    public function branch()
    {
        return $this->belongsTo(Branch::class);
    }

    public function equipment()
    {
        return $this->hasMany(Equipment::class);
    }

    public function appointmentServices()
    {
        return $this->hasMany(AppointmentService::class);
    }
}
