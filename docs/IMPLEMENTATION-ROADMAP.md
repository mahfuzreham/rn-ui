# Implementation Roadmap

## Repository bootstrap (current)

- Laravel 12 project foundation and Composer manifest
- ResellNom branded responsive portal shell
- Dark/light/system theme toggle
- WHMCS server-side API client foundation
- WHMCS connectivity health endpoint
- cPanel deployment documentation
- CI PHP syntax and Composer metadata checks

## Next production milestones

1. WHMCS-backed authentication, client identity mapping and secure logout.
2. WHMCS SSO token flow with strict destination validation and expiry handling.
3. Read-only dashboard data: services, domains, unpaid invoices, tickets.
4. Service details and domain management using WHMCS supported actions.
5. Product catalogue, cart and order submission with server-side ownership and pricing checks.
6. WHMCS invoice checkout redirect and payment state refresh.
7. Support ticket create/reply and attachments.
8. Student Discount UI integration with the WHMCS Student Discount addon.
9. Security review, integration tests against a staging WHMCS install, and release validation.

A milestone is not complete until its tests pass against the target WHMCS version. The current shell is not a production-ready billing portal.
