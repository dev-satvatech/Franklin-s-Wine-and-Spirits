<?php

namespace App\Services\Access;

use App\Models\Role;

/**
 * The permissions and roles the application comes with. A permission only does something where code asks for it, so a new
 * feature adds its permissions here, and a migration that calls AccessSync puts them in the database. Who has which
 * permission is then up to the Admin Panel. See docs/roles-and-permissions.md.
 */
class PermissionCatalog
{
    /** May sign in to the Admin Panel. Everyone who may is "staff" to the rest of the code (User::isStaff()). */
    public const PORTAL = 'portal.access';

    /** module => [label, [action => label]]. A permission's name is "module.action". */
    public const MODULES = [
        'portal' => ['Admin Panel', ['access' => 'Sign in to the Admin Panel']],
        'orders' => ['Orders', [
            'view' => 'View orders',
            'process' => 'Move orders to the next status and choose the delivery method',
            'edit' => 'Edit orders',
            'cancel' => 'Cancel orders',
            'notes' => 'Write notes on orders',
            'refund' => 'Refund orders',
            'export' => 'Export orders as a CSV file',
        ]],
        'customers' => ['Customers', [
            'view' => 'View customers',
            'manage' => 'Set passwords, send links and block customers',
        ]],
        'reports' => ['Reports', [
            'view' => 'View reports',
            'payments' => 'View the Payments & tax report',
            'export' => 'Export reports as CSV files',
        ]],
        'products' => ['Products', ['view' => 'View products', 'edit' => 'Edit products']],
        'departments' => ['Departments', [
            'view' => 'View departments', 'create' => 'Add departments', 'edit' => 'Edit departments', 'delete' => 'Delete departments',
        ]],
        'categories' => ['Categories', [
            'view' => 'View categories', 'create' => 'Add categories', 'edit' => 'Edit categories', 'delete' => 'Delete categories',
        ]],
        'tags' => ['Tags', ['view' => 'View tags', 'create' => 'Add tags', 'edit' => 'Edit tags', 'delete' => 'Delete tags']],
        'brands' => ['Brands', ['view' => 'View brands', 'create' => 'Add brands', 'edit' => 'Edit brands', 'delete' => 'Delete brands']],
        'coupons' => ['Coupons', [
            'view' => 'View coupons', 'create' => 'Add coupons', 'edit' => 'Edit coupons', 'delete' => 'Delete coupons',
        ]],
        'events' => ['Tastings & Events', [
            'view' => 'View events',
            'create' => 'Add events',
            'edit' => 'Edit, cancel and restore events',
            'delete' => 'Delete events',
            'guests' => 'Manage guest lists and email guests',
            'settings' => 'Change the event settings',
        ]],
        'reviews' => ['Reviews', ['view' => 'View reviews', 'manage' => 'Add, edit, approve and delete reviews']],
        'event-inquiries' => ['Weddings & Parties inquiries', [
            'view' => 'View inquiries', 'manage' => 'Change the status, write and email notes', 'delete' => 'Delete inquiries',
        ]],
        'delivery-claims' => ['Delivery & Shipping Claims', [
            'view' => 'View claims', 'manage' => 'Change the status, write and email notes', 'delete' => 'Delete claims',
        ]],
        'notifications' => ['Notifications', [
            'announcements' => 'Manage staff announcements',
            'website' => 'Manage website notifications',
            'types' => 'Choose who is notified about what',
        ]],
        'sms' => ['SMS notifications', [
            'view' => 'View subscribers and sent messages',
            'send' => 'Send messages, manage templates and subscribers',
        ]],
        'storefront' => ['Storefront', [
            'pages' => 'Manage pages and banners',
            'hours' => 'Change hours and delivery',
            'settings' => 'Change the store settings',
        ]],
        'storeback' => ['Storeback', [
            'settings' => 'Change the Storeback settings',
            'integrations' => 'Change third-party integrations',
            'emails' => 'Edit the emails the website sends',
            'email-settings' => 'Change the sender and mail server',
            'login-logs' => 'View login logs',
            'delete-login-logs' => 'Delete login logs',
        ]],
        'access' => ['Staff & roles', [
            'view-staff' => 'View staff',
            'assign-roles' => 'Give and remove staff roles',
            'view-roles' => 'View roles and permissions',
            'manage-roles' => 'Create, edit and delete roles',
            'manage-permissions' => 'Create, edit and delete permissions',
        ]],
        'account' => ['Customer account', [
            'orders' => 'See their own orders',
            'addresses' => 'Manage their own addresses',
            'wishlist' => 'Use a wishlist',
            'reviews' => 'Write product reviews',
            'claims' => 'See their own claims',
        ]],
    ];

    /** Built-in roles, strongest first: name => [label, description]. They can't be deleted. */
    public const ROLES = [
        Role::SUPER_ADMIN => ['Super Admin', 'Full access to everything, including roles and permissions.'],
        Role::ADMIN => ['Admin', 'Runs the store: orders, catalog, customers, settings and staff roles.'],
        Role::SHOP_MANAGER => ['Shop manager', 'Daily work on orders, products, events and inquiries.'],
        Role::STAFF => ['Staff', 'Moves orders along, answers inquiries and handles event guests.'],
        Role::CUSTOMER => ['Customer', 'Their own account on the website. Every account has this role.'],
    ];

    /** @return array<string, array{module: string, label: string}> by permission name */
    public static function permissions(): array
    {
        $permissions = [];
        foreach (self::MODULES as $module => [, $actions]) {
            foreach ($actions as $action => $label) {
                $permissions["{$module}.{$action}"] = ['module' => $module, 'label' => $label];
            }
        }

        return $permissions;
    }

    /** The words for a module. One that only custom permissions use has the words of its own name. */
    public static function moduleLabel(string $module): string
    {
        return self::MODULES[$module][0] ?? ucfirst(str_replace('-', ' ', $module));
    }

    /** The permission without which this one does nothing, because the pages around it are closed. Follows routes/backend.php. */
    public static function needs(string $name): ?string
    {
        $needed = match ($name) {
            'storeback.delete-login-logs' => 'storeback.login-logs',
            'access.assign-roles' => 'access.view-staff',
            'access.manage-roles', 'access.manage-permissions' => 'access.view-roles',
            default => explode('.', $name)[0].'.view',
        };
        $all = self::permissions();

        return $needed !== $name && isset($all[$name], $all[$needed]) ? $needed : null;
    }

    /**
     * What a built-in role starts with. Only used for permissions that are new to the database: after that, the Admin
     * Panel decides. Super Admin needs none (AdminServiceProvider allows everything), except the one that marks staff.
     *
     * @return list<string>
     */
    public static function startsWith(string $role): array
    {
        $all = array_keys(self::permissions());
        $staffOnly = array_values(array_filter($all, fn (string $name) => ! str_starts_with($name, 'account.')));

        return match ($role) {
            Role::SUPER_ADMIN => [self::PORTAL],
            Role::ADMIN => array_values(array_diff($staffOnly, ['access.manage-roles', 'access.manage-permissions'])),
            Role::SHOP_MANAGER => [
                self::PORTAL,
                'orders.view', 'orders.process', 'orders.edit', 'orders.cancel', 'orders.notes',
                'customers.view', 'reports.view',
                'products.view', 'products.edit',
                'departments.view', 'departments.create', 'departments.edit',
                'categories.view', 'categories.create', 'categories.edit',
                'tags.view', 'tags.create', 'tags.edit',
                'brands.view', 'brands.create', 'brands.edit',
                'coupons.view', 'coupons.create', 'coupons.edit',
                'events.view', 'events.create', 'events.edit', 'events.guests',
                'reviews.view',
                'event-inquiries.view', 'event-inquiries.manage',
                'delivery-claims.view', 'delivery-claims.manage',
            ],
            Role::STAFF => [
                self::PORTAL,
                'orders.view', 'orders.process', 'orders.notes',
                'products.view',
                'events.view', 'events.guests',
                'event-inquiries.view', 'event-inquiries.manage',
                'delivery-claims.view', 'delivery-claims.manage',
            ],
            Role::CUSTOMER => array_values(array_diff($all, $staffOnly)),
            default => [],
        };
    }
}
