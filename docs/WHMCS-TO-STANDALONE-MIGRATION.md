# WHMCS to Standalone ResellNom Billing Migration

## Objective

Replace WHMCS with a first-party ResellNom billing platform. The Laravel application becomes the system of record for customers, authentication, products, services, domains, orders, invoices, payments, credits, support, automation, and administration. WHMCS is retained only as a read-only migration source until reconciliation and cutover are approved.

This is a staged migration. Do not remove the current WHMCS integration or switch production traffic until the migration has passed dry-run, reconciliation, security review, and an approved cutover.

## Non-negotiable migration rules

1. Never write to the live WHMCS database during extraction. Use a consistent database snapshot or read-only database account.
2. Back up the complete WHMCS database and all relevant files before every migration attempt.
3. Preserve original WHMCS IDs in dedicated `legacy_whmcs_id` columns and preserve relationships through explicit ID maps. New primary keys may differ.
4. Every import must be idempotent: re-running the same batch must not create duplicate customers, invoices, transactions, tickets, or services.
5. Import financial records as immutable historical records. Do not recalculate old invoice totals, taxes, credits, exchange rates, or transaction fees using current rules.
6. Do not mark an invoice paid from a redirect, browser parameter, or unverified migration input. Import historical payment status from the verified source snapshot; new payments require verified provider callbacks/reconciliation.
7. Do not copy gateway secrets, API secrets, encryption keys, password reset tokens, active sessions, or raw payment-card data into the new application.
8. Keep migration logs free of passwords, tokens, bank details, identity documents, and other sensitive values.

## Data inventory and target domains

The source inventory must be generated from the actual WHMCS database schema, installed addon schemas, and file storage. The following are required migration domains; optional modules are included when present and in use.

| Domain | Data to migrate |
|---|---|
| Customers and users | Clients, user accounts, user-client relationships, contacts, profile fields, addresses, tax IDs, language, currency, status, email preferences and custom fields |
| Authentication | Email/login identity and security settings where safely portable; force password reset for hashes that cannot be safely and demonstrably verified by the new auth stack; never migrate sessions or reset tokens |
| Catalog | Product groups, products, product descriptions, pricing, currencies, configurable options, product addons, custom fields, billing cycles, server/group references and visibility |
| Hosting and services | Hosting accounts, service status, domain association, username, package, billing dates, next due dates, termination/suspension metadata, dedicated IP and non-secret service metadata |
| Domains | Domain registrations, registrar, nameservers, DNS metadata, registration/expiry/renewal dates, status, contacts and domain addons; registrar credentials and EPP/auth codes require secure re-provisioning, not plaintext migration |
| Orders | Orders, order items, order status, promo references, configurable options, domain orders and provisioning history |
| Billing | Invoices, invoice line items, credit notes/adjustments where applicable, taxes, discounts, late fees, recurring invoice relationships, quotes and quote items |
| Payments | Transactions, refunds, chargebacks, gateway/module reference, transaction IDs, amount, currency, fees, dates and invoice allocations |
| Account balances | Credit balances, credit history, refunds and unapplied payment balances with a reconciled opening balance |
| Support | Departments, tickets, ticket messages/replies, status, priority, timestamps, staff/client authorship, notes, tags and attachments |
| Promotions | Promotion codes, eligibility, usage limits, product restrictions and historical usage |
| Automation | Due-date rules, reminders, suspension/termination queues, renewal jobs, cron configuration and execution history where useful |
| Administration | Staff identities, roles, permission mappings, admin notes and audit history; re-create staff access using new credentials and least privilege |
| Custom modules/addons | Every installed addon table and its linked records, including Student Discount applications/verification metadata and any ResellNom-specific workflows |
| Files | Ticket attachments, client documents, product/service files, logos and other referenced uploads, retaining access controls and checksums |

### Data that must not be blindly copied

- WHMCS configuration secrets, API credentials, gateway secrets, registrar passwords, encryption keys and server root credentials.
- Live sessions, remember-me cookies, password reset tokens, API tokens and one-time authentication challenges.
- Raw card numbers, CVV, magnetic-stripe data or unportable stored payment credentials. Use the payment provider's approved token migration process if available; otherwise customers must add a payment method again.
- Old logs containing credentials or unnecessary sensitive payloads. Import only the audit events required for legal, operational or dispute history, after redaction.

## Migration architecture

- **Extractor:** read-only WHMCS database snapshot reader plus addon/file inventory. No live WHMCS API dependency for bulk extraction.
- **Staging:** isolated encrypted migration workspace with access limited to migration operators. Never stage production customer data in GitHub.
- **Normalizer:** maps WHMCS-specific records into versioned ResellNom domain records while preserving source IDs, original timestamps, amounts and currencies.
- **Importer:** chunked, resumable, idempotent Laravel commands with per-table checkpoints and dead-letter/error reports.
- **Reconciler:** compares source and target counts, primary-key maps, financial totals, balances, invoice/payment allocations, date ranges, attachment counts and file checksums.
- **Cutover:** controlled write freeze, final delta import, DNS/application switch, payment gateway verification and rollback window.

## Proposed implementation phases

### Phase 0 — Source discovery (read-only)

1. Confirm WHMCS version, database engine/version, table prefix, timezone, base currency and all enabled currencies.
2. Export table names, row counts, column/index definitions and foreign-key-like relationships.
3. Inventory installed addons and their table prefixes; identify custom fields and custom hooks that change business rules.
4. Inventory WHMCS file directories and referenced attachments/documents.
5. Identify external dependencies: provisioning servers, cPanel/WHM, registrars, DNS, email, SMS, tax rules and payment gateway accounts.
6. Produce a signed-off source-to-target mapping and sensitive-data handling register.

### Phase 1 — Standalone data model

Build Laravel migrations and models for customers/users, contacts, catalog, services, domains, orders, invoices/line items, payments/refunds, credit ledger, support, promotions, audit events, attachments and migration maps.

All monetary values must use fixed-precision decimal storage or integer minor units with explicit currency; never use floating point. Store original currency and source amounts. Store timestamps in UTC while retaining source timezone metadata when needed.

### Phase 2 — Import engine

Implement commands for inventory, dry-run, import, resume, verify and report. Each batch records source snapshot ID, table, cursor/range, imported/updated/skipped/failed counts, checksum and timestamps. Keep a unique constraint on each source-system/source-table/source-ID mapping.

### Phase 3 — Reconciliation and acceptance

No cutover until:
- All in-scope source tables and addon datasets are accounted for.
- Customer, service, domain, order, invoice, transaction, ticket and attachment counts reconcile.
- Invoice totals by currency/status and payment allocations reconcile exactly to the agreed precision.
- Client credit balances reconcile to the ledger.
- Sampled records and all exception records are reviewed.
- Duplicate-import and interrupted-resume tests pass.
- Restore-from-backup and rollback drills pass.

### Phase 4 — Parallel validation

Run the new system in read-only/parallel validation mode. WHMCS remains the only production write authority. Compare invoice generation, renewals, tax, credits, service lifecycle, ticket workflows and gateway callbacks against agreed test cases.

### Phase 5 — Cutover

1. Announce maintenance and freeze WHMCS writes.
2. Take final consistent DB and file snapshots.
3. Run final delta import and full reconciliation.
4. Enable new ResellNom payment gateways and verify each with low-value test transactions/refunds.
5. Switch customer/admin traffic and scheduled jobs to ResellNom.
6. Keep WHMCS read-only and retain backups through the agreed rollback period.
7. Decommission WHMCS only after written acceptance and retention/legal review.

## Payment gateway migration

Implement separate provider adapters for bKash, Nagad, ShurjoPay and Stripe, plus manual Bank Transfer review. Checkout may be embedded only where the provider's official integration supports it; otherwise use a secure hosted checkout and return to the portal.

For every callback/webhook, verify provider signature/authenticity, transaction status, amount, currency, merchant account, invoice reference, replay/idempotency key and final provider-side transaction lookup. Only then append an immutable payment ledger entry and allocate it to the invoice. Never accept a client-side success URL as proof of payment.

Bank Transfer submissions remain pending until an authorized finance operator verifies the deposit. Keep approval, rejection and evidence audit trails.

## Operational inputs required before production extraction

The migration implementation must not assume access to the WHMCS database or server files. Before running it, the operator must provision:

- Read-only database host/port/database/user/password for a consistent WHMCS snapshot.
- Secure transfer path for database dumps and WHMCS file backups.
- Confirmed WHMCS table prefix, timezone, base currency and addon inventory.
- New ResellNom database and encrypted backup destination.
- Provider merchant accounts and official integration credentials configured only in environment/secret storage.
- A maintenance/cutover window and named approver.

Credentials and customer exports must never be sent in chat, committed to GitHub, or included in support logs.

## Current repository status

The current `rn-ui` code is still WHMCS-dependent. This document defines the migration target only; it does not claim that any customer or billing data has been extracted, imported, or reconciled. Existing WHMCS workflows must remain intact until the standalone replacement is implemented and accepted.
