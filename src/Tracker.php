<?php

namespace Nikitau\ActivityLog;

use Nikitau\ActivityLog\Storage\StorageInterface;

/**
 * Logs one "hit" per page view. Called on every page load (in a live Bitrix
 * site: from an OnEpilog event handler, see bitrix/init_hook.php).
 */
final class Tracker
{
    private StorageInterface $storage;

    public function __construct(StorageInterface $storage)
    {
        $this->storage = $storage;
        $this->storage->createSchema();
    }

    public function logHit(int $userId, string $url, ?int $timestamp = null): int
    {
        $timestamp ??= time();
        return $this->storage->insertHit($userId, $url, self::sectionFromUrl($url), $timestamp);
    }

    public static function sectionFromUrl(string $url): string
    {
        $path = trim((string) parse_url($url, PHP_URL_PATH), '/');
        if ($path === '') {
            return '/';
        }
        $segments = explode('/', $path);
        return '/' . $segments[0] . '/';
    }
}
