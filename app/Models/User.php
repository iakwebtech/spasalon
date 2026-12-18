<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, HasRoles, Notifiable;

    protected $fillable = [
        'branch_id',
        'name',
        'email',
        'phone',
        'avatar',
        'locale',
        'theme',
        'printer_preference',
        'is_active',
        'last_login_at',
        'password',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'last_login_at' => 'datetime',
            'printer_preference' => 'array',
            'is_active' => 'boolean',
            'password' => 'hashed',
        ];
    }

    public function branch()
    {
        return $this->belongsTo(Branch::class);
    }

    public function branches()
    {
        return $this->belongsToMany(Branch::class, 'branch_user')
            ->withPivot('is_default')
            ->withTimestamps();
    }

    public function employee()
    {
        return $this->hasOne(Employee::class);
    }

    public function customer()
    {
        return $this->hasOne(Customer::class);
    }

    public function hasGlobalBranchAccess(): bool
    {
        return $this->hasAnyRole(['Super Admin', 'Business Owner']);
    }

    public function accessibleBranchIds(): array
    {
        if ($this->hasGlobalBranchAccess()) {
            return Branch::pluck('id')->all();
        }

        $ids = $this->branches()->pluck('branches.id')->all();
        if ($this->branch_id && ! in_array($this->branch_id, $ids, true)) {
            $ids[] = $this->branch_id;
        }

        return $ids;
    }

    public function canAccessBranch(?int $branchId): bool
    {
        if ($branchId === null) {
            return $this->hasGlobalBranchAccess();
        }

        return in_array($branchId, $this->accessibleBranchIds(), true);
    }
}
