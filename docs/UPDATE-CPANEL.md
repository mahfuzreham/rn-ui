# Update deployment from GitHub

Run these commands from the Laravel project root on Server B. The expected private project path is `~/rn-ui`.

```bash
cd ~/rn-ui
git pull --ff-only origin main
PHP_BIN=/opt/cpanel/ea-php83/root/usr/bin/php
$PHP_BIN ~/bin/composer install --no-dev --prefer-dist --optimize-autoloader
$PHP_BIN artisan optimize:clear
$PHP_BIN artisan optimize
chmod 600 .env
chmod -R 775 storage bootstrap/cache
```

If your cPanel account uses a different PHP 8.3 CLI path, replace `PHP_BIN` with the path confirmed by your host. Do not run migrations against the WHMCS database.

## WHMCS hook update

Copy the current hook file from:

`~/rn-ui/whmcs-integration/includes/hooks/resellnom-portal-sso.php`

to the WHMCS installation's `includes/hooks/` directory on Server A. Preserve the real shared secret you configured; do not overwrite it with the repository placeholder. Ensure the hook's `$sharedSecret` exactly matches `WHMCS_SSO_SECRET` in the Laravel `.env`.

## Important

- Do not run `git pull` from inside `public_html` if the Laravel project root is still publicly accessible.
- The domain document root must point to `~/rn-ui/public`.
- Keep `.env`, `storage/`, and `vendor/` outside the document root.
- Do not run `php artisan migrate` against WHMCS. This portal currently reads WHMCS data through its API.
