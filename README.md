# OpenBoard

OpenBoard is a Persian-first discussion and link-sharing community. The production application begins with a chronological feed and private voting controls disabled. Persian and English interfaces both display Jalali dates.

## Local development

Use PHP 8.5 and install the PHP and Node dependencies. In a fresh checkout, copy `.env.example` to `.env`, create `database/database.sqlite` if you use SQLite, then run:

```sh
composer install
php artisan key:generate
php artisan migrate
npm ci
npm run build
php artisan serve
```

Verify registration and password reset using the local log mailer. Set `BOARD_DEMO=true` locally to inspect the original fixture-only UI. The live application uses an empty database before real members sign up. Run `php artisan test` for the test suite.

## Deployment

See [deployment](docs/deployment.md), [voting and ranking](docs/ranking.md), [design system](docs/design-system.md), and [launch status](docs/launch-status.md).
