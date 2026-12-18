<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Customer extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'branch_id',
        'code',
        'name',
        'mobile',
        'email',
        'gender',
        'date_of_birth',
        'address',
        'photo',
        'notes',
        'skin_preferences',
        'hair_preferences',
        'allergies',
        'contraindications',
        'preferred_employee_id',
        'loyalty_points',
        'wallet_balance',
        'referral_code',
        'referred_by',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'date_of_birth' => 'date',
            'wallet_balance' => 'decimal:2',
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

    public function preferredEmployee()
    {
        return $this->belongsTo(Employee::class, 'preferred_employee_id');
    }

    public function appointments()
    {
        return $this->hasMany(Appointment::class);
    }

    public function invoices()
    {
        return $this->hasMany(Invoice::class);
    }

    public function payments()
    {
        return $this->hasMany(Payment::class);
    }

    public function memberships()
    {
        return $this->hasMany(CustomerMembership::class);
    }

    public function packages()
    {
        return $this->hasMany(CustomerPackage::class);
    }

    public function loyaltyTransactions()
    {
        return $this->hasMany(LoyaltyTransaction::class);
    }

    public function walletTransactions()
    {
        return $this->hasMany(WalletTransaction::class);
    }

    public function activeMembership()
    {
        return $this->hasOne(CustomerMembership::class)
            ->where('status', 'active')
            ->whereDate('end_date', '>=', now()->toDateString())
            ->latest('end_date');
    }
}
