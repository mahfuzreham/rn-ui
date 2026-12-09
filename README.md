# ResellNom Client Portal

Laravel 12 client portal for ResellNom, integrated with the existing WHMCS backend.

## Domains and source of truth

- Client portal: `https://billing.resellnom.com` (Server B)
- WHMCS backend: `https://my.resellnom.com` (Server A)
- WHMCS API: `https://my.resellnom.com/includes/api.php` (server-side only)

WHMCS remains authoritative for customer identity, services, domains, orders, invoices, payment state, tickets and Student Discount eligibility. Laravel does not duplicate customer passwords or billing records.

## Implemented portal workflows

- Signed one-time WHMCS SSO with nonce replay protection
- Client dashboard with services, domains, invoices and tickets
- WHMCS product catalogue and order submission using the authenticated session client ID
- Payment-method validation against WHMCS and invoice checkout redirect
- Invoice ownership verification before redirecting to WHMCS checkout
- Support ticket creation, ticket ownership verification, ticket display and replies
- Student Discount page that redirects to the configured WHMCS addon URL (the addon continues to own verification)
- Separate admin login and encrypted settings storage for addon URL and support department
- cPanel deployment guides and GitHub Actions CI

## Install

Requirements: PHP 8.3+, Composer 2, cURL, OpenSSL, Mbstring, JSON and HTTPS.

```bash
git clone https://github.com/mahfuzreham/rn-ui.git resellnom-client-portal
cd resellnom-client-portal
composer install --no-dev --prefer-dist --optimize-autoloader
cp .env.example .env
php artisan key:generate
php artisan portal:installer-token
```

Point the billing subdomain document root to the project's `public/` directory. Keep the project root and `.env` outside the public document root. Complete the web installer at `/install`.

Configure a long random `PORTAL_ADMIN_PASSWORD` (at least 32 characters), `WHMCS_IDENTIFIER`, `WHMCS_SECRET`, and the SSO secret. Configure `WHMCS_SUPPORT_DEPARTMENT_ID` or save the department in Admin Settings. Configure the actual Student Discount addon HTTPS URL only after confirming the installed addon's route.

## Required WHMCS API permissions

At minimum, enable the actions used by the portal: `GetCurrencies`, `GetClientsDetails`, `GetClientsProducts`, `GetClientsDomains`, `GetInvoices`, `GetTickets`, `GetProducts`, `GetPaymentMethods`, `AddOrder`, `GetInvoice`, `OpenTicket`, `GetTicket`, and `AddTicketReply`. Apply least privilege and restrict API access to the portal server's outbound IP where supported.

## Important release checks

This branch implements the application workflows, but it has not been tested against ResellNom's live WHMCS configuration or Student Discount addon. WHMCS versions, custom fields, product configuration, gateway availability, ticket department IDs, and addon URL must be validated on a staging WHMCS account before production. Do not enable live order placement until that test passes.

Run `composer test` and deploy only after CI and staging checks pass. Never commit `.env`, credentials, student documents, or customer data.

## Documentation

- [Architecture](docs/ARCHITECTURE.md)
- [cPanel deployment](docs/DEPLOYMENT-CPANEL.md)
- [Update from GitHub](docs/UPDATE-CPANEL.md)
- [Installer](docs/INSTALLER.md)
- [WHMCS SSO](docs/WHMCS-SSO.md)
- [Implementation roadmap](docs/IMPLEMENTATION-ROADMAP.md)
