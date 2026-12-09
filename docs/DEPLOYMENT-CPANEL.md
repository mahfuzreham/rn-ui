# cPanel deployment — ResellNom Client Portal

## Confirmed domain mapping

- Laravel client portal: `https://billing.resellnom.com` (Server B)
- WHMCS backend and customer database: `https://my.resellnom.com` (Server A)
- WHMCS API: `https://my.resellnom.com/includes/api.php` (server-side only)

WHMCS remains the single source of truth for customers, passwords, services, domains, orders, invoices, payments, tickets, and Student Discount records. Do not create duplicate customer accounts in Laravel and do not connect Laravel directly to the WHMCS database.

## Server B requirements

- cPanel/CloudLinux account for `billing.resellnom.com`
- PHP 8.3+ with Laravel-required extensions
- Composer 2
- MySQL/MariaDB only if local portal preferences/cache are enabled
- HTTPS certificate
- SSH/Terminal access
- Outbound HTTPS access to `my.resellnom.com`

## DNS and document root

1. Point the `billing` DNS record to Server B's IP.
2. Keep `my.resellnom.com` pointed to Server A.
3. Install SSL on both hosts.

**Preferred setup:** set the `billing.resellnom.com` document root to the Laravel project's `public/` directory. Keep the application root and secrets outside the public document root.

**cPanel Main Domain fallback:** some cPanel accounts do not allow changing the Main Domain document root from `public_html`. If the domain must use `public_html` as its document root, this repository now includes a root `index.php` and root `.htaccess` designed for that layout. Keep the entire Laravel project in `public_html`, deploy these two root files, and retain the `public/` directory for static assets. The root `.htaccess` blocks direct web access to Laravel source/runtime directories and common project files, then routes application URLs through the root front controller. **This fallback is less isolated than keeping the Laravel application outside the web root.** Verify that `.env`, `vendor/`, `storage/`, `app/`, and `bootstrap/` return 403/404 and that the installer/login pages work before going live.

Example fallback layout:

```text
/home/CPANELUSER/public_html/   # cPanel Main Domain document root
  app/ bootstrap/ config/ database/ resources/ routes/ storage/ vendor/
  .env
  index.php                     # root Laravel front controller
  .htaccess                     # root security + rewrite rules
  public/                       # public CSS/JS assets and standard public entry point
```

Never remove the root security `.htaccess` or replace it with the contents of `public/.htaccess` in this fallback layout.

## Install

Check the PHP 8.3 CLI binary provided by the host. Common cPanel EA-PHP path:

```bash
/opt/cpanel/ea-php83/root/usr/bin/php -v
```

CloudLinux Alt-PHP path may differ. Use the path shown by the hosting provider; do not assume it.

Clone the repository:

```bash
cd ~
git clone https://github.com/mahfuzreham/rn-ui.git resellnom-client-portal
cd ~/resellnom-client-portal
composer install --no-dev --prefer-dist --optimize-autoloader
cp .env.example .env
```

Edit `.env` with a secure editor. Set:

- `APP_ENV=production`
- `APP_DEBUG=false`
- `APP_URL=https://billing.resellnom.com`
- `WHMCS_BASE_URL=https://my.resellnom.com`
- `WHMCS_API_URL=https://my.resellnom.com/includes/api.php`
- WHMCS API identifier and secret from a restricted API role
- Local DB values only if the portal's optional local database is configured

Then:

```bash
php artisan key:generate
php artisan optimize:clear
php artisan optimize
```

This bootstrap release has no required local customer tables. Do not run migrations against WHMCS. Future portal-only migrations must never duplicate WHMCS customer or billing records.

## Permissions

```bash
chmod 600 .env
chmod -R 775 storage bootstrap/cache
```

Adjust ownership/permissions to the cPanel account and PHP handler. Never use 777.

## WHMCS API

On Server A, create a dedicated WHMCS API role and credential for the portal. Start with read-only actions and add order/ticket actions only when those features are implemented and tested. Restrict the API credential to Server B's static outbound IP where supported.

Never expose API credentials to JavaScript, HTML, logs, or Git. Keep TLS certificate verification enabled.

## SSO

Use WHMCS's supported SSO token API only after a real WHMCS-backed user authentication flow is implemented. Validate the returned redirect hostname exactly against `my.resellnom.com`. SSO tokens are bearer credentials; do not log or persist them.

## Cron

The base UI does not require a queue worker. When scheduled tasks are introduced, configure Laravel's scheduler using the PHP CLI path supplied by the host:

```cron
* * * * * cd /home/CPANELUSER/resellnom-client-portal && /path/to/php artisan schedule:run >> /dev/null 2>&1
```

Do not move or replace the WHMCS billing cron on Server A.

## Go-live checklist

- [ ] DNS for billing.resellnom.com points to Server B
- [ ] my.resellnom.com remains on Server A
- [ ] SSL valid on both hosts
- [ ] billing document root uses Laravel public/ or the documented cPanel Main Domain fallback
- [ ] APP_DEBUG=false
- [ ] .env and private Laravel directories are not web-accessible
- [ ] WHMCS API credential stored only on Server B
- [ ] API role has least privilege
- [ ] API source IP restriction configured
- [ ] Real WHMCS authentication and SSO tested
- [ ] Customer ownership is derived server-side
- [ ] Billing actions tested in WHMCS test environment

## Current implementation scope

The repository bootstrap includes a branded, responsive client-portal shell, theme switching, WHMCS API client foundation, health endpoint, and deployment documentation. Customer login/SSO, real service/invoice data, ordering, payment workflows, ticket operations, Student Discount UI and billing synchronization are not considered production-ready until implemented and integration-tested against the actual WHMCS installation.

## Enable customer SSO and dashboard data

1. Generate a high-entropy shared secret:
   ```bash
   php -r 'echo bin2hex(random_bytes(48)), PHP_EOL;'
   ```
2. Enter this secret in the web installer.
3. Copy `whmcs-integration/includes/hooks/resellnom-portal-sso.php` into the WHMCS installation's `includes/hooks/` directory on Server A.
4. Put the exact same generated secret in the hook's `$sharedSecret` variable.
5. In WHMCS, configure a dedicated API role with the read permissions required for `GetCurrencies`, `GetClientsProducts`, `GetClientsDomains`, `GetInvoices`, and `GetTickets`.
6. Restrict API access to Server B's outbound IP where supported.
7. Refresh Laravel config cache: `php artisan optimize:clear && php artisan optimize`.
8. Sign in to WHMCS as a test client and use the new ResellNom Dashboard navbar link.

See [WHMCS SSO setup](WHMCS-SSO.md). The dashboard currently reads account data only; order, payment and support write operations are not yet enabled.
