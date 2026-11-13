# Project

Heyou Chat: WordPress plugin that loads the Heyou chat widget and syncs content with Heyou through a signed REST API and webhooks. All code, comments, issues and pull requests are written in English.

## Coding Standards

Enforced by `.phpcs.xml.dist` (WordPress Coding Standards):

- **Tabs** for indentation (never spaces)
- **Yoda conditions** always (`if ( 'value' === $var )`)
- PHP inline comments start with capital letter, end with period; keep them concise
- Global prefixes: `heyou_`, `Heyou_`, `HEYOU_`
- Text domain: `heyou-connector` (plugin name: Heyou Chat; repository and slug keep `heyou-connector`)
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
