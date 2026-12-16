<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RolesAndPermissionsSeeder extends Seeder
{
    public function run(): void
    {
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        $permissions = [
            // Customers & Groups
            'customers.view', 'customers.create', 'customers.edit', 'customers.delete',
            'groups.manage',
            // Catalog
            'catalog.manage',
            // Invoices & Credit Notes
            'invoices.view', 'invoices.create', 'invoices.edit', 'invoices.void',
            'credit_notes.create',
            // Payments & Receipts
            'payments.record', 'receipts.issue', 'receipts.reprint',
            // Reports & Archive
            'reports.view', 'reports.export',
            // System, Roles & Database Backups
            'settings.manage', 'users.manage', 'roles.manage', 'database.backup',
        ];

        foreach ($permissions as $permission) {
            Permission::firstOrCreate(['name' => $permission, 'guard_name' => 'web']);
        }

        // 1. Super Admin (All permissions via Gate::before)
        $superAdmin = Role::firstOrCreate(['name' => 'Super Admin']);

        // 2. Accountant / Finance Manager
        $accountant = Role::firstOrCreate(['name' => 'Accountant']);
        $accountant->syncPermissions([
            'customers.view', 'customers.create', 'customers.edit', 'groups.manage',
            'catalog.manage',
            'invoices.view', 'invoices.create', 'invoices.edit', 'invoices.void', 'credit_notes.create',
            'payments.record', 'receipts.issue', 'receipts.reprint',
            'reports.view', 'reports.export',
        ]);

        // 3. Sales / Front Desk Staff
        $staff = Role::firstOrCreate(['name' => 'Staff']);
        $staff->syncPermissions([
            'customers.view', 'customers.create', 'customers.edit',
            'invoices.view', 'invoices.create',
            'payments.record', 'receipts.issue', 'receipts.reprint',
        ]);

        // 4. Auditor (Read-Only)
        $auditor = Role::firstOrCreate(['name' => 'Auditor']);
        $auditor->syncPermissions([
            'customers.view', 'invoices.view', 'receipts.reprint', 'reports.view',
        ]);

        // Default Super Admin Account
        $adminUser = User::firstOrCreate(
            ['email' => 'admin@micropro.local'],
            [
                'name' => 'System Administrator',
                'password' => Hash::make('Admin@12345'),
            ]
        );
        $adminUser->assignRole($superAdmin);
    }
}