# Running Tests

## PHPUnit Tests

Tests are organized under the `tests/` directory:

```
tests/
├── bootstrap.php           # Test bootstrap
├── Unit/                   # Unit tests
│   ├── Db/                 # Database tests
│   ├── Controller/         # Controller tests
│   └── Util/               # Utility tests
└── Integration/            # Integration tests (optional)
```

## Running locally

```bash
# All tests (via npm scripts)
npm run test

# With coverage report (HTML)
npm run test:coverage

# Specific test suite
vendor/bin/phpunit tests/Unit/Db/

# Verbose output
vendor/bin/phpunit --testdox
```

## Required dependencies

Installed automatically in GitHub Actions via `composer install`.

Install locally:
```bash
composer require --dev phpunit/phpunit ^9.5
composer require --dev phpunit/php-code-coverage
```

The checked-in Nextcloud picker bundles are rebuilt with Node.js 24:

```bash
npm ci
npm run build
```

The shared picker wrapper uses Dialogs 4 for Nextcloud 25–27, Dialogs 5 for
28–30, Dialogs 7 for 31–34, and Dialogs 8 for 35. These ranges follow the
[@nextcloud/dialogs compatibility table](https://github.com/nextcloud-libraries/nextcloud-dialogs#version-compatibility).

The picker and notification sound controls have standalone JavaScript tests, runnable with Deno:

```bash
deno test --allow-read=js/settings.js tests/notification-sound-controls.test.js tests/preset-folder-picker.test.js tests/picker.test.js tests/layout-slider.test.js
```

## Coverage

Coverage reports are generated and uploaded to Codecov:
https://codecov.io/gh/lmaertin/nextcloud-digitalsignage

## Writing new tests

Structure:
```php
namespace OCA\DigitalSignage\Tests\Unit\...;

class MyTest extends TestCase {
    public function testSomething(): void {
        $this->assertEquals($expected, $actual);
    }
}
```

Namespacing: `OCA\DigitalSignage\Tests\Unit\[Namespace]`
Filename: `[Class]Test.php`
