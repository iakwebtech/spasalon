<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Employee extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'branch_id',
        'employee_code',
        'designation',
        'specialization',
        'skills',
        'joining_date',
        'salary',
        'commission_type',
        'commission_rate',
        'product_commission_rate',
        'working_hours',
        'weekly_holidays',
        'photo',
        'is_available',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'skills' => 'array',
            'working_hours' => 'array',
            'weekly_holidays' => 'array',
            'joining_date' => 'date',
            'salary' => 'decimal:2',
            'commission_rate' => 'decimal:2',
            'product_commission_rate' => 'decimal:2',
            'is_available' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function branch()
    {
        return $this->belongsTo(Branch::class);
    }

    public function services()
    {
        return $this->belongsToMany(Service::class, 'employee_service')
            ->withPivot(['commission_type', 'commission_value'])
            ->withTimestamps();
    }

    public function attendances()
    {
        return $this->hasMany(Attendance::class);
    }

    public function leaves()
    {
        return $this->hasMany(Leave::class);
    }

    public function commissions()
    {
        return $this->hasMany(EmployeeCommission::class);
    }
}
