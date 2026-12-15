<?php

/**
 * Canonical modules and actions for the Super Admin Panel's OWN custom-role
 * permission matrix (distinct from config/rbac.php, which is the tenant-facing
 * matrix). Enforced by the `sa_perm:{module},{action}` (web) and
 * `api.sa_perm:{module},{action}` (API) middleware and by the sidebar: a panel
 * user sees and opens only what their role ticks. A user whose role has the
 * Superadmin access tier always has everything.
 */
return [
    'modules' => [
        'dashboard' => 'Dashboard',
        'enquiries' => 'Enquiries',
        'tenants' => 'Tenants',
        'billing' => 'Billing (payments, renew, convert trial)',
        'plans' => 'Subscription Plans',
        'feature_registry' => 'Feature Registry',
        'feature_templates' => 'Feature Templates',
        'broadcasts' => 'Broadcast Notifications',
        'impersonation' => 'Impersonation',
        'maintenance' => 'Maintenance Mode',
        'daily_summary_email' => 'Daily Summary Email',
        'tenant_health' => 'Tenant Health',
        'audit_logs' => 'Audit Logs',
        'api_console' => 'API Console',
        'users' => 'Panel Users',
        'roles' => 'Panel Roles',
    ],

    'actions' => ['view', 'create', 'edit', 'delete'],

    /** What each tick means, shown under the matrix on the Roles page. */
    'hints' => [
        'enquiries' => 'Create = add enquiry · Edit = status, notes, assign',
        'tenants' => 'Create = provision tenant · Edit = edit, suspend/activate, plan, limits, modules, trial, features, tenant roles · Delete = request/cancel deletion',
        'billing' => 'Create = record payments, renew, convert trial (needs Tenants view to reach the tenant page)',
        'plans' => 'Edit includes enable/disable and revert',
        'feature_registry' => 'Edit = change defaults, reseed',
        'feature_templates' => 'Edit = apply a template to tenants',
        'broadcasts' => 'Create = send a broadcast',
        'impersonation' => 'Create = log in as a tenant admin',
        'maintenance' => 'Edit = switch maintenance on/off',
        'daily_summary_email' => 'Edit = global and per-company on/off · Create = send a test email',
        'users' => 'Edit includes enable/disable and reset 2FA',
    ],

    /** Sidebar, in order. A link shows only when the user has `{module}.view`. */
    'menu' => [
        ['route' => 'dashboard', 'active' => 'dashboard', 'icon' => 'bi-speedometer2', 'label' => 'Dashboard', 'module' => 'dashboard'],
        ['route' => 'enquiries.index', 'active' => 'enquiries.', 'icon' => 'bi-inbox', 'label' => 'Enquiries', 'module' => 'enquiries'],
        ['route' => 'tenants.index', 'active' => 'tenants.', 'icon' => 'bi-building', 'label' => 'Tenants', 'module' => 'tenants'],
        ['route' => 'plans.index', 'active' => 'plans.', 'icon' => 'bi-tags', 'label' => 'Subscription Plans', 'module' => 'plans'],
        ['route' => 'feature-registry.index', 'active' => 'feature-registry.', 'icon' => 'bi-toggles', 'label' => 'Feature Registry', 'module' => 'feature_registry'],
        ['route' => 'feature-templates.index', 'active' => 'feature-templates.', 'icon' => 'bi-collection', 'label' => 'Feature Templates', 'module' => 'feature_templates'],
        ['route' => 'broadcast.index', 'active' => 'broadcast.', 'icon' => 'bi-broadcast', 'label' => 'Broadcast Notifications', 'module' => 'broadcasts'],
        ['route' => 'impersonation.index', 'active' => 'impersonation.', 'icon' => 'bi-person-badge', 'label' => 'Impersonation', 'module' => 'impersonation'],
        ['route' => 'maintenance.index', 'active' => 'maintenance.', 'icon' => 'bi-cone-striped', 'label' => 'Maintenance Mode', 'module' => 'maintenance'],
        ['route' => 'daily-summary-email.index', 'active' => 'daily-summary-email.', 'icon' => 'bi-envelope-paper', 'label' => 'Daily Summary Email', 'module' => 'daily_summary_email'],
        ['route' => 'health.index', 'active' => 'health.', 'icon' => 'bi-heart-pulse', 'label' => 'Tenant Health', 'module' => 'tenant_health'],
        ['route' => 'audit-logs.index', 'active' => 'audit-logs.', 'icon' => 'bi-journal-text', 'label' => 'Audit Logs', 'module' => 'audit_logs'],
        ['route' => 'api-console', 'active' => 'api-console', 'icon' => 'bi-terminal', 'label' => 'API Console', 'module' => 'api_console'],
        ['route' => 'superadmin-users.index', 'active' => 'superadmin-users.', 'icon' => 'bi-people', 'label' => 'Users', 'module' => 'users'],
        ['route' => 'superadmin-roles.index', 'active' => 'superadmin-roles.', 'icon' => 'bi-key', 'label' => 'Roles', 'module' => 'roles'],
    ],
];
