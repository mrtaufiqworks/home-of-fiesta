# Threat Model (STRIDE-oriented)

| Threat | Vector | Controls | Residual |
|---|---|---|---|
| Account takeover (captain) | Stolen mailbox, phishing of OTP | OTP short TTL, single use, generic text "never share", session revocation on email change | Mailbox compromise = account compromise (inherent to email OTP) |
| Account takeover (admin) | Credential stuffing, phishing | Argon2id, lockout, Turnstile, mandatory TOTP, step-up, optional Cloudflare Access | TOTP is phishable in real-time; WebAuthn not implemented |
| Unauthorized profile access / IDOR | Guessing UUIDs, tampering ids | Ownership checks in every query, assessor scope, 404 on foreign objects | — |
| Database leakage | SQLi, backup theft | Prepared statements only, encryption of PII & snapshots, backups encrypted | Non-PII confidential text (background, motivation) stored in clear in working tables |
| File upload abuse | Web shells, polyglots, XSS via SVG/HTML, zip bombs | Allow-list, MIME+magic, re-encode, PDF screen, storage outside web root, no execution, sandbox CSP | No AV scanning on shared hosting; PDFs may still exploit viewer bugs |
| OTP abuse / email bombing | Mass requests | Turnstile, per-IP/email limits, cooldown, Cloudflare rate limit | Distributed botnet with solved challenges |
| Malicious bots | Scraping, spam drafts | Turnstile, Bot Fight Mode, abandoned-draft purge | — |
| Privilege escalation | Role tampering, mass assignment | Server-side RBAC, allow-listed updates, session epoch on role change | Compromised Super Admin |
| Insider threat | Admin exfiltration | Least privilege, masking, PII export only Super Admin + step-up, audit chain | Authorised insiders can still copy data they view |
| Submission manipulation | Double submit, race, slot squatting | Idempotency, row locks, DB unique slot, drafts don't reserve slots, disputes | — |
| Evidence tampering | File swap | SHA-256 stored & checked on download, immutable versions | Server-level attacker could alter both |
| Sensitive data exfiltration | XSS, cache, logs | CSP nonce, escaping, no-store, Cloudflare bypass rules, log hygiene | — |
| Denial of service | Floods | Cloudflare DDoS, request size limits, app rate limits | Shared hosting resource limits |
| Direct-origin bypass | Hitting server IP | X-Origin-Auth secret, optional CF IP check, WAF | Static assets reachable directly |
| Supply chain | Malicious library | 3 pinned, vendored libs from upstream tags; no CDN JS; SBOM (docs/SBOM.md) | Vendored code must be updated manually |
