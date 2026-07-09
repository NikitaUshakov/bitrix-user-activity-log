# bitrix-user-activity-log

Bitrix admin module: per-user page visit history and time-on-site, filterable
by date range. Built for a "Пользователи" admin grid feature: pick a user and
a period, see how long they spent on the site, which pages they visited and
in what order, and how that breaks down by section.

## How it works

There's no browser-side "leave page" event to rely on, so instead of adding
JS beacons, each page load logs one row (`user_id`, `url`, `section`,
`hit_at`). Time spent on a given page is estimated as the gap to that user's
*next* hit, capped at a 30-minute idle timeout — a longer gap means the
visit ended (closed the tab, came back the next day), not that they sat on
one page for hours. This is the same heuristic most lightweight "online
activity" trackers use, and it needs nothing beyond a page load hook.

- `src/Tracker.php` — logs a hit, derives the section from the URL's first
  path segment.
- `src/Report/ActivityReport.php` — turns raw hits into the admin grid's two
  views: `summary()` (one row per active user, for the overview list) and
  `forUser()` (full timeline for one user, with per-page duration and a
  per-section breakdown).
- `src/Storage/` — storage behind a small interface, backed by PDO/SQLite so
  the whole thing runs and tests without a Bitrix install.

## Wiring into a real Bitrix site

The `bitrix/` folder shows the actual integration points (not part of the
test suite — they need a live Bitrix core to load):

- `bitrix/init_hook.php` — an `OnEpilog` handler for
  `/local/php_interface/init.php` that logs a hit for every authorized page
  view.
- `bitrix/lib/VisitTable.php` — the same schema as a D7
  `\Bitrix\Main\Entity\DataManager` entity, for storing hits in the site's
  own DB instead of a separate SQLite file.
- `bitrix/admin/user_activity_log.php` — a `CAdminUiList`-based admin page
  skeleton for `/bitrix/admin/user_activity_log.php`, rendering
  `ActivityReport::summary()`.

Swapping `SqliteStorage` for a `VisitTable`-backed implementation of
`StorageInterface` is the only change needed to move from the offline demo
to a production Bitrix site — nothing else in `src/` depends on Bitrix.

## Run it

No Composer needed, a tiny PSR-4 autoloader in `bootstrap.php` covers it.

```bash
php demo.php                                          # offline demo, in-memory SQLite

composer install && vendor/bin/phpunit                # tests, if you have Composer
# or, without Composer:
curl -sL https://phar.phpunit.de/phpunit-10.phar -o phpunit.phar && php phpunit.phar
```

13 tests cover: hit logging, section parsing, duration-from-gap math, the
30-minute idle cutoff, per-section aggregation, date-range filtering, and
the multi-user summary view.
