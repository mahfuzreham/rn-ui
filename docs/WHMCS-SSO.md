# WHMCS Client SSO bridge

This integration lets a customer already authenticated in WHMCS open the Laravel portal without creating a second account or password database.

## Domain roles

- WHMCS login/customer database: `https://my.resellnom.com`
- Laravel portal: `https://billing.resellnom.com`

## Configure the shared secret

Generate a random secret locally on the Laravel server:

```bash
php -r 'echo bin2hex(random_bytes(48)), PHP_EOL;'
```

Enter this secret in the web installer’s SSO Shared Secret field, or set it in the private Laravel `.env`:

```env
WHMCS_SSO_SECRET="PASTE_GENERATED_SECRET_HERE"
WHMCS_SSO_ENABLED=true
```

Copy the exact same secret into the `$sharedSecret` value in:

`whmcs-integration/includes/hooks/resellnom-portal-sso.php`

Do not put this secret in GitHub, public files, chat, screenshots, or a browser.

## Install the WHMCS hook

Copy the repository file:

`whmcs-integration/includes/hooks/resellnom-portal-sso.php`

to the WHMCS installation:

`/home/WHMCS_ACCOUNT/public_html/includes/hooks/resellnom-portal-sso.php`

Adjust the source path to the actual WHMCS installation path. WHMCS automatically loads hook files in `includes/hooks/`.

## Refresh Laravel config

```bash
php artisan optimize:clear
php artisan optimize
```

## How it works

1. Customer signs in normally at WHMCS.
2. The WHMCS navbar hook creates a short-lived HMAC-signed link for the authenticated WHMCS client ID.
3. Laravel validates the exact client ID, timestamp, nonce, signature, and shared secret.
4. Laravel accepts each nonce only once using the configured cache store.
5. Laravel stores the verified WHMCS client ID in its encrypted server-side session.
6. All subsequent customer API requests use this server-side session ID. Browser-supplied client IDs are never trusted.

## Important security notes

- The link is valid for 60 seconds and single-use. Query strings can still appear in server logs; keep access logs private and avoid logging query strings for this endpoint where possible.
- Use HTTPS on both domains and a high-entropy secret.
- The configured cache store must support atomic add operations. The default Laravel file cache is suitable for a single Laravel server.
- This hook only adds the SSO dashboard link for an already logged-in WHMCS client. It does not authenticate passwords in Laravel.
- Confirm the hook loads on your installed WHMCS version and test using a non-production customer account first.
- Laravel sessions expire after the configured lifetime; the portal middleware also applies a two-hour authentication age.
- Logging out from the portal ends the WHMCS session as well.
