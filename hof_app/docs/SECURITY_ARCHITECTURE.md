# Security Architecture

Target: **OWASP ASVS 5.0 Level 2**, with L3-style controls for privileged administration, sensitive data and key management. No system is immune to attack; the controls below are verifiable (see TEST_REPORT.md).

```
Internet → Cloudflare edge (DNS, TLS 1.2/1.3, WAF, DDoS, Bot Fight, Turnstile, [Access])
        → Origin (Namecheap LiteSpeed) — rejects requests lacking X-Origin-Auth secret
        → index.php front controller (only executable PHP in web root)
        → Host check → method allow-list → body limit → router → CSRF → authN → authZ (RBAC + object scope)
        → Services (validation, business rules, transactions)
        → MySQL (prepared statements, unique constraints)  +  private storage (outside web root)
```

## Controls
| Area | Implementation |
|---|---|
| Captain auth | Passwordless email OTP: CSPRNG 6 digits, 5 min TTL, single use (atomic consume), max 5 attempts (atomic counter), HMAC-SHA256 verifier bound to challenge-id+email+purpose, previous codes invalidated, 60 s cooldown, per-IP and per-email limits, generic responses (no enumeration), Turnstile before sending. OTP only proves control of the mailbox. |
| Admin auth | Username + Argon2id (bcrypt fallback), lockout after 5 failures (15 min), timing-equalised unknown users, Turnstile, **mandatory TOTP** (RFC 6238, replay-protected), 8 single-use recovery codes (HMAC), forced change of temporary passwords, no default credentials, first-run setup token disabled once a Super Admin exists. Optional Cloudflare Access JWT validation. |
| Step-up | Fresh MFA (≤10 min) for: PII reveal, PII export, settings/period changes, extensions, status changes, user management, criteria weights, final approval, email campaigns, recovery-code regeneration. |
| Sessions | DB-backed, SHA-256-keyed IDs, `__Host-` cookie (HTTPS), HttpOnly, Secure, SameSite=Lax, strict mode, ID rotation on login/step-up, idle 60 min / absolute 12 h (captain), 15 min / 4 h (admin), server-side logout & revocation (session epoch on role/password/MFA/disable). |
| CSRF | Synchronizer token on every POST (form field or `X-CSRF-Token`) + Origin and Sec-Fetch-Site checks. |
| Authorization | Deny-by-default route guards (`auth => admin:perm`), permission table per role, resource scope (assessors see assigned profiles only), object ownership on every captain query (no IDOR), explicit field allow-lists (no mass assignment), PII masked unless `pii.reveal` + step-up. |
| Data protection | XChaCha20-Poly1305 (libsodium) with key versioning & AAD per field for captain name/phone/email, submitted snapshots, notes, campaign bodies, outbox payloads, TOTP secrets. Keyed HMAC blind index for email lookup. Keys only in `.env` outside web root. |
| Input/output | Strict server validation per step & on submit; Unicode-aware; all output via context escaping (`e()`, `textContent`); no user HTML; JSON with HEX flags. |
| Uploads | Allow-list ext + finfo MIME + magic bytes; double-extension & dangerous-token rejection; images decoded & re-encoded with GD (strips EXIF/polyglots, dimension & pixel caps); PDFs screened for active content; 5 MB per file, counts & 60 MB quota; random names in `hof_app/storage/files` (outside web root, `.htaccess` deny); quarantine status; SHA-256 integrity check on download; downloads only via authorised controller with `nosniff`, `CSP: sandbox`, PDFs as attachments. |
| Business rules | One active profile per school+category enforced by a **UNIQUE generated column** (DB level) + row locks; idempotency keys; optimistic locking (`row_version`); amendments re-version and stale assessments; disputes without disclosing identity. |
| Headers | CSP with nonce (no unsafe-inline/eval), frame-ancestors 'none', HSTS (opt-in), nosniff, Referrer-Policy, Permissions-Policy, COOP, CORP, no-store on dynamic pages. |
| Logging | Hash-chained audit log (tamper-evident, verifiable in UI), security events, correlation IDs, IP pseudonymised by HMAC; never logs OTPs, passwords, secrets or full payloads. |
| Email | Transactional outbox (mail failure never loses a submission), de-duplication keys, retries with back-off, OTP payload scrubbed after delivery, escaped templates, SPF/DKIM/DMARC guidance, dev file transport refused in production. |
| Fail-closed config | Production refuses to boot with http URL, debug on, Turnstile test mode or file mail transport. |
