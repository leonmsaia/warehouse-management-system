<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;

class RolePermissionSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Reset cached roles and permissions
        app()[\Spatie\Permission\PermissionRegistrar::class]->forgetCachedPermissions();

        // Create permissions
        $permissions = [
            // Products
            'view products', 'create products', 'edit products', 'delete products',
            // Customers
            'view customers', 'create customers', 'edit customers', 'delete customers',
            // Suppliers
            'view suppliers', 'create suppliers', 'edit suppliers', 'delete suppliers',
            // Warehouses
            'view warehouses', 'create warehouses', 'edit warehouses', 'delete warehouses',
            // Stock
            'view stock', 'adjust stock', 'transfer stock',
            // Sales
            'view sales orders', 'create sales orders', 'edit sales orders', 'confirm sales orders', 'delete sales orders',
            'view shipments', 'create shipments', 'ship shipments',
            // Purchases
            'view purchase orders', 'create purchase orders', 'edit purchase orders', 'confirm purchase orders',
            'view receipts', 'create receipts', 'receive receipts',
            // Users
            'view users', 'create users', 'edit users', 'delete users',
        ];

        foreach ($permissions as $permission) {
            Permission::firstOrCreate(['name' => $permission]);
        }

        // Create roles
        $admin = Role::firstOrCreate(['name' => 'admin']);
        $manager = Role::firstOrCreate(['name' => 'manager']);
        $operator = Role::firstOrCreate(['name' => 'operator']);

        // Assign all permissions to admin
        $admin->givePermissionTo(Permission::all());

        // Manager: all except user management
        $managerPermissions = Permission::whereNotIn('name', [
            'view users', 'create users', 'edit users', 'delete users'
        ])->get();
        $manager->givePermissionTo($managerPermissions);

        // Operator: can create and perform warehouse operations, cannot delete issued docs
        $operatorPermissions = Permission::whereIn('name', [
            'view products', 'view customers', 'view suppliers', 'view warehouses',
            'view stock', 'adjust stock', 'transfer stock',
            'view sales orders', 'create sales orders', 'edit sales orders', 'confirm sales orders',
            'view shipments', 'create shipments', 'ship shipments',
            'view purchase orders', 'create purchase orders', 'edit purchase orders', 'confirm purchase orders',
            'view receipts', 'create receipts', 'receive receipts',
        ])->get();
        $operator->givePermissionTo($operatorPermissions);
    }
}

