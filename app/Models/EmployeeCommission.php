<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class EmployeeCommission extends Model
{
    protected $fillable = ['employee_id', 'branch_id', 'invoice_id', 'invoice_item_id', 'commission_amount', 'status', 'paid_at'];

    protected function casts(): array
    {
        return ['commission_amount' => 'decimal:2', 'paid_at' => 'datetime'];
    }

    public function employee()
    {
        return $this->belongsTo(Employee::class);
    }

    public function branch()
    {
        return $this->belongsTo(Branch::class);
    }

    public function invoice()
    {
        return $this->belongsTo(Invoice::class);
    }
}
