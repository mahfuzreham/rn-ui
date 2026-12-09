# ResellNom WHMCS Client Portal SSO

This integration adds a **ResellNom Client Portal** item to the WHMCS client-area navigation. An authenticated customer clicks it to open their matching Laravel portal account.

## Domains

- WHMCS: `https://my.resellnom.com`
- Portal: `https://billing.resellnom.com`

## 1. Install the hook

Use the repository file:

`whmcs-integration/includes/hooks/resellnom-portal-sso.php`

Upload it to the WHMCS installation at:

`WHMCS_ROOT/includes/hooks/resellnom-portal-sso.php`

This file belongs on the WHMCS server (Server A), not the Laravel portal server. WHMCS automatically loads PHP hook files in `includes/hooks/`.

## 2. Configure the shared secret

In the hook file, replace the placeholder:

```php
$sharedSecret = 'REPLACE_WITH_THE_EXACT_96_CHARACTER_SSO_SECRET_FROM_THE_PORTAL_INSTALLER';
```

with the exact same 96-character secret entered in the ResellNom Portal installer. The installer can generate a secure secret using **Generate secure secret**.

The values must match exactly:
- WHMCS hook: `$sharedSecret`
- Portal private `.env`: `WHMCS_SSO_SECRET`

Never commit or share the real secret. If you lose it, generate a new secret and update both sides together.

## 3. Test SSO

1. Sign in to `https://my.resellnom.com/clientarea.php` as a test customer.
2. Confirm **ResellNom Client Portal** appears in the client-area navigation.
3. Click the link.
4. The portal should validate the signed request and open `https://billing.resellnom.com/dashboard`.

The hook creates a fresh 128-bit random nonce and signs `client_id|timestamp|nonce` using HMAC-SHA256. The portal verifies the signature, a 60-second timestamp window, and one-time nonce use before creating a client session.

## Troubleshooting

- **Link missing:** Check the file path, PHP syntax, and that the customer is logged in.
- **Signature verification failed:** The hook secret and portal `WHMCS_SSO_SECRET` do not match.
- **Invalid or expired request:** Check both server clocks and ensure the signed link is opened within 60 seconds.
- **Link already used:** Expected replay protection. Click the navigation link again to generate a fresh URL.

## Security

- Keep the portal's `whmcs.client` middleware enabled; never expose the dashboard publicly.
- Use HTTPS on both domains.
- Do not put the real shared secret in GitHub, screenshots, tickets, or chat.
- The hook does not collect customer passwords or copy billing records.
- Test with a non-production customer account first.
