<?php

use PHPUnit\Framework\TestCase;

require_once APPPATH . 'libraries/Teacher_overview.php';

class TeacherOverviewTest extends TestCase
{
    public function test_default_deadline_is_previous_day_at_noon(): void
    {
        $deadline = Teacher_overview::deadline('2026-12-10', 1, '12:00', new DateTimeZone('Europe/Berlin'));

        $this->assertSame('2026-12-09 12:00', $deadline->format('Y-m-d H:i'));
    }

    public function test_custom_deadline(): void
    {
        $deadline = Teacher_overview::deadline('2026-12-10', 3, '08:30', new DateTimeZone('Europe/Berlin'));

        $this->assertSame('2026-12-07 08:30', $deadline->format('Y-m-d H:i'));
    }

    public function test_invalid_time_falls_back_to_noon(): void
    {
        $deadline = Teacher_overview::deadline('2026-12-10', 1, 'abc', new DateTimeZone('Europe/Berlin'));

        $this->assertSame('2026-12-09 12:00', $deadline->format('Y-m-d H:i'));
    }
}
