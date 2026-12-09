# ResellNom Standalone Platform Architecture

## Product direction

This repository is the first-party ResellNom Hosting & Billing Automation Platform. It is independent of WHMCS. Its own MySQL database is authoritative for platform administrators, customers, products, services, domains, orders, invoices, payments, credit ledger, support and integration configuration.

## Runtime boundaries

- No WHMCS API client, SSO bridge, WHMCS authentication middleware, or WHMCS runtime configuration is part of the application.
- WHMCS exists only as an optional historical data source for one-time migration from an isolated SQL dump.
- The migration source must be a separate MySQL connection with SELECT-only privileges. Never connect the importer to the writable production WHMCS database.
- The target application must continue to run if the WHMCS server is offline or decommissioned.

## Integration architecture

All external integrations are first-party ResellNom modules with stable driver contracts and capability declarations.

- Payment gateway drivers: create checkout, verify callback/webhook, query transaction, refund.
- Hosting panel drivers: create, suspend, unsuspend, terminate, package change, usage/status.
- Domain registrar drivers: availability, register, transfer, renew, nameserver and contact changes.
- Notification drivers: SMTP/email, SMS and other channels.
- General addons: isolated business modules with explicit permissions and configuration.

Initial targets include cPanel/WHM, Plesk, custom hosting panels, bKash, Nagad, ShurjoPay, Stripe and manual bank transfer. Registering a module is not the same as implementing its provider driver. Driver code must be reviewed, installed and tested before activation. The admin UI must never execute arbitrary uploaded PHP.

## Security

- Store gateway, registrar, hosting-panel and SMTP secrets encrypted at rest.
- Keep application encryption keys and DB credentials outside source control.
- Verify gateway callbacks cryptographically and confirm transactions with the provider.
- Never mark an invoice paid from a browser redirect.
- Use least-privilege database accounts, rate limits, audit events and secure backups.
- Do not store raw card data or CVV.

## Migration model

WHMCS SQL dump extraction is a separate, optional migration tool. It inventories schema, addon tables and files before data mapping. Import is chunked, idempotent and resumable. Original WHMCS IDs are retained in source maps. Historical invoices, payments and credits must be reconciled before cutover. The old WHMCS system is not queried by runtime customer or admin requests.

## Current implementation status

The repository currently contains the standalone admin foundation, initial own-database schema, module registry, encrypted SMTP settings and WHMCS dump inventory foundation. Full customer authentication, billing workflows, provider drivers, module packaging/signature verification, granular role/permission UI, addon-specific migrations and production end-to-end tests remain to be completed.
