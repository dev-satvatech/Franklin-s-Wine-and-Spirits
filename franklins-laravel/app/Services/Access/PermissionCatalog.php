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
            'payments' => 'Record that the customer paid',
            'refund' => 'Refund orders',
            'export' => 'Export orders as a CSV file',
        ]],
        'doordash' => ['DoorDash', [
            'view' => 'View DoorDash deliveries',
            'book' => 'Book and cancel DoorDash drivers',
            'logs' => 'View the DoorDash logs',
        ]],
        'customers' => ['Customers', [
            'view' => 'View customers',
            'manage' => 'Set passwords, send links and block customers',
        ]],
        'reports' => ['Reports', [
            'view' => 'View reports',
            'payments' => 'View the Payments & tax report',
            'doordash' => 'View the DoorDash report',
            'export' => 'Export reports as CSV files',
        ]],
        'products' => ['Products', [
            'view' => 'View products', 'create' => 'Add products', 'edit' => 'Edit products', 'delete' => 'Delete products',
            'import' => 'Import BottlePOS files and see the import history',
        ]],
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
            'export' => 'Export guest lists as CSV files',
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
            'maintenance' => 'Open the website during maintenance',
        ]],
        'storeback' => ['Storeback', [
            'settings' => 'Change the Storeback settings',
            'integrations' => 'Change third-party integrations',
            'emails' => 'Edit the emails the website sends',
            'email-settings' => 'Change the sender and mail server',
            'login-logs' => 'View login logs',
            'delete-login-logs' => 'Delete login logs',
        ]],
        'users' => ['Users', ['view' => 'View users', 'edit' => 'Edit users']],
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

    /** What a built-in permission allows, for the "i" next to it. A description written in the Admin Panel comes first. */
    private const ABOUT = [
        'portal.access' => 'Open the Admin Panel, see the dashboard and their own notifications. Without it, every other staff permission does nothing.',
        'orders.view' => 'Open the orders list and each order, with the customer’s details, items and history.',
        'orders.process' => 'Move an order to its next status, mark a delivery as failed and choose how it is delivered.',
        'orders.edit' => 'Change the items, contact details, time, address and promo codes of new and preparing orders.',
        'orders.cancel' => 'Cancel an order, until it is out for delivery.',
        'orders.notes' => 'Add internal notes to an order.',
        'orders.payments' => 'Press “Payment Received” on an order that DoorDash delivers, after the customer paid the store. It moves no money.',
        'orders.refund' => 'Record that a paid order was refunded. It moves no money.',
        'orders.export' => 'Download the orders list, with its filters, as a CSV file.',
        'doordash.view' => 'Open the DoorDash page with every delivery, its costs and its tracking.',
        'doordash.book' => 'Ask for DoorDash rates, book a driver from an order’s page and cancel the booking. Each booking costs the store money.',
        'doordash.logs' => 'See everything the website and DoorDash sent each other. It has customers’ names and addresses.',
        'customers.view' => 'Open the customers list and each customer’s details, addresses and orders.',
        'customers.manage' => 'Set a new password, send password and verification emails, and block or unblock an account. Never on staff accounts.',
        'reports.view' => 'Open the reports, except Payments & tax and DoorDash.',
        'reports.payments' => 'Open the Payments & tax report.',
        'reports.doordash' => 'Open the DoorDash report: what customers paid for delivery and what DoorDash charged.',
        'reports.export' => 'Download the reports they may open as CSV files.',
        'products.view' => 'Open the products list and each product, without changing anything.',
        'products.create' => 'Add new product families with their product items.',
        'products.edit' => 'Change the website details, images and sizes of products.',
        'products.delete' => 'Delete product families and product items. Orders stay.',
        'products.import' => 'Import inventory from a BottlePOS CSV file, see every earlier import and download its file. The files hold cost prices.',
        'departments.view' => 'Open the departments list and each department, without changing anything.',
        'departments.create' => 'Add new departments.',
        'departments.edit' => 'Change existing departments.',
        'departments.delete' => 'Delete departments.',
        'categories.view' => 'Open the categories list and each category, without changing anything.',
        'categories.create' => 'Add new categories.',
        'categories.edit' => 'Change existing categories.',
        'categories.delete' => 'Delete categories.',
        'tags.view' => 'Open the tags list and each tag, without changing anything.',
        'tags.create' => 'Add new tags.',
        'tags.edit' => 'Change existing tags.',
        'tags.delete' => 'Delete tags.',
        'brands.view' => 'Open the brands list and each brand, without changing anything.',
        'brands.create' => 'Add new brands.',
        'brands.edit' => 'Change existing brands.',
        'brands.delete' => 'Delete brands.',
        'coupons.view' => 'Open the coupons list and each coupon, without changing anything.',
        'coupons.create' => 'Add new coupons.',
        'coupons.edit' => 'Change existing coupons.',
        'coupons.delete' => 'Delete coupons.',
        'events.view' => 'Open the events list, the calendar and each event, without changing anything.',
        'events.create' => 'Add new events.',
        'events.edit' => 'Change events, cancel them and publish them again.',
        'events.delete' => 'Delete events that have no bookings.',
        'events.guests' => 'Add, change and cancel bookings, and email the guests of an event.',
        'events.export' => 'Download the guest list of an event as a CSV file. Only together with “Manage guest lists and email guests”.',
        'events.settings' => 'Change the settings that count for all events, such as whether bookings are open.',
        'reviews.view' => 'Open the reviews list, without changing anything.',
        'reviews.manage' => 'Add, edit, approve, reject and delete product reviews.',
        'event-inquiries.view' => 'Open the Weddings & Parties inquiries.',
        'event-inquiries.manage' => 'Change the status of inquiries, write notes and email them to the customer.',
        'event-inquiries.delete' => 'Delete inquiries, one or several at a time.',
        'delivery-claims.view' => 'Open the Delivery & Shipping Claims.',
        'delivery-claims.manage' => 'Change the status of claims, write notes and email the customer.',
        'delivery-claims.delete' => 'Delete claims, one or several at a time.',
        'notifications.announcements' => 'Write, change and resolve the announcements that staff see in the Admin Panel.',
        'notifications.website' => 'Write, publish and hide the notifications on the website.',
        'notifications.types' => 'Choose which roles are notified about what.',
        'sms.view' => 'See the subscribers, the templates and the messages that were sent.',
        'sms.send' => 'Send text messages, change templates, and unsubscribe or resubscribe customers.',
        'storefront.pages' => 'Change the website’s pages and the home page banners.',
        'storefront.hours' => 'Change the opening hours and holidays.',
        'storefront.settings' => 'Change the logo, store details, address, links and social links.',
        'storefront.maintenance' => 'Use the website as normal while Maintenance Mode is on, to test it. They have to be signed in to the Admin Panel in the same browser. Everyone else sees the maintenance page.',
        'storeback.settings' => 'Change the store tax rate, time zone, delivery rules, media and cache settings. With "Edit departments", also the department tax rates.',
        'storeback.integrations' => 'Change the connections to the SMS provider and DoorDash and, on the Settings page, the global scripts and tracking codes. Those can run anything on the website.',
        'storeback.emails' => 'Change the words of the emails the website sends, and turn them on or off.',
        'storeback.email-settings' => 'Change the sender, the mail server and the store’s own email addresses.',
        'storeback.login-logs' => 'See who signed in, or tried to, on the website and the Admin Panel.',
        'storeback.delete-login-logs' => 'Delete login logs and set their automatic cleanup.',
        'users.view' => 'Open the list of everyone with a role in the store, and the details of each account.',
        'users.edit' => 'Change the name, email address, phone and date of birth of an account, and reset its password. Never of someone who may do more than they may themselves.',
        'access.view-staff' => 'See who works in the store and which roles they have.',
        'access.assign-roles' => 'Give roles to people and take them away. Only roles that may do no more than they may themselves.',
        'access.view-roles' => 'Open the Roles and Permissions tabs, without changing anything.',
        'access.manage-roles' => 'Add, change and delete roles, and choose what each role may do. Only with permissions they have themselves.',
        'access.manage-permissions' => 'Add custom permissions, and change the name and description of every permission.',
        'account.orders' => 'See their orders on their account page.',
        'account.addresses' => 'Save and change addresses on their account page.',
        'account.wishlist' => 'Save products to a wishlist.',
        'account.reviews' => 'Write and edit their own product reviews.',
        'account.claims' => 'See the claims they sent on their account page.',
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

    public static function about(string $name): ?string
    {
        return self::ABOUT[$name] ?? null;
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
            'doordash.book' => 'orders.view', // the buttons are on the order's page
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
                'products.view', 'products.create', 'products.edit',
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
