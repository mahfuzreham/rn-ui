# Implementation Roadmap

## Implemented in feature/complete-client-portal

- Laravel portal foundation, installer and branded responsive dashboard
- Signed WHMCS SSO with expiry and replay protection
- Session-bound client dashboard and read-only account data
- Product catalogue and order submission using server-side WHMCS client identity
- WHMCS payment method lookup and invoice checkout redirect
- Invoice ownership and paid-state checks before checkout redirect
- Support ticket create, detail view and reply with ownership checks
- Student Discount landing page connected by configured HTTPS addon URL
- Separate admin login and encrypted settings for addon URL/support department
- cPanel deployment documentation and CI workflow

## Staging validation still required

1. Confirm API permissions and exact response formats against the installed WHMCS version.
2. Test product pricing, configurable options, required custom fields, domain registration/transfer and all supported billing cycles.
3. Test each enabled payment gateway and verify invoice payment state refreshes in WHMCS.
4. Confirm support department IDs, ticket attachment requirements and reply response formats.
5. Confirm the installed Student Discount addon URL and its own eligibility/document verification flow. This portal does not implement or bypass student verification.
6. Run PHP syntax checks, PHPUnit, security review and end-to-end tests using a non-production WHMCS customer.

The feature branch is not a production release until all staging checks pass. Do not deploy or enable live ordering without that validation.
