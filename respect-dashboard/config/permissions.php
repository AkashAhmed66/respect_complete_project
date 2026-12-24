<?php

/*
|--------------------------------------------------------------------------
| Permission catalogue
|--------------------------------------------------------------------------
|
| Every ability the dashboard checks, grouped by module. `php artisan
| permissions:sync` (also run by the migrations and the seeder) writes this
| catalogue to the `permissions` table. Code checks abilities only by name:
| `can:notices.manage` route middleware, `@can('notices.manage')` in Blade,
| `$user->can('notices.manage')` in PHP. Never check a role id.
|
| Factory scope is expressed with permissions too:
|   factories.access-all       enter any factory and the platform-wide view
|   factories.access-assigned  enter the factories listed on the user's account
|   (neither)                  work inside the user's own factory only
|
*/

return [

    'groups' => [
        'Dashboard' => [
            'dashboard.access' => 'Sign in to the dashboard',
            'analytics.view' => 'View the analytics dashboard',
        ],
        'Factories' => [
            'factories.view' => 'View the factory list',
            'factories.manage' => 'Create, edit, suspend and delete factories',
            'factories.access-all' => 'Enter any factory and the platform-wide view',
            'factories.access-assigned' => 'Enter the factories assigned to the account',
        ],
        'Brands' => [
            'brands.view' => 'View brand accounts',
            'brands.manage' => 'Create, edit and delete brand accounts',
        ],
        'Factory admins' => [
            'admins.view' => 'View factory admins',
            'admins.manage' => 'Create and edit factory admins',
        ],
        'Employees' => [
            'employees.view' => 'View employees',
            'employees.manage' => 'Create, edit, import and delete employees and reset their passwords',
            'employees.export' => 'Export employees and download the import template',
            'users.view-all' => 'View users across all factories',
        ],
        'Departments' => [
            'departments.view' => 'View departments and sections',
            'departments.manage' => 'Create, edit and delete departments and sections',
        ],
        'Notices' => [
            'notices.view' => 'View notices',
            'notices.manage' => 'Publish, edit and delete notices',
        ],
        'Tips' => [
            'tips.view' => 'View tips',
            'tips.manage' => 'Publish, edit and delete tips',
        ],
        'Trainings' => [
            'trainings.view' => 'View trainings and download summaries',
            'trainings.manage' => 'Publish, edit and delete trainings',
        ],
        'Quiz & Learn' => [
            'quizzes.view' => 'View quizzes and their questions',
            'quizzes.manage' => 'Create, edit and delete quizzes and questions',
        ],
        'Surveys' => [
            'surveys.view' => 'View satisfaction surveys, questions and reports',
            'surveys.manage' => 'Create, edit and delete satisfaction surveys and questions',
        ],
        'Grievances' => [
            'grievances.view' => 'View grievances, their conversations and exports',
            'grievances.respond' => 'Reply to, edit replies on and close grievances',
            'grievances.delete' => 'Delete grievances',
        ],
        'Tools' => [
            'qr-code.view' => 'Open the app download QR code',
            'tutorials.manage' => 'Add, rename (reorder) and delete tutorial videos',
        ],
        'Administration' => [
            'roles.manage' => 'Manage roles and their permissions',
        ],
        'System health' => [
            'system.monitor' => 'View the System Health page: server usage, services, errors and failed jobs',
            'system.manage' => 'Resolve errors, and retry or delete failed background jobs',
        ],
    ],

    /*
    | Built-in roles, keyed by `roles.roleId` (ids are shared with the mobile
    | API). They cannot be deleted. `'*'` = every permission, always, and the
    | role cannot be edited, so the platform can never lock itself out.
    | Default grants are applied when a role has no permissions yet.
    */
    'system_roles' => [
        1 => [
            'slug' => 'super-admin',
            'name' => 'Super Admin',
            'description' => 'Runs the platform: every factory, brand, user and setting.',
            'permissions' => '*',
        ],
        2 => [
            'slug' => 'factory-admin',
            'name' => 'Factory Admin',
            'description' => 'Manages one factory: its people, content and grievances.',
            'permissions' => [
                'dashboard.access', 'analytics.view',
                'admins.view', 'admins.manage',
                'employees.view', 'employees.manage', 'employees.export',
                'departments.view', 'departments.manage',
                'notices.view', 'notices.manage',
                'tips.view', 'tips.manage',
                'trainings.view', 'trainings.manage',
                'quizzes.view', 'quizzes.manage',
                'surveys.view', 'surveys.manage',
                'grievances.view', 'grievances.respond', 'grievances.delete',
                'qr-code.view',
            ],
        ],
        3 => [
            'slug' => 'employee',
            'name' => 'Employee',
            'description' => 'Factory worker. Uses the mobile app only.',
            'permissions' => [],
        ],
        4 => [
            'slug' => 'brand',
            'name' => 'Brand',
            'description' => 'Read-only access to the factories assigned to the account.',
            'permissions' => [
                'dashboard.access', 'analytics.view', 'factories.access-assigned',
                'admins.view', 'employees.view', 'employees.export',
                'departments.view', 'notices.view', 'tips.view', 'trainings.view',
                'quizzes.view', 'surveys.view', 'grievances.view', 'qr-code.view',
            ],
        ],
    ],
];
