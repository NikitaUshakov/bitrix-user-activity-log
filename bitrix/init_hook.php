<?php
/**
 * Illustrative only — drop into a real site's /local/php_interface/init.php
 * (or include it from there). Not part of the automated test suite: it needs
 * a live Bitrix core (\Bitrix\Main\Loader, global $USER, $APPLICATION) that
 * doesn't exist outside an actual Bitrix installation.
 *
 * Wires the tracker to fire once per page load for authorized users.
 */

require_once __DIR__ . '/../src/Storage/StorageInterface.php';
require_once __DIR__ . '/../src/Storage/SqliteStorage.php';
require_once __DIR__ . '/../src/Tracker.php';

use Nikitau\ActivityLog\Storage\SqliteStorage;
use Nikitau\ActivityLog\Tracker;

AddEventHandler('main', 'OnEpilog', static function () {
    global $USER, $APPLICATION;

    if (!$USER->IsAuthorized()) {
        return;
    }

    // Swap for the site's real DB connection in production, e.g. a
    // \Bitrix\Main\Entity\DataManager-backed StorageInterface implementation
    // pointed at the Bitrix DB (see lib/VisitTable.php below for the D7 schema).
    $storage = new SqliteStorage($_ENV['ACTIVITY_LOG_DSN'] ?? 'sqlite:/local/activity_log.sqlite');
    $tracker = new Tracker($storage);
    $tracker->logHit((int) $USER->GetID(), $APPLICATION->GetCurPage());
});
