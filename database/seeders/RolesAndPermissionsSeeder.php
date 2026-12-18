<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RolesAndPermissionsSeeder extends Seeder
{
    public function run(): void
    {
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        $permissions = [
            'dashboard.view',
            'branches.view', 'branches.manage',
            'customers.view', 'customers.create', 'customers.edit', 'customers.delete', 'customers.export', 'customers.sensitive',
            'services.view', 'services.manage',
            'appointments.view', 'appointments.create', 'appointments.edit', 'appointments.cancel',
            'pos.access', 'pos.discount', 'pos.refund', 'pos.cancel_invoice', 'pos.cash_drawer',
            'employees.view', 'employees.manage', 'employees.attendance', 'employees.commissions',
            'rooms.view', 'rooms.manage',
            'inventory.view', 'inventory.manage', 'suppliers.manage',
            'memberships.view', 'memberships.manage', 'loyalty.manage', 'wallet.manage',
            'expenses.view', 'expenses.create', 'expenses.approve',
            'accounting.view', 'reports.view', 'reports.export',
            'coupons.manage', 'notifications.manage', 'settings.manage',
            'portal.access',
        ];

        foreach ($permissions as $perm) {
            Permission::firstOrCreate(['name' => $perm, 'guard_name' => 'web']);
        }

        $roles = [
            'Super Admin' => $permissions,
            'Business Owner' => $permissions,
            'Branch Manager' => array_diff($permissions, ['settings.manage']),
            'Receptionist' => [
                'dashboard.view', 'branches.view', 'customers.view', 'customers.create', 'customers.edit',
                'services.view', 'appointments.view', 'appointments.create', 'appointments.edit', 'appointments.cancel',
                'pos.access', 'pos.discount', 'pos.cash_drawer', 'rooms.view', 'memberships.view', 'wallet.manage',
            ],
            'Spa Therapist' => [
                'dashboard.view', 'appointments.view', 'services.view', 'rooms.view', 'employees.attendance',
            ],
            'Beautician' => [
                'dashboard.view', 'appointments.view', 'services.view', 'rooms.view', 'employees.attendance',
            ],
            'Hair Stylist' => [
                'dashboard.view', 'appointments.view', 'services.view', 'rooms.view', 'employees.attendance',
            ],
            'Accountant' => [
                'dashboard.view', 'branches.view', 'expenses.view', 'expenses.create', 'expenses.approve',
                'accounting.view', 'reports.view', 'reports.export', 'employees.commissions', 'pos.refund',
            ],
            'Inventory Manager' => [
                'dashboard.view', 'branches.view', 'inventory.view', 'inventory.manage', 'suppliers.manage', 'reports.view',
            ],
            'Customer' => [
                'portal.access',
            ],
        ];

        foreach ($roles as $roleName => $rolePermissions) {
            $role = Role::firstOrCreate(['name' => $roleName, 'guard_name' => 'web']);
            $role->syncPermissions($rolePermissions);
        }
    }
}
