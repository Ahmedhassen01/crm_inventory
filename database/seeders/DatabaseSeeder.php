<?php

namespace Database\Seeders;

use App\Models\Branch;
use App\Models\Customer;
use App\Models\Inventory;
use App\Models\Permission;
use App\Models\Product;
use App\Models\PurchaseOrder;
use App\Models\Role;
use App\Models\Setting;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->seedRolesAndPermissions();
        $this->seedSettings();

        // Branches
        $main = Branch::updateOrCreate(
            ['name' => 'Main Branch'],
            [
                'code' => 'MAIN',
                'address' => 'Jimma City',
                'phone' => '+1 555 0100',
                'email' => 'main@example.com',
                'is_active' => true,
            ],
        );

        $west = Branch::updateOrCreate(
            ['name' => 'Westside Branch'],
            [
                'code' => 'WEST',
                'address' => 'Addis Ababa City',
                'phone' => '+1 555 0200',
                'email' => 'west@example.com',
                'is_active' => true,
            ],
        );

        // Demo accounts (password: password)
        $this->makeUser('System Owner', 'superadmin@example.com', User::ROLE_SUPER_ADMIN, null);
        $this->makeUser('Admin User', 'admin@example.com', User::ROLE_ADMIN, $main);
        $this->makeUser('Branch Manager', 'manager@example.com', User::ROLE_MANAGER, $main);
        $employee = $this->makeUser('Sales Employee', 'employee@example.com', User::ROLE_EMPLOYEE, $main);

        // Existing demo staff retained for continuity
        $emp1 = $this->makeUser('Ahmed Hassen', 'ahmed@example.com', User::ROLE_EMPLOYEE, $main, 0);
        $this->makeUser('Mossa Mohamed', 'mossa@example.com', User::ROLE_EMPLOYEE, $west, 0);

        // Customer portal demo account
        $customerUser = $this->makeUser('Demo Customer', 'customer@example.com', User::ROLE_CUSTOMER, null);

        // Products
        $laptop = Product::firstOrCreate(
            ['sku' => 'LAP-001'],
            ['name' => 'Pro Laptop', 'price' => 1200.00],
        );

        $mouse = Product::firstOrCreate(
            ['sku' => 'MOU-002'],
            ['name' => 'Wireless Mouse', 'price' => 25.50],
        );

        // Inventory stock per branch
        Inventory::firstOrCreate(
            ['branch_id' => $main->id, 'product_id' => $laptop->id],
            ['stock_quantity' => 10],
        );

        Inventory::firstOrCreate(
            ['branch_id' => $main->id, 'product_id' => $mouse->id],
            ['stock_quantity' => 50],
        );

        Inventory::firstOrCreate(
            ['branch_id' => $west->id, 'product_id' => $laptop->id],
            ['stock_quantity' => 5],
        );

        // Suppliers and a draft purchase order for the purchasing workspace.
        $supplier = Supplier::firstOrCreate(
            ['name' => 'Global Tech Supplies'],
            [
                'contact_name' => 'Daniel Mekonnen',
                'email' => 'orders@globaltech.example.com',
                'phone' => '+1 555 0300',
                'address' => 'Industrial Park, Addis Ababa',
                'notes' => 'Primary laptop and accessory supplier. Net 30 terms.',
                'is_active' => true,
            ],
        );

        if (! PurchaseOrder::exists()) {
            $purchaseOrder = PurchaseOrder::create([
                'supplier_id' => $supplier->id,
                'branch_id' => $main->id,
                'user_id' => User::where('email', 'admin@example.com')->value('id'),
                'reference' => 'PO-000001',
                'status' => PurchaseOrder::STATUS_DRAFT,
                'total_amount' => 2700.00,
                'notes' => 'Demo replenishment order. Receive it to add stock to the Main Branch.',
            ]);

            $purchaseOrder->items()->create([
                'product_id' => $laptop->id,
                'quantity' => 3,
                'unit_cost' => 900.00,
                'subtotal' => 2700.00,
            ]);
        }

        // Customers
        Customer::firstOrCreate(
            ['email' => 'abdullahi@example.com'],
            [
                'name' => 'Abdullahi Hassen',
                'last_purchase_at' => now()->subDays(10),
            ],
        );

        Customer::firstOrCreate(
            ['email' => 'said@example.com'],
            [
                'name' => 'Said Ahmed (Inactive)',
                'last_purchase_at' => now()->subDays(120),
                'assigned_user_id' => $emp1->id,
            ],
        );

        Customer::firstOrCreate(
            ['email' => 'customer@example.com'],
            [
                'user_id' => $customerUser->id,
                'name' => 'Demo Customer',
                'phone' => '+1 555 0100',
                'last_purchase_at' => now()->subDays(5),
                'assigned_user_id' => $employee->id,
            ],
        );

        // Keep demo logins active and verified.
        User::query()
            ->whereIn('email', [
                'superadmin@example.com',
                'admin@example.com',
                'manager@example.com',
                'employee@example.com',
                'customer@example.com',
                'ahmed@example.com',
                'mossa@example.com',
            ])
            ->update([
                'status' => User::STATUS_ACTIVE,
                'email_verified_at' => now(),
            ]);
    }

    private function seedSettings(): void
    {
        Setting::set(Setting::COMPANY_NAME, 'CRM Inventory');
        Setting::set(Setting::SUPPORT_EMAIL, 'support@example.com');
        Setting::set(Setting::INACTIVE_DAYS, 90);
        Setting::set(Setting::LOW_STOCK_THRESHOLD, 5);
        Setting::set(Setting::DEFAULT_REORDER_LEVEL, 5);
        Setting::set(Setting::TICKET_NOTIFICATIONS, true);
        Setting::set(Setting::INVOICE_FOOTER, 'Thank you for your business. Keep this invoice for your records.');
    }

    private function makeUser(
        string $name,
        string $email,
        string $role,
        ?Branch $branch = null,
        int $kpiScore = 0,
    ): User {
        $user = User::updateOrCreate(
            ['email' => $email],
            [
                'name' => $name,
                'password' => Hash::make('password'),
                'role' => $role,
                'status' => User::STATUS_ACTIVE,
                'branch_id' => $branch?->id,
                'kpi_score' => $kpiScore,
                'email_verified_at' => now(),
            ],
        );

        $user->assignRole($role);

        return $user;
    }

    private function seedRolesAndPermissions(): void
    {
        $roles = [
            User::ROLE_SUPER_ADMIN => ['label' => 'Super Admin', 'description' => 'Unrestricted access to every module.'],
            User::ROLE_ADMIN => ['label' => 'Administrator', 'description' => 'Runs day-to-day company operations.'],
            User::ROLE_MANAGER => ['label' => 'Branch Manager', 'description' => 'Manages a single branch and its team.'],
            User::ROLE_EMPLOYEE => ['label' => 'Sales Employee', 'description' => 'Sells and follows up assigned customers.'],
            User::ROLE_CUSTOMER => ['label' => 'Customer', 'description' => 'Self-service portal access.'],
        ];

        foreach ($roles as $name => $attributes) {
            Role::updateOrCreate(['name' => $name], $attributes);
        }

        $permissions = [
            ['name' => 'dashboard.view', 'label' => 'View dashboard', 'group' => 'dashboard'],
            ['name' => 'users.manage', 'label' => 'Manage users and roles', 'group' => 'users'],
            ['name' => 'branches.manage', 'label' => 'Manage branches', 'group' => 'organization'],
            ['name' => 'products.manage', 'label' => 'Manage products', 'group' => 'catalog'],
            ['name' => 'inventory.manage', 'label' => 'Manage inventory', 'group' => 'inventory'],
            ['name' => 'customers.view', 'label' => 'View customers', 'group' => 'customers'],
            ['name' => 'customers.manage', 'label' => 'Manage customers', 'group' => 'customers'],
            ['name' => 'sales.create', 'label' => 'Create sales', 'group' => 'sales'],
            ['name' => 'sales.view', 'label' => 'View sales', 'group' => 'sales'],
            ['name' => 'sales.refund', 'label' => 'Refund sales', 'group' => 'sales'],
            ['name' => 'reports.view', 'label' => 'View reports', 'group' => 'reports'],
            ['name' => 'settings.manage', 'label' => 'Manage settings', 'group' => 'settings'],
            ['name' => 'audit.view', 'label' => 'View activity log', 'group' => 'audit'],
            ['name' => 'tickets.manage', 'label' => 'Manage support tickets', 'group' => 'support'],
            ['name' => 'tickets.create', 'label' => 'Create support tickets', 'group' => 'support'],
        ];

        foreach ($permissions as $permission) {
            Permission::updateOrCreate(['name' => $permission['name']], $permission);
        }

        $matrix = [
            User::ROLE_ADMIN => array_column($permissions, 'name'),
            User::ROLE_MANAGER => [
                'dashboard.view',
                'products.manage',
                'inventory.manage',
                'customers.view',
                'customers.manage',
                'sales.create',
                'sales.view',
                'reports.view',
                'tickets.manage',
            ],
            User::ROLE_EMPLOYEE => [
                'dashboard.view',
                'customers.view',
                'sales.create',
                'sales.view',
            ],
            User::ROLE_CUSTOMER => [
                'dashboard.view',
                'sales.view',
                'tickets.create',
            ],
        ];

        foreach ($matrix as $roleName => $permissionNames) {
            $role = Role::where('name', $roleName)->firstOrFail();
            $role->permissions()->sync(
                Permission::whereIn('name', $permissionNames)->pluck('id'),
            );
        }
    }
}
