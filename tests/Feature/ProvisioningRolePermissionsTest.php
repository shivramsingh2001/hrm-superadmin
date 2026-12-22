<?php

namespace Tests\Feature;

use App\Services\ProvisioningService;
use Tests\TestCase;

/**
 * The roles a new company gets (config('provisioning.roles') → ProvisioningService step 9).
 * Before 2026-12-22 this panel seeded an old, short list (Manager without expenses / payroll /
 * team, every grant at scope=company), so managers of new companies were sent back to the
 * dashboard from those menu links. No database needed.
 */
class ProvisioningRolePermissionsTest extends TestCase
{
    private const ACTIONS = ['view', 'create', 'edit', 'delete', 'approve', 'export', 'manage'];

    /** @return array<string,string> module:action => scope, as step 9 would save them */
    private function seeded(string $slug): array
    {
        $out = [];
        foreach (config("provisioning.roles.{$slug}.permissions") as $module => $spec) {
            foreach (ProvisioningService::grants($spec, config('provisioning.all_actions')) as $action => $scope) {
                $out["{$module}:{$action}"] = $scope;
            }
        }

        return $out;
    }

    public function test_grant_specs_are_read_like_the_hrm_sync_command(): void
    {
        $this->assertSame(array_fill_keys(self::ACTIONS, 'company'), ProvisioningService::grants('all', self::ACTIONS));
        $this->assertSame(['view' => 'company', 'edit' => 'company'], ProvisioningService::grants(['view', 'edit'], self::ACTIONS));
        $this->assertSame(['view' => 'company', 'edit' => 'own'], ProvisioningService::grants(['view', 'edit' => 'own'], self::ACTIONS));
        $this->assertSame(['view' => 'team'], ProvisioningService::grants(['view' => 'team', 'fly' => 'team', 'edit' => 'world'], self::ACTIONS), 'unknown action / scope skipped');
        $this->assertSame(self::ACTIONS, config('provisioning.all_actions'));
    }

    public function test_manager_gets_expense_payroll_team_and_the_right_scopes(): void
    {
        $m = $this->seeded('manager');

        $this->assertSame('team', $m['expenses:view'] ?? null);
        $this->assertSame('team', $m['expenses:approve'] ?? null);
        $this->assertSame('own', $m['payroll:view'] ?? null, 'own payslip only');
        $this->assertSame('team', $m['team:view'] ?? null);
        $this->assertSame('team', $m['attendance:view'] ?? null, 'not the whole company');
        $this->assertSame('team', $m['leave:approve'] ?? null);
        $this->assertSame('team', $m['overtime:view'] ?? null);
        $this->assertSame('team', $m['requests:view'] ?? null);
        $this->assertSame('company', $m['tasks:view'] ?? null);
        $this->assertArrayNotHasKey('payroll:edit', $m);
    }

    public function test_employee_and_hr_get_their_modules(): void
    {
        $e = $this->seeded('employee');
        $this->assertSame('own', $e['expenses:view'] ?? null);
        $this->assertSame('own', $e['expenses:create'] ?? null);
        $this->assertSame('own', $e['payroll:view'] ?? null);
        $this->assertSame('own', $e['overtime:create'] ?? null);
        $this->assertArrayNotHasKey('expenses:approve', $e);

        $h = $this->seeded('hr');
        foreach (['employee', 'expenses', 'payroll', 'team', 'overtime'] as $module) {
            $this->assertSame('company', $h["{$module}:view"] ?? null, $module);
        }
    }

    public function test_system_roles_match_the_hrm_app_when_it_is_next_to_this_one(): void
    {
        $file = base_path('../hrm (3)/config/rbac.php');
        if (! is_file($file)) {
            $this->markTestSkipped('HRM app not found next to this one');
        }
        $hrm = (require $file)['system_roles'];

        $this->assertSame(['admin', 'hr', 'manager', 'employee'], array_keys($hrm));
        foreach ($hrm as $slug => [, $isSystem, $permissions]) {
            $this->assertTrue((bool) config("provisioning.roles.{$slug}.is_system"), $slug);
            $this->assertEquals($permissions, config("provisioning.roles.{$slug}.permissions"), "{$slug} differs from the HRM app's config/rbac.php");
        }
    }
}
