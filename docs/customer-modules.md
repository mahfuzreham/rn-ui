# Customer modules deployment and operations

This release adds customer-facing Domain Management, Support Tickets, Wallet and Affiliate pages, plus the platform-admin review screen at Admin → Customer Modules.

## Deploy

Back up the production database and application files first. From the Laravel project root:

```bash
git pull origin main
composer install --no-dev --optimize-autoloader
php artisan migrate --force
php artisan optimize:clear
php artisan route:clear
php artisan view:clear
```

Configure the Laravel scheduler. Add this cron entry in cPanel (replace the path with the actual project path):

```cron
* * * * * cd /home/CPANEL_USER/public_html && php artisan schedule:run >> /dev/null 2>&1
```

The scheduler releases affiliate commissions after their 14-day pending period and runs the existing recurring-invoice task. Keep the server timezone configured correctly.

## Module workflows

- **Domains:** customers see only rows belonging to their customer ID, including registrar, status, registration/expiry dates, next due date and stored nameservers. DNS/nameserver edits and registrar renewals are not exposed in this release; those actions must be implemented against the selected registrar API before being enabled.
- **Support:** customers can create tickets and reply to non-closed tickets. Admins can post a reply and set status in Admin → Customer Modules. Ticket ownership is checked on every customer request.
- **Wallet:** customers can submit a deposit reference in BDT/USD/EUR. A deposit does not credit the wallet until an admin approves it. Wallet credit is a signed ledger; invoice payment locks the customer and invoice, checks the invoice currency balance, writes a negative ledger entry, records a completed wallet payment/allocation and marks the invoice paid in one transaction.
- **Affiliate:** applications require admin approval. Referral attribution is captured at registration. Verified paid invoices create a 50% first-sale commission and 10% subsequent-sale commissions, pending for 14 days. Matured commissions become available via the Laravel scheduler. Withdrawals reserve available balance; admin approval and marking paid records the transfer reference and deducts the matching currency from commission balances.

## Operational checks before enabling payments

1. Confirm the configured APP_KEY is stable and backed up; affiliate payout details are encrypted with Laravel Crypt.
2. Test deposit approval/rejection with a test customer and verify exactly one credit-ledger entry is written.
3. Test wallet invoice payment with sufficient and insufficient balances, including different currencies and repeat submissions.
4. Test affiliate referral registration, first/subsequent verified invoice payments, 14-day release, withdrawal approval/rejection and payout completion.
5. Test customer A cannot read or reply to customer B's ticket/domain/invoice.
6. Confirm scheduler execution with php artisan schedule:list and the cPanel cron log.
7. Verify registrar API capabilities and credentials separately before offering DNS, nameserver or renewal actions.

## Important

Manual deposit approval is a staff verification step, not an automatic payment gateway. Affiliate payout is a manually executed transfer; marking it paid records the completed external payout and does not send money automatically. Production deployment and live gateway testing must be performed on the target server.
