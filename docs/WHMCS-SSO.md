# ResellNom Customer Login and WHMCS SSO

## Domains

- WHMCS source of truth: `https://my.resellnom.com`
- Branded Laravel portal: `https://billing.resellnom.com`

## Customer login

The portal provides a ResellNom-branded login form at `/login`. Customer credentials are submitted server-to-server to the WHMCS 9.0+ REST API v2:

- `POST /api/v2/user/session`
- `POST /api/v2/user/session/verify` when WHMCS returns HTTP 202 for a second factor.

The API's `X-Api-State` value is kept only in the short-lived Laravel session while a 2FA challenge is pending. The password is never stored in Laravel. After WHMCS returns an authenticated user, the portal resolves the numeric WHMCS client ID server-side using the configured legacy WHMCS API credentials, then creates the portal session. The temporary API session is deleted when an API state is available.

The current customer login form supports the WHMCS 2FA field `key` (commonly a time-based one-time code). Test the actual 2FA module enabled on the WHMCS installation before production rollout. Do not assume Duo or other challenge types are supported by this form without a dedicated test.

## 1. Install the WHMCS hook

Install `whmcs-integration/includes/hooks/resellnom-portal-sso.php` on Server A at:

`WHMCS_ROOT/includes/hooks/resellnom-portal-sso.php`

The hook adds a portal navigation link and redirects an authenticated customer from the WHMCS client-area landing page to the portal using a signed, one-time SSO URL. It does not redirect invoice, ticket, password-reset, or other action pages.

## 2. Configure the shared secret

Replace the hook placeholder with the exact SSO secret saved in the portal's private `.env` as `WHMCS_SSO_SECRET`. Keep the real secret out of GitHub, screenshots, tickets, and chat.

## 3. Verify configuration and permissions

- Keep WHMCS API v1 credentials configured in the portal's private `.env`; the portal uses them to resolve the WHMCS numeric client ID after successful API v2 authentication.
- Allowlist Server B's outbound IP in WHMCS API security settings.
- Keep TLS certificate verification enabled.
- Confirm the API role permits `GetClientsDetails`.
- Confirm `https://my.resellnom.com/api/v2/status` is reachable from Server B.
- Test with a non-production customer first, with and without 2FA if possible.

## 4. Test the flow

1. Open `https://billing.resellnom.com/login` and sign in with a WHMCS test customer.
2. Complete the WHMCS second factor if prompted.
3. Confirm the customer reaches the portal dashboard.
4. Open `https://my.resellnom.com/clientarea.php`, sign in, and confirm the WHMCS client-area landing page redirects to the portal.
5. Confirm direct invoice, support, and password-reset pages on WHMCS remain accessible.

## Security notes

- Customer passwords are sent only to WHMCS over verified HTTPS and are not logged or persisted by the portal.
- The portal never accepts a browser-supplied client ID as identity proof.
- Signed SSO requests have a short timestamp window and one-time nonce protection.
- The dashboard remains protected by the `whmcs.client` middleware.
- WHMCS remains authoritative for users, clients, services, invoices, payments, and support data.
