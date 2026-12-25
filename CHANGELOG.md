# Release Notes for Page Lock, for Craft

## 1.0.2 - 2026-12-25

### Fixed
- Name rules and URL pattern rules now ignore capital letters and accents when they are matched. MySQL 8 and MariaDB keep "Members" and "members", or "Café" and "cafe", as one rule, so saving "members" after "Members" only changed the password of "Members", and `{% pagelock 'members' %}` was left with no rule and the page open. A pattern such as `Club/*` also did not guard `club/page`. Names and patterns now match the same way on every database, and an exact match still wins where PostgreSQL keeps two rules.
- A GraphQL query run from a console command or a queue job no longer stops with "Calling unknown method: craft\console\Request::getCookies()". Such a query has no unlock cookie, so guarded entries stay hidden from it.

## 1.0.1 - 2026-12-25

### Fixed
- The Protected pages utility no longer shows the URL pattern and name rules, or the link to Manage passwords, to a user who is not an admin. Before, an editor who could not open a section still saw its URL pattern in the list, and the link led to a 403 page. The list of locked entries is unchanged: it still shows only the entries the user may view.
- The plugin's tests can now run on MySQL, MariaDB or PostgreSQL as well as SQLite (set `URGESTA_TEST_DSN`).

## 1.0.0 - 2026-12-24

### Added
- Password rules for one entry, one section, a URL pattern such as `members/*`, or a name used by the `{% pagelock 'name' %}` tag.
- Passwords are stored hashed with PHP's `password_hash`. Changing a password logs every visitor out of that rule.
- A signed, httpOnly cookie keeps a visitor unlocked for a set number of hours.
- Wrong tries are limited. Only a keyed hash that is deleted when the window ends is kept, never an IP address.
- The Protected pages utility lists only entries the user may view in Craft's control panel.
- Guarded pages send headers that stop CDNs, proxies and static page caches from keeping a copy.
- A built-in lock page, or your own template with `{% hook 'pagelock-form' %}`.
- Console commands: `urgesta-page-lock/rules/list`, `set` and `remove`.
- A **Page Lock** screen in the control panel for section, URL pattern and name passwords.
- A **Page password** field type that sets the password for one entry. The password is hashed and never saved in the entry.
- A **Protected pages** utility that lists every locked entry and the rule that locks it.
- A lock page form with plain messages, keyboard focus on the password box, and error text tied to the box for screen readers.
