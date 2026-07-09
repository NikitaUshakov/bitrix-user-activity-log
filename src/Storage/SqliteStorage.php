<?php

namespace Nikitau\ActivityLog\Storage;

use PDO;

/**
 * PDO/SQLite storage for the activity log.
 *
 * In a real Bitrix site this would be swapped for a \Bitrix\Main\Entity\DataManager
 * table (see bitrix/lib/VisitTable.php for the D7 schema equivalent) — the rest of
 * the library only depends on StorageInterface, so the swap is a one-file change.
 */
final class SqliteStorage implements StorageInterface
{
    private PDO $pdo;

    public function __construct(string $dsn = 'sqlite::memory:')
    {
        $this->pdo = new PDO($dsn);
        $this->pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    }

    public function createSchema(): void
    {
        $this->pdo->exec(
            'CREATE TABLE IF NOT EXISTS activity_hits (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                user_id INTEGER NOT NULL,
                url TEXT NOT NULL,
                section TEXT NOT NULL,
                hit_at INTEGER NOT NULL
            )'
        );
        $this->pdo->exec('CREATE INDEX IF NOT EXISTS idx_hits_user_time ON activity_hits(user_id, hit_at)');
    }

    public function insertHit(int $userId, string $url, string $section, int $hitAt): int
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO activity_hits (user_id, url, section, hit_at) VALUES (:user_id, :url, :section, :hit_at)'
        );
        $stmt->execute([
            'user_id' => $userId,
            'url' => $url,
            'section' => $section,
            'hit_at' => $hitAt,
        ]);
        return (int) $this->pdo->lastInsertId();
    }

    public function fetchHits(?int $userId, int $from, int $to): array
    {
        $sql = 'SELECT id, user_id, url, section, hit_at FROM activity_hits WHERE hit_at BETWEEN :from AND :to';
        $params = ['from' => $from, 'to' => $to];
        if ($userId !== null) {
            $sql .= ' AND user_id = :user_id';
            $params['user_id'] = $userId;
        }
        $sql .= ' ORDER BY user_id ASC, hit_at ASC';

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function fetchActiveUserIds(int $from, int $to): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT DISTINCT user_id FROM activity_hits WHERE hit_at BETWEEN :from AND :to ORDER BY user_id ASC'
        );
        $stmt->execute(['from' => $from, 'to' => $to]);
        return array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN));
    }
}
