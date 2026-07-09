<?php
/**
 * Illustrative only — a D7 ORM entity (\Bitrix\Main\Entity\DataManager) that
 * would replace SqliteStorage's raw table when this module runs inside a
 * real Bitrix site, so the activity log lives in the site's own DB and
 * shows up under Пользователи > (custom) tab like other Bitrix entities.
 * Needs the Bitrix core to load, so it's kept out of the test suite.
 */

namespace Nikitau\ActivityLog\Bitrix;

use Bitrix\Main\Entity\DataManager;
use Bitrix\Main\Entity\IntegerField;
use Bitrix\Main\Entity\StringField;
use Bitrix\Main\Entity\DatetimeField;

class VisitTable extends DataManager
{
    public static function getTableName()
    {
        return 'nikitau_activity_hits';
    }

    public static function getMap()
    {
        return [
            new IntegerField('ID', ['primary' => true, 'autocomplete' => true]),
            new IntegerField('USER_ID', ['required' => true]),
            new StringField('URL', ['required' => true, 'size' => 500]),
            new StringField('SECTION', ['required' => true, 'size' => 100]),
            new DatetimeField('HIT_AT', ['required' => true]),
        ];
    }
}
