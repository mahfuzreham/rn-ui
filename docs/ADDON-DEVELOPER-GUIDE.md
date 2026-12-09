# ResellNom Addon & Driver Developer Guide

## Supported module categories

- `payment_gateway`: implements `App\Contracts\PaymentGatewayDriver`
- `hosting_panel`: implements `App\Contracts\HostingPanelDriver`
- `registrar`: implements `App\Contracts\DomainRegistrarDriver`
- `notification`: implements `App\Contracts\NotificationDriver`
- `addon`: a separately reviewed first-party feature module

## Driver implementation rules

1. Deploy driver source code through a reviewed release or private package. Do not upload or execute arbitrary PHP from the admin panel.
2. Keep provider credentials in encrypted configuration storage. Never put secrets in module metadata, logs, source control or customer-visible responses.
3. Use strict request timeouts, TLS verification, input validation and provider-side response verification.
4. Make provisioning and payment actions idempotent. Use stable operation references and persist request/response audit metadata with secrets redacted.
5. A payment driver must verify callback signatures and independently fetch/confirm transaction status, amount, currency and invoice reference before the billing ledger is updated.
6. A hosting-panel driver must never expose panel root credentials to customers.
7. A registrar driver must not persist EPP/auth codes in plaintext and must enforce ownership/authorization checks.
8. Declare module capabilities and minimum platform version. Test sandbox workflows before enabling production mode.

## Initial planned drivers

- Hosting: cPanel/WHM API, Plesk XML/REST API, custom panel adapter.
- Registrar: generic EPP adapter and vendor-specific reseller APIs.
- Payment: bKash, Nagad, ShurjoPay, Stripe, manual bank transfer.
- Notifications: SMTP email, then SMS provider adapters.

The interfaces are contracts only. Provider-specific drivers still need implementation and sandbox testing. Never enable a module in production merely because its metadata is registered.
