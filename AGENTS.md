# Project

## Coding Standards

Enforced by `.phpcs.xml.dist` (WordPress Coding Standards):

- **Tabs** for indentation (never spaces)
- **Yoda conditions** always (`if ( 'value' === $var )`)
- PHP inline comments start with capital letter, end with period; keep them concise
- Global prefixes: `formscrm_`, `FormsCRM_`, `CRMLIB_`, `GFCRM`, `fcrm_`, `FCRM_`
- Text domain: `formscrm`
- Align consecutive `=` assignments vertically — use the minimum spaces needed to reach column alignment, one space on each side of the operator
- **JavaScript**: Vanilla JS only — no jQuery
- PHPStan runs at level 1 against `includes/` using bootstrap at `tests/phpstan-bootstrap.php`
- Ensure lint tests pass before considering a change complete
- Create unit tests for new functions/code when applicable

## Development Commands

All commands run from this directory (`wp-content/plugins/slug/`):

| Command | Purpose |
|---|---|
| `composer lint` | Run PHP_CodeSniffer (WordPress coding standards) |
| `composer format` | Auto-fix coding standard issues |
| `composer phpstan` | Run PHPStan static analysis (level 1, `includes/` only) |
| `composer test` | Run PHPUnit integration tests (requires MySQL with `wordpress_test` DB) |
| `composer test-debug` | Run PHPUnit with Xdebug enabled |
| `composer test-install` | Install WordPress test suite and create test DB |
| `npm run wp` | Start WordPress Playground at http://127.0.0.1 (no MySQL needed) |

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
