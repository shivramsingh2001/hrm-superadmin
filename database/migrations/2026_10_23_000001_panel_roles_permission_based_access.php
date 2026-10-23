<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Panel access moves from the fixed tier (super_admins.role) to each panel
 * role's View/Create/Edit/Delete ticks (sa_role_permissions). The tier becomes
 * optional — only "superadmin" still means "everything".
 *
 * - super_admins.role may be NULL (a role with no tier).
 * - Users without a panel role get the system role matching their tier.
 * - The system Support / Billing roles get the ticks that reproduce what those
 *   tiers could open before, but only when they have no ticks yet.
 */
return new class extends Migration
{
    private const SUPPORT = [
        'dashboard' => ['view'], 'enquiries' => ['view', 'create', 'edit'], 'tenants' => ['view'],
        'plans' => ['view'], 'feature_registry' => ['view'], 'feature_templates' => ['view'],
        'broadcasts' => ['view', 'create'], 'impersonation' => ['view', 'create'], 'maintenance' => ['view'],
        'tenant_health' => ['view'], 'audit_logs' => ['view'], 'api_console' => ['view'],
    ];

    private const BILLING = [
        'dashboard' => ['view'], 'enquiries' => ['view', 'create', 'edit'], 'tenants' => ['view'],
        'billing' => ['create'], 'plans' => ['view'], 'feature_registry' => ['view'], 'feature_templates' => ['view'],
        'broadcasts' => ['view'], 'impersonation' => ['view'], 'maintenance' => ['view'],
        'tenant_health' => ['view'], 'audit_logs' => ['view'], 'api_console' => ['view'],
    ];

    public function up(): void
    {
        DB::statement("ALTER TABLE super_admins MODIFY role ENUM('superadmin','support','billing') NULL DEFAULT NULL");

        $systemRoles = DB::table('sa_roles')->where('is_system', 1)->pluck('id', 'base_role');

        foreach ($systemRoles as $tier => $roleId) {
            DB::table('super_admins')->whereNull('role_id')->where('role', $tier)->update(['role_id' => $roleId]);
        }

        foreach (['support' => self::SUPPORT, 'billing' => self::BILLING] as $tier => $ticks) {
            $roleId = $systemRoles[$tier] ?? null;
            if (! $roleId || DB::table('sa_role_permissions')->where('role_id', $roleId)->exists()) {
                continue;
            }
            $rows = [];
            foreach ($ticks as $module => $actions) {
                foreach ($actions as $action) {
                    $rows[] = ['role_id' => $roleId, 'module' => $module, 'action' => $action, 'created_at' => now(), 'updated_at' => now()];
                }
            }
            DB::table('sa_role_permissions')->insert($rows);
        }
    }

    public function down(): void
    {
        DB::table('super_admins')->whereNull('role')->update(['role' => 'support']);
        DB::statement("ALTER TABLE super_admins MODIFY role ENUM('superadmin','support','billing') NOT NULL DEFAULT 'support'");
    }
};
