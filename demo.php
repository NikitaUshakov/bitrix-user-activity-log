<?php
/**
 * Offline demo, no Bitrix install or DB needed: everything runs against an
 * in-memory SQLite database. Seeds two users' browsing history over two
 * days, then prints exactly what the admin grid (bitrix/admin/user_activity_log.php)
 * would show: an overview per user, then one user's page-by-page timeline.
 */

require __DIR__ . '/bootstrap.php';

use Nikitau\ActivityLog\Storage\SqliteStorage;
use Nikitau\ActivityLog\Tracker;
use Nikitau\ActivityLog\Report\ActivityReport;

$storage = new SqliteStorage();
$tracker = new Tracker($storage);
$report = new ActivityReport($storage);

$day1 = strtotime('2026-07-08 10:00:00');
$day2 = strtotime('2026-07-09 09:00:00');

// User 101: browses the catalog, adds to cart, checks out.
$tracker->logHit(101, '/catalog/phones/', $day1);
$tracker->logHit(101, '/catalog/phones/iphone-15/', $day1 + 45);
$tracker->logHit(101, '/catalog/phones/pixel-9/', $day1 + 210);
$tracker->logHit(101, '/cart/', $day1 + 260);
$tracker->logHit(101, '/cart/checkout/', $day1 + 310);
// comes back next day, browses personal orders
$tracker->logHit(101, '/personal/orders/', $day2);
$tracker->logHit(101, '/personal/orders/12345/', $day2 + 40);

// User 202: quick visit, then goes idle for 2 hours before the next hit
// (that gap should NOT be counted as active time on site).
$tracker->logHit(202, '/', $day1);
$tracker->logHit(202, '/about/', $day1 + 20);
$tracker->logHit(202, '/contacts/', $day1 + 7200 + 20);

$from = strtotime('2026-07-08 00:00:00');
$to = strtotime('2026-07-09 23:59:59');

echo "=== Admin grid: активность пользователей, 08.07–09.07.2026 ===\n";
printf("%-10s %-10s %-18s\n", 'user_id', 'hits', 'total_min');
foreach ($report->summary($from, $to) as $row) {
    printf("%-10d %-10d %-18.1f\n", $row['user_id'], $row['hits'], $row['total_seconds'] / 60);
}

echo "\n=== Детально: пользователь 101 ===\n";
$detail = $report->forUser(101, $from, $to);
foreach ($detail['hits'] as $hit) {
    printf(
        "%s  %-30s  section=%-12s  +%ds на странице\n",
        date('Y-m-d H:i:s', $hit['hit_at']),
        $hit['url'],
        $hit['section'],
        $hit['duration_sec']
    );
}
printf("\nВсего времени на сайте: %.1f мин\n", $detail['total_seconds'] / 60);
echo "По разделам:\n";
foreach ($detail['by_section'] as $section => $seconds) {
    printf("  %-14s %.1f мин\n", $section, $seconds / 60);
}

echo "\n=== Пользователь 202 (проверка отсечки простоя) ===\n";
$detail202 = $report->forUser(202, $from, $to);
foreach ($detail202['hits'] as $hit) {
    printf(
        "%s  %-14s +%ds на странице\n",
        date('Y-m-d H:i:s', $hit['hit_at']),
        $hit['url'],
        $hit['duration_sec']
    );
}
printf("Всего активного времени: %.1f мин (2-часовой разрыв между /about/ и /contacts/ не засчитан)\n", $detail202['total_seconds'] / 60);
