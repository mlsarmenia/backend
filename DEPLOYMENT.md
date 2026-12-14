# Production deployment

Pushes to `master` deploy automatically through
`.github/workflows/deploy-production.yml`.

The workflow:

1. Connects with a restricted SSH key that can only run the MLS deployment
   command and sends the exact commit SHA over standard input.
2. Fetches the exact pushed commit with a repository-scoped, read-only GitHub
   deploy key stored on the Cloudways server.
3. Builds production Composer dependencies before maintenance mode.
4. Takes a local rollback snapshot while preserving `.env`, `auth.json`,
   `storage`, and `public/storage`.
5. Updates the application, runs database migrations, and rebuilds Laravel
   caches.
6. Checks `https://mlsapp.am`.

## GitHub production configuration

Create a `production` environment with:

- Secret `CLOUDWAYS_DEPLOY_SSH_KEY`: the private half of the restricted
  deployment key.
- Variable `CLOUDWAYS_SSH_USER`: the Cloudways master username.

Limit the environment to the `master` branch. Never commit passwords or private
SSH keys.

### Before switching to a restored Cloudways server

Do not merge a host change until the new server is ready; merging it triggers
production deployment. Update the server IP in the workflow and replace the
entry in `.github/cloudways_known_hosts` with the new server's public SSH host
key, verified through an authenticated Cloudways console or Cloudways support.
Keep strict host-key verification enabled.

Verify that the production SSH username and restricted deployment key still
match the restored server, the server can fetch this repository using its
read-only key, and the installed deployment command points at the restored
application's `public_html` directory. The HTTPS health check alone does not
verify any of these SSH settings.

## Server command

The deployment key is restricted in Cloudways'
`~/.openssh/authorized_keys` to a fixed copy of
`scripts/cloudways-server-deploy.sh` stored outside the application directory.
A separate read-only deploy key grants the server pull access to this
repository only.

The command prepares a release, keeps a rollback copy, and then runs:

```text
composer install --no-dev --no-interaction --prefer-dist --optimize-autoloader
php artisan migrate --force --no-interaction
php artisan optimize:clear
php artisan config:cache
php artisan view:cache
php artisan queue:restart
```

The application enters maintenance mode while these commands run and is
restored automatically if a command fails. Application code and Composer
dependencies are also restored from the local rollback copy on failure.

## Notification infrastructure

Production notifications require SMTP and Redis queue values in the server
`.env`:

```text
QUEUE_CONNECTION=redis
NOTIFICATION_QUEUE=notifications
NOTIFICATION_MAIL_ENABLED=true

MAIL_MAILER=smtp
MAIL_HOST=<provider host>
MAIL_PORT=<provider port>
MAIL_USERNAME=<provider username>
MAIL_PASSWORD=<provider password>
MAIL_ENCRYPTION=tls
MAIL_FROM_ADDRESS=<verified sender>
MAIL_FROM_NAME="${APP_NAME}"
```

Keep all provider credentials in the Cloudways environment, never in Git.
The personal Telegram bot remains disabled until its later implementation.
Keep the estate channel disabled until its production settings are ready.

For the estate Telegram channel, add the bot as a channel administrator and
configure:

```text
TELEGRAM_CHANNEL_NOTIFICATIONS_ENABLED=true
TELEGRAM_CHANNEL_BOT_TOKEN=<bot token>
TELEGRAM_CHANNEL_CHAT_ID=<channel id such as -1001234567890>
TELEGRAM_CHANNEL_ESTATE_STATUS_IDS=3,4
```

Estates are posted when they are public or first enter one of the configured
statuses. Draft and incomplete estates are not posted. Keep the feature
disabled until the bot token, channel ID, Redis queue, and Horizon worker have
all been verified.

Run Horizon under a Cloudways-managed process monitor so it restarts
automatically:

```text
php artisan horizon
```

The worker must process both `default` and `notifications`. After deployment,
verify it with:

```text
php artisan horizon:status
php artisan queue:monitor redis:default,redis:notifications --max=100
```
