<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Setting extends Model
{
    protected $fillable = ['branch_id', 'group_name', 'key_name', 'value', 'is_encrypted'];

    protected function casts(): array
    {
        return ['is_encrypted' => 'boolean'];
    }

    public static function getValue(string $group, string $key, mixed $default = null, ?int $branchId = null): mixed
    {
        if ($branchId !== null) {
            $branchSetting = static::where('branch_id', $branchId)
                ->where('group_name', $group)
                ->where('key_name', $key)
                ->first();
            if ($branchSetting !== null) {
                return $branchSetting->is_encrypted && $branchSetting->value
                    ? decrypt($branchSetting->value)
                    : $branchSetting->value;
            }
        }

        $global = static::whereNull('branch_id')
            ->where('group_name', $group)
            ->where('key_name', $key)
            ->first();

        if ($global === null) {
            return $default;
        }

        return $global->is_encrypted && $global->value
            ? decrypt($global->value)
            : $global->value;
    }

    public static function setValue(string $group, string $key, mixed $value, ?int $branchId = null, bool $encrypt = false): self
    {
        $stored = $encrypt && $value !== null && $value !== '' ? encrypt((string) $value) : $value;

        return static::updateOrCreate(
            ['branch_id' => $branchId, 'group_name' => $group, 'key_name' => $key],
            ['value' => is_array($stored) ? json_encode($stored) : $stored, 'is_encrypted' => $encrypt]
        );
    }
}
