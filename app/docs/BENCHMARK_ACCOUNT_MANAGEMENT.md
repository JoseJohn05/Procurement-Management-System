# Benchmark: comparable systems and account-management best practice

## Sources reviewed

- **Wikipedia, "E-procurement"** — https://en.wikipedia.org/wiki/E-procurement (retrieved 11 Dec 2026). Describes the e-procurement value chain: e-informing, e-tendering, e-auctioning, vendor management, catalogue management, e-purchasing/ERFx, e-ordering, e-invoicing, e-contract management, and notes AI as an assistive technology rather than a replacement for official decision processes.
- **OWASP Cheat Sheet Series, "Authentication"** — https://cheatsheetseries.owasp.org/cheatsheets/Authentication_Cheat_Sheet.html (retrieved 11 Dec 2026). Covers password length and blocklists, secure recovery, generic responses, re-authentication for sensitive changes, login throttling/lockout, logging and MFA.

## How this system compares with typical e-procurement platforms

| Capability | Typical e-procurement platform | This system |
|---|---|---|
| Supplier registration and verification | Self-service vendor portal, documents, approval | Yes — public registration with company details, tax info, certificates, categories; officer approval |
| Tendering / eRFx | Published notices, sealed electronic bids | Yes — tender publishing, invitations, sealed bids with hash |
| Purchase orders and receipting | PO issue,goods receipt,invoice matching | Yes — PO creation, delivery tracking, supplier invoice verification |
| Contract management | Contract repository, variations, milestones | Partial — `contract_related` flag and Contracts Manager review |
| E-auction / reverse auction | Common in advanced platforms | Not implemented |
| Supplier catalogue management | Buyers select from supplier catalogues | Partial — product categories only |
| E-payment | Integrated payment gateways | Not implemented |
| Spend analytics and reporting | Dashboards, CSV exports | Yes — expenditure, budget utilisation, supplier rankings, financial report |
| AI assistance | Emerging, assistive only | Yes — deterministic 5 Rs scoring plus optional Gemini rationale |
| Role-based workflow | Configurable approval chains | Yes — `approval_rules` with thresholds and blocking/advisory steps |
| Organisation hierarchy | Org units, cost centres, managers | Yes — designations, supervisors, org chart |

Gaps to consider for future work: reverse auctions, supplier catalogues, invoice-to-PO three-way matching, e-payment integration, and MFA.

## Account-management best practice adopted

| Practice | OWASP / industry recommendation | Implementation here |
|---|---|---|
| No shared or generated demo passwords | Each user owns their credential | All demo accounts removed; only real staff records remain |
| First administrator bootstrap | One controlled setup path | `?route=bootstrap` lets Benjamin Katola set his own password once; closes permanently afterwards |
| Self-chosen passwords | Users pick their own passphrase | Admin issues a one-time link; staff choose the password themselves |
| Password length | Minimum 15 characters without MFA; maximum at least 64 | `Security::minLength()` = 15, max = 128 |
| No composition rules | Length and blocklist, not forced symbols/case | No forced character classes; common-password blocklist enforced |
| Secure storage | Strong one-way hashing, `password_verify()` | `password_hash()` with bcrypt cost 12; `password_verify()` used everywhere |
| Secure recovery | Single-use, time-limited tokens; generic responses | 24-hour hashed activation/reset tokens, one-time use, emailed to the user when SMTP is configured; login errors generic |
| Re-authentication for sensitive changes | Require current password before email/password change | Email changes require current password; password changes require current password |
| Login throttling | Lock after repeated failures | 5 failures → 15-minute account lock |
| Least privilege | RBAC | 16 permissions assigned per role; menu items hidden by permission |
| Auditability | Log security events | Activation, reset, bootstrap, waiver, profile and password changes logged |
| Offboarding | Disable accounts immediately | Admin can disable accounts from Admin console |

## Recommendations not yet implemented

1. **Multi-factor authentication** — strongest remaining control, especially for Finance Director and Managing Director.
2. **Email verification loop for email changes** — send confirmations to both old and new addresses.
3. **Breached-password screening** — integrate Pwned Passwords or a local blocklist with periodic updates.
4. **CAPTCHA or rate limiting by IP** — after repeated failures across several accounts.
5. **Periodic access reviews** — quarterly role/permission review with audit export.
6. **Formal offboarding checklist** — disable account, revoke tokens, reassign approvals and projects.
