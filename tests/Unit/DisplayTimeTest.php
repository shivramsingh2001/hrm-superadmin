<?php

namespace Tests\Unit;

use App\Support\DisplayTime;
use Illuminate\Support\Carbon;
use Tests\TestCase;

/**
 * The panel saves its own times in UTC (app timezone); pages that show them convert to IST.
 * Real case: impersonation session #513 started 05:22 UTC = 10:52 IST.
 */
class DisplayTimeTest extends TestCase
{
    public function test_utc_time_is_shown_in_india_time(): void
    {
        config(['app.timezone' => 'UTC', 'platform.display_timezone' => 'Asia/Kolkata']);

        $this->assertSame('24 Dec 2026, 10:52 AM', DisplayTime::format('2026-12-24 05:22:42'));
        $this->assertSame('24 Dec 11:52', DisplayTime::format(Carbon::parse('2026-12-24 06:22:42', 'UTC'), 'd M H:i'));
        $this->assertSame('25 Dec 2026, 05:00 AM', DisplayTime::format('2026-12-24 23:30:00'), 'crosses midnight');
    }

    public function test_empty_values_and_the_saved_value_is_not_touched(): void
    {
        $this->assertSame('', DisplayTime::format(null));
        $this->assertSame('', DisplayTime::format(''));

        $saved = Carbon::parse('2026-12-24 05:22:42', 'UTC');
        DisplayTime::format($saved);
        $this->assertSame('2026-12-24 05:22:42 UTC', $saved->format('Y-m-d H:i:s e'));
    }

    public function test_impersonation_pages_use_it(): void
    {
        foreach (['impersonation/index.blade.php', 'tenants/show.blade.php'] as $view) {
            $src = file_get_contents(resource_path('views/' . $view));
            $this->assertStringContainsString('DisplayTime::format($s->started_at', $src, $view);
            $this->assertStringContainsString('(IST)', $src, $view);
        }
    }
}
