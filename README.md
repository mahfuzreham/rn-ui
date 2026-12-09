# ResellNom Billing & Hosting Automation Platform

Standalone Laravel 12 platform for ResellNom. The application owns its customer, admin, product, billing and integration databases. It does not require WHMCS or the WHMCS API to run.

## Core architecture

- Laravel 12 / PHP 8.3+
- MySQL as the platform's own primary database
- Separate administrator identity and a single canonical billing customer identity store
- Platform admin control panel with module registry
- Encrypted SMTP configuration and test-email workflow
- Extensible driver architecture for payment gateways, hosting panels, domain registrars and other addons
- Separate, read-only WHMCS SQL-dump migration source for historical data import only

## Current implementation

- Standalone platform admin login backed by `platform_admins`
- Native customer registration, login, logout and client dashboard backed by `billing_customers`
- Integration configuration screens for payment gateways, hosting panels and domain registrars; secrets encrypted at rest and integrations default disabled
- Admin dashboard and module registry
- Module types: domain registrar, hosting panel, payment gateway, notification and general addon
- Module registration does not execute arbitrary uploaded PHP; a trusted driver class must be installed and reviewed before activation
- SMTP host, port, TLS/SSL, username and encrypted password configuration
- SMTP test email
- Own database foundation for customers, products, services, domains, orders, invoices, invoice items, payments, allocations, credit ledger, support tickets and replies
- Migration foundation for source inventory, batch checkpoints, legacy ID mapping and row errors
- WHMCS dump inventory command; source DB is separate and must be SELECT-only

## Admin setup

Set the following values in the private server `.env` before first admin login:

```dotenv
PLATFORM_BOOTSTRAP_ADMIN_EMAIL=admin@example.com
PLATFORM_BOOTSTRAP_ADMIN_PASSWORD=use-a-unique-long-random-password
```

The bootstrap credentials are used only when the `platform_admins` table is empty. On first successful login, the password is hashed into the platform database. Remove the bootstrap password from `.env` after first login and retain secure recovery procedures.

Admin routes:

- `/admin/login`
- `/admin`
- `/admin/modules`
- `/admin/settings`

## Install / update

Requirements: PHP 8.3+, Composer 2, MySQL 8+ or compatible MariaDB, cURL, OpenSSL, Mbstring, JSON and HTTPS.

```bash
composer install --no-dev --prefer-dist --optimize-autoloader
cp .env.example .env
php artisan key:generate
php artisan migrate --force
php artisan config:clear
php artisan route:clear
php artisan view:clear
```

Point the billing domain document root to `public/`. Keep `.env`, source dumps and all private migration artifacts outside the public web root.

## Addon / driver architecture

Register module metadata in Admin > Modules. Drivers are trusted PHP classes deployed with the application, not arbitrary PHP uploaded through the admin UI.

Planned driver contracts:

- `PaymentGatewayDriver`: create checkout, verify callback/webhook, refund, query transaction
- `HostingPanelDriver`: create/suspend/unsuspend/terminate service, change package, usage/status
- `DomainRegistrarDriver`: availability, register, transfer, renew, nameserver and contact updates
- `NotificationDriver`: email, SMS and messaging channels

Initial integration targets: cPanel/WHM, Plesk, custom hosting panels, bKash, Nagad, ShurjoPay, Stripe and manual bank transfer. Each driver must be implemented and tested against the provider's official API before it can be activated. No integration is claimed complete merely because its module is registered.

## WHMCS historical migration

WHMCS is not an application runtime dependency. It is retained only as an optional historical migration source.

1. Restore a WHMCS 9.0.1 SQL dump into a separate isolated MySQL database.
2. Use table prefix `tbl`.
3. Configure a SELECT-only `migration_source` database connection.
4. Run `php artisan resellnom:migration-inventory --confirm-source`.
5. Review every custom addon table and map it before importing customer or financial data.

Do not upload database dumps or customer records to GitHub/chat. Never write to the original WHMCS database. Do not cut over until count, relationship, invoice, payment and balance reconciliation has passed.

## Security

- Keep secrets in private environment/config storage.
- Gateway credentials and SMTP passwords must be encrypted at rest.
- Verify payment webhooks cryptographically and against provider-side transaction status.
- Never mark invoices paid based on browser redirects.
- Use least-privilege database users and backups.
- Module registration must never execute untrusted code.
- Reconcile financial records exactly before migration cutover.

## Status

This repository is in active conversion from the former WHMCS-connected portal. The admin foundation and initial standalone schema are being added incrementally. Customer-facing order, invoice, payment and service workflows; password recovery and email verification; full role/permission management; executable addon lifecycle; concrete payment drivers; registrar drivers; cPanel/Plesk provisioning drivers; complete addon migration mappings and end-to-end tests remain implementation work. Do not use it as a production WHMCS replacement until those items are completed and tested.
