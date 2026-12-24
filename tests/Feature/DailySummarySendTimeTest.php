<?php

namespace Tests\Feature;

use App\Http\Controllers\DailySummaryEmailController;
use App\Services\DailySummaryEmailService;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use ReflectionMethod;
use Tests\TestCase;

/**
 * Superadmin can change the daily summary email's send time per company or for every company
 * (tenants.settings['daily_summary_email']['send_time'], the key the HRM's Settings page edits).
 * No database: checks the routes, the time validation and that the page offers both forms.
 */
class DailySummarySendTimeTest extends TestCase
{
    public function test_routes_exist_and_need_edit_permission(): void
    {
        foreach (['daily-summary-email.time', 'daily-summary-email.time-all'] as $name) {
            $route = app('router')->getRoutes()->getByName($name);
            $this->assertNotNull($route, $name);
            $this->assertContains('POST', $route->methods());
            $this->assertContains('sa_perm:daily_summary_email,edit', $route->gatherMiddleware(), $name);
        }
    }

    public function test_only_hh_mm_times_are_accepted(): void
    {
        $controller = new DailySummaryEmailController(app(DailySummaryEmailService::class));
        $valid = new ReflectionMethod($controller, 'validTime');

        $this->assertSame('07:45', $valid->invoke($controller, Request::create('/', 'POST', ['send_time' => '07:45'])));

        foreach (['', '7am', '25:00', '09:00:00'] as $bad) {
            try {
                $valid->invoke($controller, Request::create('/', 'POST', ['send_time' => $bad]));
                $this->fail("accepted '{$bad}'");
            } catch (ValidationException) {
                $this->addToAssertionCount(1);
            }
        }
    }

    public function test_page_has_the_per_company_and_all_company_time_forms(): void
    {
        $view = file_get_contents(resource_path('views/daily-summary-email/index.blade.php'));

        $this->assertStringContainsString("route('daily-summary-email.time', \$r->tenant)", $view);
        $this->assertStringContainsString("route('daily-summary-email.time-all')", $view);
        $this->assertStringContainsString('name="send_time"', $view);
    }
}
