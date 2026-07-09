<?php

namespace Nikitau\ActivityLog\Storage;

interface StorageInterface
{
    public function createSchema(): void;

    public function insertHit(int $userId, string $url, string $section, int $hitAt): int;

    /**
     * @return array<int, array{id:int,user_id:int,url:string,section:string,hit_at:int}>
     */
    public function fetchHits(?int $userId, int $from, int $to): array;

    /**
     * @return int[] distinct user ids that have at least one hit in the range
     */
    public function fetchActiveUserIds(int $from, int $to): array;
}
