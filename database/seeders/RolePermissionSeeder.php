<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\Role;
use App\Models\Permission;

class RolePermissionSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Create permissions
        $permissions = [
            // User Management
            ['name' => 'users.view', 'display_name' => 'View Users', 'description' => 'View user list and details', 'category' => 'users'],
            ['name' => 'users.create', 'display_name' => 'Create Users', 'description' => 'Create new users', 'category' => 'users'],
            ['name' => 'users.edit', 'display_name' => 'Edit Users', 'description' => 'Edit user information', 'category' => 'users'],
            ['name' => 'users.delete', 'display_name' => 'Delete Users', 'description' => 'Delete users from system', 'category' => 'users'],
            ['name' => 'users.manage_roles', 'display_name' => 'Manage User Roles', 'description' => 'Assign and remove user roles', 'category' => 'users'],

            // Product Management
            ['name' => 'products.view', 'display_name' => 'View Products', 'description' => 'View product list and details', 'category' => 'products'],
            ['name' => 'products.create', 'display_name' => 'Create Products', 'description' => 'Create new products', 'category' => 'products'],
            ['name' => 'products.edit', 'display_name' => 'Edit Products', 'description' => 'Edit product information', 'category' => 'products'],
            ['name' => 'products.delete', 'display_name' => 'Delete Products', 'description' => 'Delete products from system', 'category' => 'products'],

            // Sales Management
            ['name' => 'sales.view', 'display_name' => 'View Sales', 'description' => 'View sales history and details', 'category' => 'sales'],
            ['name' => 'sales.create', 'display_name' => 'Process Sales', 'description' => 'Process new sales transactions', 'category' => 'sales'],
            ['name' => 'sales.refund', 'display_name' => 'Process Refunds', 'description' => 'Process sales refunds', 'category' => 'sales'],
            ['name' => 'sales.hold', 'display_name' => 'Hold Sales', 'description' => 'Hold and resume sales transactions', 'category' => 'sales'],

            // Customer Management
            ['name' => 'customers.view', 'display_name' => 'View Customers', 'description' => 'View customer list and details', 'category' => 'customers'],
            ['name' => 'customers.create', 'display_name' => 'Create Customers', 'description' => 'Create new customers', 'category' => 'customers'],
            ['name' => 'customers.edit', 'display_name' => 'Edit Customers', 'description' => 'Edit customer information', 'category' => 'customers'],
            ['name' => 'customers.delete', 'display_name' => 'Delete Customers', 'description' => 'Delete customers from system', 'category' => 'customers'],

            // Inventory Management
            ['name' => 'inventory.view', 'display_name' => 'View Inventory', 'description' => 'View inventory levels and stock', 'category' => 'inventory'],
            ['name' => 'inventory.adjust', 'display_name' => 'Adjust Inventory', 'description' => 'Make inventory adjustments', 'category' => 'inventory'],
            ['name' => 'inventory.transfer', 'display_name' => 'Transfer Stock', 'description' => 'Transfer stock between locations', 'category' => 'inventory'],

            // Reports
            ['name' => 'reports.sales', 'display_name' => 'Sales Reports', 'description' => 'View sales reports and analytics', 'category' => 'reports'],
            ['name' => 'reports.inventory', 'display_name' => 'Inventory Reports', 'description' => 'View inventory reports', 'category' => 'reports'],
            ['name' => 'reports.financial', 'display_name' => 'Financial Reports', 'description' => 'View financial reports and analytics', 'category' => 'reports'],

            // System Settings
            ['name' => 'settings.view', 'display_name' => 'View Settings', 'description' => 'View system settings', 'category' => 'settings'],
            ['name' => 'settings.edit', 'display_name' => 'Edit Settings', 'description' => 'Modify system settings', 'category' => 'settings'],
            ['name' => 'stores.manage', 'display_name' => 'Manage Stores', 'description' => 'Create and manage stores', 'category' => 'settings'],
        ];

        foreach ($permissions as $permission) {
            Permission::firstOrCreate(['name' => $permission['name']], $permission);
        }

        // Create roles
        $adminRole = Role::firstOrCreate(['name' => 'admin'], [
            'display_name' => 'Administrator',
            'description' => 'Full system access with all permissions'
        ]);

        $managerRole = Role::firstOrCreate(['name' => 'manager'], [
            'display_name' => 'Manager',
            'description' => 'Store management with limited administrative access'
        ]);

        $cashierRole = Role::firstOrCreate(['name' => 'cashier'], [
            'display_name' => 'Cashier',
            'description' => 'Point of sale operations with basic access'
        ]);

        // Assign permissions to roles
        // Admin gets all permissions
        $adminRole->permissions()->sync(Permission::all()->pluck('id'));

        // Manager permissions
        $managerPermissions = Permission::whereIn('name', [
            'products.view', 'products.create', 'products.edit',
            'sales.view', 'sales.create', 'sales.refund', 'sales.hold',
            'customers.view', 'customers.create', 'customers.edit',
            'inventory.view', 'inventory.adjust', 'inventory.transfer',
            'reports.sales', 'reports.inventory',
            'settings.view'
        ])->pluck('id');
        $managerRole->permissions()->sync($managerPermissions);

        // Cashier permissions
        $cashierPermissions = Permission::whereIn('name', [
            'products.view',
            'sales.view', 'sales.create', 'sales.hold',
            'customers.view', 'customers.create',
            'inventory.view'
        ])->pluck('id');
        $cashierRole->permissions()->sync($cashierPermissions);
    }
}
