# Security & Functional Test Report

Executed: 2026-12-12T16:55:46+00:00 · PHP 8.3.6 · 10.11.14-MariaDB-0ubuntu0.24.04.1

**Result: 202/202 automated tests passed, 0 failed.**

Run: `HOF_ENV_FILE=testing.env php tests/run.php` (wipes the dedicated test DB, starts two local PHP servers, runs unit + HTTP integration tests). Raw results: `tests/results/latest.json`.


## Migrations

| Test | Result |
|---|---|
| down migrations revert schema (schools preserved) | PASS |
| up migrations re-apply cleanly | PASS |

## Unit: cryptography

| Test | Result |
|---|---|
| AEAD round-trip | PASS |
| ciphertext is versioned and not plaintext | PASS |
| random nonces (same input → different ciphertext) | PASS |
| context binding (AAD) rejects swapped field | PASS |
| tag verification rejects tampered ciphertext | PASS |
| blind index is keyed & deterministic | PASS |

## Unit: TOTP (RFC 6238)

| Test | Result |
|---|---|
| RFC 6238 vector T=59 | PASS |
| RFC 6238 vector T=1111111109 | PASS |
| verify rejects replayed step | PASS |
| verify accepts fresh step | PASS |

## Unit: input normalisation

| Test | Result |
|---|---|
| phone 012-345 6789 | PASS |
| phone +60 11-2345 6789 | PASS |
| phone invalid | PASS |
| phone with letters | PASS |
| instagram URL | PASS |
| instagram @handle | PASS |
| instagram invalid | PASS |
| proof url javascript: rejected | PASS |
| proof url credentials rejected | PASS |
| proof url ok | PASS |
| CSV formula neutralised | PASS |
| CSV +cmd neutralised | PASS |
| team name allows unicode letters | PASS |
| team name rejects markup | PASS |
| person name allows bin/apostrophe | PASS |
| word count | PASS |

## Unit: network trust

| Test | Result |
|---|---|
| Cloudflare IPv4 range match | PASS |
| Non-Cloudflare IPv4 | PASS |
| Cloudflare IPv6 range match | PASS |

## Unit: validation rules

| Test | Result |
|---|---|
| complete profile valid | PASS |
| future founding year rejected | PASS |
| >150 words rejected | PASS |
| exclusive "Masih dalam perancangan" | PASS |
| "Lain-lain" requires description | PASS |
| competition=Y requires a record | PASS |
| new teams (no competition) not penalised by validation | PASS |

## Unit: files & exports

| Test | Result |
|---|---|
| PDF with JavaScript rejected | PASS |
| benign PDF accepted | PASS |
| XLSX is a valid archive | PASS |
| XLSX never writes formulas | PASS |
| CSV neutralises formula | PASS |
| weighted total (all 5 = 100) | PASS |
| weighted total (all 3 = 60) | PASS |

## Unit: audit log integrity

| Test | Result |
|---|---|
| hash chain verifies | PASS |
| tampering detected | PASS |

## Public pages & headers

| Test | Result |
|---|---|
| GET / → 200 | PASS |
| GET /asf2027/profiling → 200 | PASS |
| GET /privasi → 200 | PASS |
| CSP present with nonce & no unsafe-inline/eval | PASS |
| frame-ancestors none (clickjacking) | PASS |
| X-Content-Type-Options nosniff | PASS |
| Referrer-Policy & Permissions-Policy | PASS |
| Dynamic pages not cacheable | PASS |
| No X-Powered-By leak | PASS |
| Public notice shown | PASS |
| No internal assessment terms in public page/JS | PASS |
| Unknown route → 404 | PASS |
| Host header injection rejected | PASS |
| PUT method rejected | PASS |
| Path traversal to app dir not served | PASS |
| Captain area requires auth (redirect) | PASS |
| Admin area requires auth | PASS |
| API rejects unauthenticated calls | PASS |

## Email OTP authentication

| Test | Result |
|---|---|
| Invalid Turnstile token rejected | PASS |
| OTP request without CSRF token → 419 | PASS |
| Valid request → redirect to code page | PASS |
| Reused Turnstile token rejected | PASS |
| OTP delivered (6 digits) | PASS |
| OTP not stored in plaintext | PASS |
| Brute force: correct code refused after 5 failed attempts | PASS |
| No account enumeration (generic response for unknown email) | PASS |
| Captain A login via OTP | PASS |
| Session id rotated on login (fixation prevention) | PASS |
| OTP replay rejected (single use) | PASS |

## Draft, validation & concurrency

| Test | Result |
|---|---|
| Form page loads with config | PASS |
| Empty step 1 returns field errors | PASS |
| API with wrong CSRF token → 419 | PASS |
| API with foreign Origin → 403 | PASS |
| Stale row_version → 409 (concurrent edit protection) | PASS |
| Step 1 valid after completion | PASS |
| Team name uppercased & Instagram normalised server-side | PASS |
| Captain name/phone encrypted at rest | PASS |
| Email encrypted at rest (no plaintext) | PASS |
| Competition=Y without records → error | PASS |

## Achievements & uploads

| Test | Result |
|---|---|
| Add achievement record | PASS |
| 11th record rejected (max 10) | PASS |
| Records removed | PASS |
| Achievement field errors (other description, unsafe URL) | PASS |
| Step 3 valid with record | PASS |
| Valid PNG evidence uploaded | PASS |
| Random server-side storage name & quarantine status | PASS |
| Stored outside public web root | PASS |
| JPEG re-encoded, metadata stripped | PASS |
| PHP disguised as .jpg rejected | PASS |
| Double extension shell.php.jpg rejected | PASS |
| SVG rejected | PASS |
| HTML renamed .png rejected | PASS |
| GIF (unsupported type) rejected | PASS |
| Archive rejected | PASS |
| PDF with JavaScript rejected | PASS |
| Oversized file (>5 MB) rejected | PASS |
| Benign PDF evidence accepted | PASS |
| 4th evidence file rejected (max 3 per record) | PASS |
| Owner can download own file (private, nosniff, sandbox) | PASS |
| PDF always served as attachment | PASS |
| Anonymous cannot download private file | PASS |

## Authorization (IDOR / BOLA)

| Test | Result |
|---|---|
| Captain B login | PASS |
| B cannot download A's file | PASS |
| B cannot delete A's achievement | PASS |
| B cannot delete A's file | PASS |
| B cannot attach evidence to A's record | PASS |
| Mass assignment & cross-profile record edit ignored | PASS |
| Captain cannot access admin pages | PASS |

## Submission

| Test | Result |
|---|---|
| Missing declaration rejected | PASS |
| Incomplete profile rejected with field errors | PASS |
| Complete profile submitted with reference ASF27-TP-0001 | PASS |
| Idempotent retry returns same result (no duplicate) | PASS |
| Declaration & privacy versions recorded | PASS |
| Snapshot stored encrypted | PASS |
| Confirmation page shows reference | PASS |
| Stored XSS payload rendered escaped | PASS |
| Captain profile PDF generated | PASS |
| Confirmation email queued & delivered (no phone/evidence) | PASS |
| Captain API never returns assessment fields | PASS |
| Second profile for same school+category blocked | PASS |
| Duplicate error does not disclose existing captain | PASS |
| Dispute request recorded for organiser | PASS |
| Same school, different category allowed | PASS |
| Uniqueness enforced at database level | PASS |
| Amendment allowed; school & category locked after submission | PASS |
| Edits blocked after closing time (server clock) | PASS |
| Submission blocked after closing time | PASS |
| New profile cannot be started after closing | PASS |

## Administration

| Test | Result |
|---|---|
| First-run setup available (no super admin yet) | PASS |
| Setup rejects wrong token | PASS |
| Setup rejects weak password | PASS |
| Super admin created | PASS |
| Setup disabled once super admin exists | PASS |
| Password hashed with Argon2id | PASS |
| Wrong password → generic error | PASS |
| SQL injection in username harmless | PASS |
| Password OK → MFA enrolment required | PASS |
| Admin not authenticated before MFA | PASS |
| TOTP enrolment succeeds and shows 8 recovery codes | PASS |
| TOTP secret stored encrypted | PASS |
| Dashboard accessible after MFA | PASS |
| Search with SQL metacharacters is safe | PASS |
| Profile list shows submitted profiles with masked email | PASS |
| Profile detail masks PII by default | PASS |
| PII reveal (recent MFA) shows full details & is audited | PASS |
| Invalidating evidence requires a reason | PASS |
| Achievement verified | PASS |
| Proof link opened via noreferrer interstitial (not fetched) | PASS |
| Unsafe proof link refused | PASS |
| Admin user created with one-time temporary password | PASS |
| Assessor assigned | PASS |
| Temporary password forces password change | PASS |
| Assessor dashboard after password change | PASS |
| Assessor cannot manage users (403) | PASS |
| Assessor cannot export | PASS |
| Assessor cannot view ranking | PASS |
| Assessor cannot open unassigned profile | PASS |
| Assessor sees assigned profile without captain PII | PASS |
| Assessor cannot reveal PII | PASS |
| Weighted assessment calculated (20·.8+15·.6+20·1+25·.8+20·1 = 85) | PASS |
| Cannot finalise with missing criterion | PASS |
| Assessment history kept | PASS |
| Ranking shows consolidated score | PASS |
| Shortlist decision stored (note encrypted) | PASS |
| Final organiser approval recorded, no team notified | PASS |
| Captain cannot see ranking/score/decision | PASS |
| Excel export generated | PASS |
| Excel export neutralises formula injection | PASS |
| Basic export excludes PII | PASS |
| CSV export neutralises formula injection | PASS |
| PII export allowed for super admin (with recent MFA) and audited | PASS |
| Individual profile PDF (admin) | PASS |
| Assessment summary PDF | PASS |
| Sensitive export requires step-up when MFA is stale | PASS |
| Step-up via recovery code; open redirect blocked | PASS |
| Recovery code single-use | PASS |
| Email preview renders branded template, escapes HTML | PASS |
| Campaign rejects non-https button URL | PASS |
| Campaign queued for submitted captains | PASS |
| Campaign emails delivered, personalised per team | PASS |
| Each campaign de-duplicated per recipient | PASS |
| Assessor cannot send email | PASS |
| Amended re-submission keeps same reference (version 2) | PASS |
| Relevant amendment marks assessment stale | PASS |
| Previous revision preserved | PASS |
| Audit chain intact after full workflow | PASS |
| Audit never stores OTP/password | PASS |
| No OTP codes in application logs | PASS |
| Disabling an admin revokes their sessions immediately | PASS |
| Captain logout (server-side) | PASS |

## Rate limiting

| Test | Result |
|---|---|
| OTP requests rate-limited per IP (429) | PASS |

## Origin protection & session expiry (second instance)

| Test | Result |
|---|---|
| Direct-origin request without Cloudflare secret → 403 | PASS |
| Request with Cloudflare-injected secret → 200 | PASS |
| Logged in on second instance | PASS |
| Idle session expires server-side | PASS |

## Responsive / browser verification (executed)

Headless Chrome (Playwright) completed the full captain journey (OTP → 6 steps → upload → review → submit) at 375 px and 1280 px, plus landing/home/login at 360, 768, 1280 px, dark mode at 390 px, and admin dashboard, list, profile, email composer and ranking at 390 px and 1440 px. **No CSP violations or JavaScript errors** were reported (the only console entry was an expected 409 when a second captain tried an already-taken school+category).

## Requires the deployed environment (NOT executed here)

| Check | Procedure |
|---|---|
| Real Turnstile Siteverify | Login with production keys; confirm a forged token is rejected (Admin → Keselamatan shows `turnstile_*` events). |
| SMTP delivery, SPF/DKIM/DMARC | Send OTP to Gmail; view *Show original* → all PASS. |
| SSL Labs | https://www.ssllabs.com/ssltest/ → target A/A+. |
| Security headers | https://securityheaders.com → target A+ after `HSTS_ENABLED=true`. |
| Cloudflare config | Verify DNS proxied, Full (strict), WAF/cache rules (CLOUDFLARE.md). `curl -H 'Host: homeoffiesta.my' https://<origin-ip>/` must return 403. |
| OWASP ZAP | Against a **staging** copy only: `zap-baseline.py -t https://staging.homeoffiesta.my` then authenticated active scan with a test captain. Never scan systems you do not own. |
| Backup restore | Follow BACKUP_RESTORE.md §3 on a scratch database; verify a snapshot decrypts. |
| Authorization boundary | Repeat the IDOR tests with two real test accounts on staging. |
| Dependency audit | Check GitHub advisories for the libraries in SBOM.md. |

No results above were fabricated; anything not listed as executed has not been run.
