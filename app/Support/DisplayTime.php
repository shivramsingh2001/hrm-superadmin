<?php

namespace App\Support;

use DateTimeInterface;
use Illuminate\Support\Carbon;

/**
 * Shows a time saved by THIS app (app timezone UTC) in India time on a page.
 *
 * Use it only for columns the superadmin app writes itself (e.g. impersonation_sessions):
 * the HRM app saves its times in IST already, so converting those would add 5:30 twice.
 * Saved values are not changed — only what the page prints.
 */
final class DisplayTime
{
    public static function zone(): string
    {
        return (string) config('platform.display_timezone', 'Asia/Kolkata');
    }

    public static function format(DateTimeInterface|string|null $value, string $format = 'd M Y, h:i A'): string
    {
        if ($value === null || $value === '') {
            return '';
        }

        return Carbon::parse($value, config('app.timezone'))->setTimezone(self::zone())->format($format);
    }
}
