<?php

use Nikitau\ActivityLog\Storage\SqliteStorage;
use Nikitau\ActivityLog\Report\ActivityReport;
use Nikitau\ActivityLog\Tracker;
use PHPUnit\Framework\TestCase;

final class ActivityReportTest extends TestCase
{
    private const T0 = 1_800_000_000; // fixed base timestamp for deterministic tests

    public function testDurationIsGapToNextHit(): void
    {
        [$tracker, $report] = $this->build();

        $tracker->logHit(1, '/catalog/', self::T0);
        $tracker->logHit(1, '/catalog/phones/', self::T0 + 60);
        $tracker->logHit(1, '/cart/', self::T0 + 300);

        $result = $report->forUser(1, self::T0 - 10, self::T0 + 1000);

        self::assertSame(60, $result['hits'][0]['duration_sec']);
        self::assertSame(240, $result['hits'][1]['duration_sec']);
        self::assertSame(0, $result['hits'][2]['duration_sec'], 'last hit has no next hit to measure against');
        self::assertSame(300, $result['total_seconds']);
    }

    public function testGapPastSessionTimeoutIsNotCountedAsActiveTime(): void
    {
        [$tracker, $report] = $this->build();

        $tracker->logHit(1, '/', self::T0);
        // 2 hours later — clearly a new visit, not 2 hours of continuous browsing
        $tracker->logHit(1, '/', self::T0 + 7200);

        $result = $report->forUser(1, self::T0 - 10, self::T0 + 10000);

        self::assertSame(0, $result['hits'][0]['duration_sec']);
        self::assertSame(0, $result['total_seconds']);
    }

    public function testBySectionAggregation(): void
    {
        [$tracker, $report] = $this->build();

        $tracker->logHit(1, '/catalog/a/', self::T0);
        $tracker->logHit(1, '/catalog/b/', self::T0 + 30);
        $tracker->logHit(1, '/cart/', self::T0 + 90);
        $tracker->logHit(1, '/cart/checkout/', self::T0 + 150);

        $result = $report->forUser(1, self::T0 - 10, self::T0 + 1000);

        // /catalog/a/ -> /catalog/b/ (30s) -> /cart/ (60s) -> /cart/checkout/ (0s, last hit)
        self::assertSame(90, $result['by_section']['/catalog/']);
        self::assertSame(60, $result['by_section']['/cart/']);
    }

    public function testDateRangeFiltersOutHitsOutsideWindow(): void
    {
        [$tracker, $report] = $this->build();

        $tracker->logHit(1, '/', self::T0 - 100_000); // long before window
        $tracker->logHit(1, '/', self::T0);
        $tracker->logHit(1, '/', self::T0 + 100_000); // long after window

        $result = $report->forUser(1, self::T0 - 10, self::T0 + 10);

        self::assertCount(1, $result['hits']);
    }

    public function testSummaryCoversAllActiveUsersInRange(): void
    {
        [$tracker, $report] = $this->build();

        $tracker->logHit(1, '/', self::T0);
        $tracker->logHit(1, '/', self::T0 + 60);
        $tracker->logHit(2, '/', self::T0 + 10);

        $summary = $report->summary(self::T0 - 10, self::T0 + 1000);

        self::assertCount(2, $summary);
        $byUser = [];
        foreach ($summary as $row) {
            $byUser[$row['user_id']] = $row;
        }
        self::assertSame(2, $byUser[1]['hits']);
        self::assertSame(60, $byUser[1]['total_seconds']);
        self::assertSame(1, $byUser[2]['hits']);
        self::assertSame(0, $byUser[2]['total_seconds']);
    }

    public function testUserWithNoHitsInRangeGetsEmptyReport(): void
    {
        [, $report] = $this->build();

        $result = $report->forUser(99, self::T0, self::T0 + 100);

        self::assertSame([], $result['hits']);
        self::assertSame(0, $result['total_seconds']);
    }

    /** @return array{0: Tracker, 1: ActivityReport} */
    private function build(): array
    {
        $storage = new SqliteStorage();
        return [new Tracker($storage), new ActivityReport($storage)];
    }
}
