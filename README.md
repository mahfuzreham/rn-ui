# ResellNom Client Portal

Laravel-based ResellNom-branded client dashboard powered by the existing WHMCS backend.

## Domain architecture

- **Laravel client portal:** `https://billing.resellnom.com`
- **WHMCS backend and customer database:** `https://my.resellnom.com`
- **WHMCS API:** `https://my.resellnom.com/includes/api.php` (server-side only)

WHMCS remains the source of truth for client accounts, credentials, services, domains, orders, invoices, transactions, support tickets, and Student Discount verification/billing. Laravel is the presentation and integration layer. Do not create a second customer/password database or connect Laravel directly to the WHMCS database.

## Project status

This repository is the deployment/bootstrap foundation. The Laravel application source and integration modules are being added in staged commits. Do not point production DNS to this repository until the Laravel public entry point, authentication/SSO, API integration, and release checks are complete.

## Requirements

- PHP 8.3+
- Composer 2
- MySQL/MariaDB for Laravel-only portal preferences/cache if needed
- Laravel 12
- HTTPS on both subdomains
- WHMCS API credentials with least-privilege role

## Security

- Never commit `.env`, WHMCS API credentials, customer data, Student ID images, private keys, or production backups.
- WHMCS API calls must be made from Laravel server-side code.
- Never accept a WHMCS client ID from an untrusted browser parameter; resolve it from the authenticated server-side identity.
- Validate SSO redirect destinations against the exact WHMCS host.
- Keep Student ID documents in private storage, never under the public web root.
- WHMCS remains authoritative for billing and customer records.

## Planned deployment

The live Laravel document root must point to the Laravel project's `public/` directory. Keep the Laravel project root, `.env`, `storage/`, and `vendor/` outside the document root.

Detailed cPanel deployment instructions will be maintained in [docs/DEPLOYMENT-CPANEL.md](docs/DEPLOYMENT-CPANEL.md).

## License

All rights reserved unless a separate license is added by the repository owner.
