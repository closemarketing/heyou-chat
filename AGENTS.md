# Project

Heyou Chat: WordPress plugin that loads the Heyou chat widget and syncs content with Heyou through a signed REST API and webhooks. All code, comments, issues and pull requests are written in English.

## Coding Standards

Enforced by `.phpcs.xml.dist` (WordPress Coding Standards):

- **Tabs** for indentation (never spaces)
- **Yoda conditions** always (`if ( 'value' === $var )`)
- PHP inline comments start with capital letter, end with period; keep them concise
- Global prefixes: `heyou_`, `Heyou_`, `HEYOU_`
- Text domain: `heyou-chat` (plugin name: Heyou Chat)
- Align consecutive `=` assignments vertically — use the minimum spaces needed to reach column alignment, one space on each side of the operator
- **JavaScript**: Vanilla JS only — no jQuery
- PHPStan runs at level 1 against `includes/` using bootstrap at `tests/phpstan-bootstrap.php`
- Ensure lint tests pass before considering a change complete
- Create unit tests for new functions/code when applicable

## Development Commands

All commands run from this directory (`wp-content/plugins/slug/`):

| Command | Purpose |
|---|---|
| `phpcs --standard=.phpcs.xml.dist .` | Run PHP_CodeSniffer (WordPress coding standards) |
| `phpcbf --standard=.phpcs.xml.dist .` | Auto-fix coding standard issues |

PHPStan, PHPUnit and Composer scripts are not set up yet.

**Run a single test file:**
```bash
vendor/bin/phpunit tests/Unit/test-helpers-functions.php
```

**PHPUnit test setup** (requires MySQL):
```bash
sudo mysqld_safe &
composer test-install
composer test
```
If tests hang during teardown, use: `timeout 120 vendor/bin/phpunit`


## Test Enforcement

- Every change must be programmatically tested. Write a new test or update an existing test, then run the affected tests to make sure they pass.
- Run the minimum number of tests needed to ensure code quality and speed. Use `php artisan test` with a specific filename or filter.

## Release Process

Published on WordPress.org as `heyou-chat` (SVN owner account: `closetechnology`).

1. Bump the version in `heyou-chat.php` (plugin header `Version:` and `HEYOU_CHAT_VERSION`) and `readme.txt` (`Stable tag:`). Keep all three in sync.
2. Add a `= x.y.z =` entry to the `readme.txt` **Changelog**.
3. Merge to `main`.
4. Publish a GitHub release with tag `x.y.z` (or `vx.y.z`) from `main`.
5. `.github/workflows/deploy.yml` checks the versions match, commits trunk and `tags/x.y.z` to WordPress.org SVN (files filtered by `.distignore`, assets from `.wordpress-org/`) and attaches the zip to the release.

Readme or `.wordpress-org/` changes merged to `main` are pushed to SVN on their own by `.github/workflows/wporg-assets.yml`, without a new version.

The Live Preview on WordPress.org uses `.wordpress-org/blueprints/blueprint.json` (installs the plugin from WordPress.org and opens Settings > Heyou Chat).

Do not deploy manually. Both workflows use the organization secrets `SVN_USERNAME_CTECH` and `SVN_PASSWORD_CTECH`.
