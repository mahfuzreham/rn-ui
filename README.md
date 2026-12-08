# ResellNom Client Portal

Laravel 12 client dashboard foundation for ResellNom, integrated with the existing WHMCS backend.

## Confirmed domains

- **Laravel custom client portal:** `https://billing.resellnom.com` (Server B)
- **WHMCS backend and customer database:** `https://my.resellnom.com` (Server A)
- **WHMCS API:** `https://my.resellnom.com/includes/api.php` (server-side only)

WHMCS remains the single source of truth for customer accounts, passwords, services, domains, orders, invoices, payments, support tickets, and Student Discount verification/billing. Laravel is the presentation and integration layer; it must not create a second customer/password database or connect directly to the WHMCS database.

## Included

- Laravel 12 project foundation
- ResellNom branded responsive dashboard shell
- Dark / light / system theme preference
- Server-side WHMCS API client foundation
- Signed, one-time WHMCS-to-Laravel SSO bridge and hook example
- Session-protected client dashboard with live services, domains, invoices and tickets
- WHMCS API health endpoint
- One-time-token protected web installer at `/install`
- cPanel deployment and installer documentation
- GitHub Actions PHP syntax checks

## Install from GitHub

Requirements: PHP 8.3+, Composer 2, cURL, OpenSSL, Mbstring, JSON, HTTPS, and cPanel SSH access.

```bash
cd ~
git clone https://github.com/mahfuzreham/rn-ui.git resellnom-client-portal
cd ~/resellnom-client-portal
composer install --no-dev --prefer-dist --optimize-autoloader
cp .env.example .env
php artisan key:generate
php artisan portal:installer-token
```

Point `billing.resellnom.com` document root to the project's `public/` directory. Keep the project root and `.env` outside the public document root.

Open `https://billing.resellnom.com/install`, enter the one-time token printed by the Artisan command, and configure the WHMCS API connection. The installer tests WHMCS over verified HTTPS before saving the configuration. Full steps: [docs/INSTALLER.md](docs/INSTALLER.md).

## Security

- Never commit `.env`, WHMCS API credentials, customer data, Student ID images, private keys, or production backups.
- Keep WHMCS API credentials on the Laravel server only.
- Use a least-privilege WHMCS API role and restrict it to Server B's static outbound IP where supported.
- Keep TLS verification enabled.
- Installer is protected by a one-time token and locks after successful configuration.
- Do not expose private customer pages until WHMCS-backed authentication and SSO are implemented and tested.

## Current implementation status

The installer configures the Laravel portal URL and validates WHMCS API connectivity. The current dashboard is a branded foundation, not yet a complete production customer portal. WHMCS-backed login/SSO, real services/domains/invoice data, order and payment workflows, support actions, and Student Discount UI integration remain implementation milestones and require staging tests against the actual WHMCS version.

## Documentation

- [Architecture](docs/ARCHITECTURE.md)
- [cPanel deployment](docs/DEPLOYMENT-CPANEL.md)
- [Update from GitHub on cPanel](docs/UPDATE-CPANEL.md)
- [Web installer](docs/INSTALLER.md)
- [WHMCS SSO setup](docs/WHMCS-SSO.md)
- [Implementation roadmap](docs/IMPLEMENTATION-ROADMAP.md)

All rights reserved unless a separate license is added by the repository owner.
