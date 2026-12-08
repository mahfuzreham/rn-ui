# Architecture

## Confirmed domains

- Laravel custom client portal: `billing.resellnom.com` (separate Server B)
- WHMCS backend/customer database: `my.resellnom.com` (Server A)
- WHMCS API: `https://my.resellnom.com/includes/api.php`

## Source of truth

WHMCS owns customer identity, passwords, clients, hosting services, domains, orders, invoices, transactions, support tickets, Student Discount applications, verification decisions, and billing calculations.

Laravel is a presentation and integration layer. It must not create an independent customer/password database, modify WHMCS data directly in SQL, or calculate authoritative invoice totals.

## Authentication design

The production implementation must authenticate against WHMCS using a supported, tested flow and map the verified WHMCS client ID into the server-side session. Never accept a client ID as proof of identity. SSO links must be created server-side and restricted to the exact WHMCS host `my.resellnom.com`.

The initial repository deliberately does not pretend to provide authentication. Do not enable private customer pages until the WHMCS authentication and session lifecycle are implemented and tested.

## API design

All WHMCS API calls are server-to-server HTTPS POST requests. API credentials stay in the Laravel environment. Use a dedicated least-privilege WHMCS API role, source-IP restrictions, bounded timeouts, SSL verification, response validation, and redacted logs.

## Data design

Optional Laravel storage is restricted to UI preferences, short-lived cache, and operational audit data. Customer, invoice, payment, service, and student-verification records remain authoritative in WHMCS.

## Billing and checkout

Orders, invoices, payment gateway flows, renewal calculations, and Student Discount application remain WHMCS-owned. Laravel may initiate supported WHMCS actions and render verified results, but must never declare a payment paid based on a browser redirect.

## Theme

The portal offers light and dark themes. Theme preference is currently stored locally in the browser; no customer profile database is required.
