<?php

namespace Nikitau\ActivityLog\Report;

use Nikitau\ActivityLog\Storage\StorageInterface;

/**
 * Turns raw hits into what the admin grid needs to show:
 *   - time on site per user for a period
 *   - the page-by-page timeline (what they visited, in what order)
 *   - which sections they spent time in
 *
 * There's no "leave page" event to log, so time-on-page is estimated as the
 * gap to the user's next hit, capped at SESSION_TIMEOUT_SEC. A gap longer
 * than that means the visit ended (tab left open, came back next day, etc.)
 * and isn't counted as active time. This is the same heuristic most
 * lightweight "online activity" trackers use.
 */
final class ActivityReport
{
    private const SESSION_TIMEOUT_SEC = 1800; // 30 min idle => session considered over

    private StorageInterface $storage;

    public function __construct(StorageInterface $storage)
    {
        $this->storage = $storage;
    }

    /**
     * Full page-by-page timeline for one user in a date range, each entry
     * annotated with an estimated duration on that page.
     *
     * @return array{
     *   hits: array<int, array{url:string,section:string,hit_at:int,duration_sec:int}>,
     *   total_seconds: int,
     *   by_section: array<string,int>
     * }
     */
    public function forUser(int $userId, int $from, int $to): array
    {
        $rows = $this->storage->fetchHits($userId, $from, $to);
        return self::annotate($rows);
    }

    /**
     * Overview row per active user for a date range — what the admin grid's
     * top-level list shows before drilling into a single user.
     *
     * @return array<int, array{user_id:int,hits:int,total_seconds:int}>
     */
    public function summary(int $from, int $to): array
    {
        $out = [];
        foreach ($this->storage->fetchActiveUserIds($from, $to) as $userId) {
            $rows = $this->storage->fetchHits($userId, $from, $to);
            $annotated = self::annotate($rows);
            $out[] = [
                'user_id' => $userId,
                'hits' => count($rows),
                'total_seconds' => $annotated['total_seconds'],
            ];
        }
        return $out;
    }

    /**
     * @param array<int, array{id:int,user_id:int,url:string,section:string,hit_at:int}> $rows
     * @return array{hits: array<int, array{url:string,section:string,hit_at:int,duration_sec:int}>, total_seconds:int, by_section: array<string,int>}
     */
    private static function annotate(array $rows): array
    {
        $hits = [];
        $total = 0;
        $bySection = [];

        $count = count($rows);
        for ($i = 0; $i < $count; $i++) {
            $row = $rows[$i];
            $next = $rows[$i + 1] ?? null;
            $duration = 0;
            if ($next !== null) {
                $gap = $next['hit_at'] - $row['hit_at'];
                $duration = $gap <= self::SESSION_TIMEOUT_SEC ? $gap : 0;
            }
            $hits[] = [
                'url' => $row['url'],
                'section' => $row['section'],
                'hit_at' => (int) $row['hit_at'],
                'duration_sec' => $duration,
            ];
            $total += $duration;
            $bySection[$row['section']] = ($bySection[$row['section']] ?? 0) + $duration;
        }

        return ['hits' => $hits, 'total_seconds' => $total, 'by_section' => $bySection];
    }
}
