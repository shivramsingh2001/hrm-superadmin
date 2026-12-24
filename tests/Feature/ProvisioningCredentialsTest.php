<?php

namespace Tests\Feature;

use App\Mail\TenantWelcomeMail;
use App\Services\ProvisioningService;
use Tests\TestCase;

/**
 * After a company is created the admin's sign-in details are shown once (tenants.show) and
 * emailed. Every company signs in at the ONE HRM address (HRM_WEB_URL) — there are no
 * per-company subdomains (the success box used to show https://{subdomain}.hrmplatform…).
 * No database needed.
 */
class ProvisioningCredentialsTest extends TestCase
{
    public function test_login_url_is_the_single_hrm_address(): void
    {
        config(['platform.hrm_web_url' => 'https://hrms.example.test/']);

        $this->assertSame('https://hrms.example.test', ProvisioningService::loginUrl());
    }

    public function test_welcome_mail_has_url_email_employee_id_and_password(): void
    {
        config(['platform.hrm_web_url' => 'https://hrms.example.test']);

        $html = (new TenantWelcomeMail('Acme', 'acme', 'Ravi', 'ravi@example.test', 'Pass-123-xyz', 'SH000123'))->render();

        $this->assertStringContainsString('href="https://hrms.example.test"', $html);
        $this->assertStringNotContainsString('acme.', $html, 'no subdomain address');
        $this->assertStringContainsString('ravi@example.test', $html);
        $this->assertStringContainsString('SH000123', $html);
        $this->assertStringContainsString('Pass-123-xyz', $html);
    }

    public function test_welcome_mail_without_employee_id_skips_the_row(): void
    {
        $html = (new TenantWelcomeMail('Acme', 'acme', 'Ravi', 'ravi@example.test', 'Pass-123-xyz'))->render();

        $this->assertStringNotContainsString('Employee ID', $html);
    }

    public function test_company_page_box_uses_the_hrm_address_and_shows_all_four_details(): void
    {
        $view = file_get_contents(resource_path('views/tenants/show.blade.php'));

        $this->assertStringNotContainsString('hrmplatform', $view);
        $this->assertStringContainsString('ProvisioningService::loginUrl()', $view);
        foreach (["'Login URL'", "'Email'", "'Employee ID'", "'Password'"] as $label) {
            $this->assertStringContainsString($label, $view);
        }
        $this->assertStringContainsString("provision_admin_employee_id", $view);
    }
}
