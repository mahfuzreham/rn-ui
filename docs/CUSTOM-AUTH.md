# ResellNom Custom Customer Authentication

ResellNom's Laravel portal provides its own branded login, registration, password recovery, and 2FA challenge pages. WHMCS remains the source of truth for customer identity and passwords.

## WHMCS compatibility

This implementation targets WHMCS 9.0+.

- Login: WHMCS REST API v2 `POST /api/v2/user/session`.
- 2FA: WHMCS REST API v2 `POST /api/v2/user/session/verify` using the pending `X-Api-State`.
- Registration: legacy Admin API `AddClient`; the customer password is sent over verified HTTPS and stored only by WHMCS.
- Forgot password: legacy Admin API `ResetPassword`; WHMCS sends its own reset instructions.
- Logout: WHMCS REST API v2 `DELETE /api/v2/user/session`.

The portal does not store customer passwords or generate a separate portal password. Customer 2FA is the 2FA method configured for that WHMCS user. Configure at least one WHMCS client 2FA provider in WHMCS before expecting 2FA challenges.

## API credential role

The WHMCS API credential used by Server B must allow these legacy API actions:

- `AddClient` — create new customer accounts.
- `GetClientsDetails` — resolve the WHMCS client ID after REST API login.
- `ResetPassword` — start the native WHMCS password reset workflow.

Keep the existing read permissions required by the portal (for example GetCurrencies, GetProducts, GetPaymentMethods, GetInvoice, GetInvoices, GetClientsProducts, GetClientsDomains, and support-ticket actions). Grant only the actions actually used by the installed portal.

## Customer account selection

The login flow currently requires exactly one WHMCS client account to be associated with the authenticated WHMCS user. If a user has multiple client accounts, the portal fails closed and asks them to contact support rather than guessing which account to expose.

## Deployment

On Server B:

```bash
cd /home/billingresellnom/public_html
git pull --ff-only origin main
php -l app/Http/Controllers/PortalAuthController.php
php -l routes/web.php
php artisan route:list --path=login
php artisan route:list --path=register
php artisan optimize:clear
```

Then test with a non-production customer account:

1. Register a new account using the portal form.
2. Sign out and sign in again.
3. Test forgot password and confirm the WHMCS reset email arrives.
4. Enable client 2FA in WHMCS and test the portal's verification step.
5. Confirm successful login opens the portal dashboard.

Do not paste customer passwords, API secrets, 2FA codes, or reset links into tickets or chat.
