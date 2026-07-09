<?php
/**
 * Illustrative only — a Bitrix admin page skeleton for
 * /bitrix/admin/user_activity_log.php, following the standard CAdminList
 * pattern. Needs admin/prolog_admin_before.php and the Bitrix admin UI
 * classes to load, so it's kept out of the test suite; the data it renders
 * comes straight from ActivityReport::summary()/forUser(), which IS tested.
 */

require_once $_SERVER['DOCUMENT_ROOT'] . '/bitrix/modules/main/include/prolog_admin_before.php';

require_once __DIR__ . '/../../src/Storage/StorageInterface.php';
require_once __DIR__ . '/../../src/Storage/SqliteStorage.php';
require_once __DIR__ . '/../../src/Report/ActivityReport.php';

use Nikitau\ActivityLog\Storage\SqliteStorage;
use Nikitau\ActivityLog\Report\ActivityReport;

global $APPLICATION;
$APPLICATION->SetTitle('Активность пользователей');

$from = strtotime($_REQUEST['from'] ?? '-7 days');
$to = strtotime($_REQUEST['to'] ?? 'now');

$report = new ActivityReport(new SqliteStorage($_ENV['ACTIVITY_LOG_DSN'] ?? 'sqlite:/local/activity_log.sqlite'));
$rows = $report->summary($from, $to);

require_once $_SERVER['DOCUMENT_ROOT'] . '/bitrix/modules/main/include/prolog_admin_after.php';

$sTableID = 'nikitau_activity_log';
$oSort = new CAdminUiSorting($sTableID, 'hits', 'DESC');
$lAdmin = new CAdminUiList($sTableID, $oSort);

$lAdmin->AddHeaders([
    ['id' => 'USER_ID', 'content' => 'ID пользователя'],
    ['id' => 'HITS', 'content' => 'Просмотров страниц'],
    ['id' => 'TOTAL_MIN', 'content' => 'Время на сайте, мин'],
]);

foreach ($rows as $row) {
    $lAdmin->AddRow($row['user_id'], [
        'USER_ID' => $row['user_id'],
        'HITS' => $row['hits'],
        'TOTAL_MIN' => round($row['total_seconds'] / 60, 1),
    ]);
}

$lAdmin->CheckListMode();
$lAdmin->DisplayList();

require $_SERVER['DOCUMENT_ROOT'] . '/bitrix/modules/main/include/epilog_admin.php';
