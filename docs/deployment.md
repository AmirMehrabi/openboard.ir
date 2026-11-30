# OpenBoard deployment

Use PHP 8.5 with the Laravel-required extensions and Intl, PDO PostgreSQL, XMLWriter, Redis and PCNTL for the queue worker. The production build uses Node 22.12 or newer in the Node 22 line, or a supported newer Node line. Serve the application through Nginx and PHP-FPM with PostgreSQL and a private Redis instance.

## Build a release

1. Run `composer install --no-dev --prefer-dist --optimize-autoloader`, `composer audit --locked --no-dev`, `npm ci`, and `npm run build` in CI or the release directory. Keep the generated Vite manifest and assets in the release.
2. Provision a PostgreSQL database and an application role limited to that database. Keep PostgreSQL and Redis private.
3. Link the shared, restricted production `.env` to the release. Set `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL=https://openboard.ir`, a persistent `APP_KEY`, `DB_CONNECTION=pgsql`, `SESSION_SECURE_COOKIE=true`, and `BOARD_DEMO=false`. Use Redis for shared session, cache and queue state. Set the PostgreSQL and Redis credentials through the server's secret store.
4. Set `MAIL_MAILER=smtp`, `MAIL_SCHEME`, `MAIL_HOST`, `MAIL_PORT`, `MAIL_USERNAME`, `MAIL_PASSWORD`, and `MAIL_FROM_ADDRESS` from the SMTP provider. Use the provider's documented TLS mode. Keep the credentials out of chat transcripts, command histories, and source control.
5. Grant the PHP-FPM account write access to `storage` and `bootstrap/cache`. Back up the database, then run `php8.5 artisan migrate --force` and `php8.5 artisan optimize`. Switch the release symlink after the checks pass.
6. Install the Nginx template in `deploy`, adapting the PHP socket and certificate paths. Provision and validate TLS first. Run `nginx -t` before reloading. Enable the optional systemd queue worker and reload it after each release.
7. Schedule `cd /srv/openboard/current && /usr/bin/php8.5 artisan schedule:run` every minute as the application user. This runs ranking refresh and daily reconciliation.
8. Create and verify a real account, then run `php8.5 artisan board:moderator <email>` from a private terminal. Enroll the one-time secret in the moderator's authenticator. Re-running the command rotates the secret. Open `/moderation` with the password and a fresh code.

## Acceptance on staging

Check `/up`, the homepage, registration, verification, password reset, submission, replies, and moderation. Test incoming email on real addresses and verify sender authentication with the SMTP provider. Test the second factor on a real authenticator. Confirm the feed begins at New with scores and voting hidden. Enable each voting flag deliberately on staging and confirm a vote, repeat request, and retraction leave the expected total.

Keep independent rollback copies of the previous release, shared application key, and PostgreSQL backups. Use `pg_dump -Fc` and test restoration into a separate database with `pg_restore --exit-on-error`. For an application rollback, restore the previous release symlink and restart workers. Confirm schema compatibility before rolling back application code or apply a forward fix. Never point a restore test at the production database.

No production traffic or SMTP delivery has been configured by this repository.

## GitHub production deployment

The production host runs the webhook and deployment units in `deploy/autodeploy`. Configure a JSON push webhook at `https://openboard.ir/_deploy/github` and put the contents of `/etc/openboard/webhook-secret` into GitHub's Secret field. Keep TLS verification enabled. The endpoint authenticates the raw-body HMAC, accepts pushes to `master` from `AmirMehrabi/openboard.ir`, and queues a deployment. The worker fetches the latest commit independently, serializes deployments, builds in a separate release directory, and atomically switches `/srv/openboard/current`. A failed post-switch local application check reverts the code symlink. Database migrations must remain backward-compatible with the preceding release. Before migrations on an existing installation, the worker stores a private PostgreSQL backup.

Use `journalctl -u openboard-deploy -u openboard-webhook` for delivery and activation diagnostics. Keep the app and webhook secrets in their existing protected files across releases.
