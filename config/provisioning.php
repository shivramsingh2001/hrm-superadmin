<?php

/**
 * Defaults applied by App\Services\ProvisioningService when a new tenant is
 * created. A trained operator can override most of these in the provisioning
 * form; this file is the fallback.
 */
return [

    // Subdomains that can never be used by a tenant.
    'subdomain_blocklist' => [
        'www', 'api', 'app', 'admin', 'superadmin', 'mail', 'smtp', 'ftp', 'ns1', 'ns2',
        'dashboard', 'portal', 'status', 'blog', 'help', 'support', 'docs', 'cdn', 'static',
        'assets', 'test', 'staging', 'dev', 'demo', 'billing', 'account', 'accounts', 'login',
    ],

    // Default operational config -> tenant_default_config + tenants columns.
    'default_config' => [
        'working_days' => ['mon', 'tue', 'wed', 'thu', 'fri'],
        'working_hours_per_day' => 8.00,
        'grace_minutes' => 10,
        'overtime_threshold_minutes' => 60,
        'weekoff_days' => ['sat', 'sun'],
    ],

    // Default company shift created during provisioning (name kept generic).
    'default_shift' => [
        'name' => 'General Shift',
        'start_time' => '09:30:00',
        'end_time' => '18:30:00',
        'grace_minutes' => 10,
        'break_time' => 60,
        'color_code' => '#2563eb',
    ],

    // Leave types seeded into leave_types (credit_type: weekly|monthly|yearly|no).
    // 'code' is a stable, tenant-scoped flag the main app uses to identify
    // system-managed types (e.g. 'lwp') instead of hardcoding numeric ids —
    // leave it unset for ordinary types.
    'leave_types' => [
        ['name' => 'Casual Leave', 'credit_type' => 'yearly', 'credit_value' => 12, 'description' => 'General personal leave.'],
        ['name' => 'Sick Leave', 'credit_type' => 'yearly', 'credit_value' => 12, 'description' => 'Illness / medical leave.'],
        ['name' => 'Earned Leave', 'credit_type' => 'monthly', 'credit_value' => 1.5, 'description' => 'Accrues monthly, encashable.'],
        ['name' => 'Unpaid Leave', 'credit_type' => 'no', 'credit_value' => 0, 'description' => 'Leave without pay.', 'code' => 'lwp'],
    ],

    // Roles + permissions seeded into roles / role_permissions for a new company.
    //
    // admin / hr / manager / employee MUST stay identical to the HRM app's
    // config/rbac.php 'system_roles' (that app's `rbac:sync-roles` uses it) —
    // copied from there 2026-12-22. They used to be an old, short list here, so
    // companies created from this panel got e.g. a Manager without expenses /
    // payroll / team and every grant at scope=company. Change both files together;
    // tests/Feature/ProvisioningRolePermissionsTest.php checks the key grants.
    //
    // Per module: 'all' = every action in all_actions (scope company);
    // ['view', 'edit'] = those actions (scope company);
    // ['view' => 'team', 'edit'] = per-action scope (own / team / company).
    'roles' => [
        'admin' => [
            'name' => 'Administrator', 'is_system' => true,
            'permissions' => [
                'employee' => 'all',
                'attendance' => 'all',
                'leave' => 'all',
                'payroll' => 'all',
                'tasks' => 'all',
                'projects' => 'all',
                'recruitment' => 'all',
                'onboarding' => 'all',
                'offboarding' => 'all',
                'expenses' => 'all',
                'loans' => 'all',
                'meetings' => 'all',
                'announcements' => 'all',
                'reports' => 'all',
                'settings' => 'all',
                'performance' => 'all',
                'performance_reviews' => 'all',
                'overtime' => 'all',
                'team' => 'all',
                'requests' => 'all',
                'branches' => 'all',
                'assets' => 'all',
                'broadcasts' => 'all',
                'sites' => 'all',
                'site_visits' => 'all',
            ],
        ],
        'hr' => [
            'name' => 'HR', 'is_system' => true,
            'permissions' => [
                'employee' => 'all',
                'attendance' => 'all',
                'leave' => 'all',
                'payroll' => 'all',
                'tasks' => 'all',
                'projects' => 'all',
                'expenses' => 'all',
                'recruitment' => 'all',
                'onboarding' => 'all',
                'offboarding' => 'all',
                'loans' => ['view'],
                'meetings' => 'all',
                'announcements' => 'all',
                'reports' => ['view', 'export'],
                'performance' => 'all',
                'performance_reviews' => 'all',
                'overtime' => 'all',
                'team' => 'all',
                'requests' => 'all',
                'branches' => 'all',
                'assets' => 'all',
                'broadcasts' => 'all',
                'sites' => 'all',
                'site_visits' => 'all',
            ],
        ],
        'manager' => [
            'name' => 'Manager', 'is_system' => true,
            'permissions' => [
                'employee' => ['view' => 'team'],
                'attendance' => ['view' => 'team', 'approve' => 'team', 'edit' => 'team'],
                'leave' => ['view' => 'team', 'approve' => 'team'],
                'tasks' => 'all',
                'expenses' => ['view' => 'team', 'approve' => 'team'],
                'payroll' => ['view' => 'own'],
                'projects' => ['view', 'edit' => 'own'],
                'recruitment' => ['view'],
                'meetings' => ['view' => 'own', 'edit' => 'own'],
                'reports' => ['view'],
                'performance' => ['view' => 'company', 'approve' => 'company'],
                'performance_reviews' => ['view' => 'team', 'create' => 'team', 'edit' => 'team', 'delete' => 'team'],
                'team' => ['view' => 'team', 'export' => 'team'],
                'overtime' => ['view' => 'team', 'approve' => 'team'],
                'requests' => ['view' => 'team', 'approve' => 'team'],
                'loans' => ['view' => 'team'],
                'branches' => ['view' => 'company'],
                'assets' => ['view' => 'team'],
                'offboarding' => ['view' => 'team', 'approve' => 'team'],
                'broadcasts' => ['view'],
                'sites' => ['view' => 'company'],
                'site_visits' => ['view' => 'team', 'create' => 'own', 'edit' => 'own', 'export' => 'team'],
            ],
        ],
        'employee' => [
            'name' => 'Employee', 'is_system' => true,
            'permissions' => [
                'employee' => ['view' => 'own'],
                'attendance' => ['view' => 'own'],
                'leave' => ['view' => 'own', 'create' => 'own'],
                'tasks' => ['view', 'edit'],
                'payroll' => ['view' => 'own'],
                'expenses' => ['view' => 'own', 'create' => 'own'],
                'loans' => ['view' => 'own', 'create' => 'own'],
                'meetings' => ['view' => 'own', 'edit' => 'own'],
                'announcements' => ['view'],
                'performance' => ['view' => 'own'],
                'performance_reviews' => ['view' => 'own'],
                'projects' => ['view' => 'own'],
                'team' => ['view' => 'own'],
                'overtime' => ['view' => 'own', 'create' => 'own'],
                'requests' => ['view' => 'own', 'create' => 'own'],
                'branches' => ['view' => 'company'],
                'assets' => ['view' => 'own'],
                'offboarding' => ['view' => 'own', 'create' => 'own'],
                'broadcasts' => ['view'],
                'sites' => ['view' => 'company'],
                'site_visits' => ['view' => 'own', 'create' => 'own', 'edit' => 'own'],
            ],
        ],
        'finance' => [
            'name' => 'Finance', 'is_system' => false,
            'permissions' => [
                'payroll' => 'all', 'loans' => 'all', 'expenses' => 'all',
                'reports' => ['view', 'export'],
            ],
        ],
        'recruiter' => [
            'name' => 'Recruiter', 'is_system' => false,
            'permissions' => ['recruitment' => 'all', 'onboarding' => ['view', 'create', 'edit']],
        ],
    ],

    // Same list as config('rbac.actions') here and in the HRM app ('manage' included).
    'all_actions' => ['view', 'create', 'edit', 'delete', 'approve', 'export', 'manage'],

    // Employee-id prefix for the seeded tenant-admin user (matches HRM convention).
    'employee_id_prefix' => 'SH',
];
