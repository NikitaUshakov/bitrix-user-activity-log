<?php

use Nikitau\ActivityLog\Storage\SqliteStorage;
use Nikitau\ActivityLog\Tracker;
use PHPUnit\Framework\TestCase;

final class TrackerTest extends TestCase
{
    public function testLogHitPersistsRow(): void
    {
        $storage = new SqliteStorage();
        $tracker = new Tracker($storage);

        $tracker->logHit(42, '/catalog/phones/iphone/', 1000);

        $rows = $storage->fetchHits(42, 0, 2000);
        self::assertCount(1, $rows);
        self::assertSame(42, $rows[0]['user_id']);
        self::assertSame('/catalog/phones/iphone/', $rows[0]['url']);
        self::assertSame('/catalog/', $rows[0]['section']);
        self::assertSame(1000, $rows[0]['hit_at']);
    }

    public function testDefaultsTimestampToNow(): void
    {
        $storage = new SqliteStorage();
        $tracker = new Tracker($storage);

        $before = time();
        $tracker->logHit(1, '/');
        $after = time();

        $rows = $storage->fetchHits(1, $before, $after);
        self::assertCount(1, $rows);
    }

    /**
     * @dataProvider sectionProvider
     */
    public function testSectionFromUrl(string $url, string $expected): void
    {
        self::assertSame($expected, Tracker::sectionFromUrl($url));
    }

    public static function sectionProvider(): array
    {
        return [
            'root' => ['/', '/'],
            'no trailing slash' => ['/catalog', '/catalog/'],
            'nested path' => ['/catalog/phones/iphone/', '/catalog/'],
            'with query string' => ['/personal/orders/?filter=new', '/personal/'],
            'with domain' => ['https://example.com/admin/users/5/', '/admin/'],
        ];
    }
}
