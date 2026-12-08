# ResellNom Web Installer

The installer configures the Laravel portal URL and WHMCS API connection. It does not create customer accounts, copy billing records, or connect directly to the WHMCS database.

## Before opening the installer

1. Deploy the repository on Server B.
2. Point `billing.resellnom.com` document root to the Laravel project's `public/` directory.
3. Enable PHP 8.3+, cURL, OpenSSL, Mbstring and JSON.
4. Copy `.env.example` to `.env` in the private project root and make it writable by the cPanel account.
5. Ensure `storage/app` and `bootstrap/cache` are writable.
6. Create a restricted WHMCS API credential on Server A with the `GetCurrencies` permission for the initial connectivity test.
7. Ensure `my.resellnom.com` has a valid SSL certificate and allows HTTPS requests from Server B.

## Generate one-time installer token

From the project root:

```bash
php artisan portal:installer-token
```

Copy the token displayed in the terminal. The private token file stores only its SHA-256 hash.

## Run the installer

Open `https://billing.resellnom.com/install` and enter:

- One-time installer token
- Laravel portal URL (`https://billing.resellnom.com`)
- WHMCS backend URL (`https://my.resellnom.com`)
- WHMCS API identifier
- WHMCS API secret

The installer only permits the exact configured WHMCS hostname `my.resellnom.com`. It tests the WHMCS API over verified HTTPS before saving credentials into the private `.env`.

After successful setup:

```bash
php artisan optimize:clear
php artisan optimize
```

The installer creates `storage/app/installed.lock` and deletes the one-time token. Later visits to `/install` redirect to the dashboard.

## Security

- Never share the installer token or WHMCS API secret.
- Keep `.env`, the Laravel project root, `storage/`, and `vendor/` outside the public document root.
- Do not disable SSL verification.
- The installer is not a customer login system. WHMCS-backed authentication/SSO must be implemented and tested before exposing private customer data.
- For a clean reinstall, use a controlled SSH maintenance procedure; there is no public unlock route.
