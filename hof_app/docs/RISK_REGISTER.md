# Known Limitations & Residual-Risk Register

| # | Item | Severity | Status / mitigation |
|---|---|---|---|
| 1 | No malware scanning on shared hosting | Medium | Images re-encoded; PDFs screened; quarantine + manual release; admins warned. Upgrade: ClamAV on VPS or a scanning API (cost). |
| 2 | Origin IP firewalling impossible on shared hosting | Medium | `X-Origin-Auth` secret header via Cloudflare transform rule (dynamic pages 403 without it). Static assets remain directly reachable. **Deployment blocker until rule is set.** |
| 3 | WebAuthn/passkeys not implemented for admins | Medium | TOTP mandatory + step-up; recommend Cloudflare Access with a passkey-capable IdP. |
| 4 | DB user cannot be restricted per table on cPanel | Low | Audit log is hash-chained (tamper-evident, verifiable), not tamper-proof. Export audit periodically. |
| 5 | Email OTP proves mailbox control only | Accepted | Declarations + organiser verification; disputes process. |
| 6 | Confidential free text (background, motivation, constraints) not field-encrypted in working tables | Low | Snapshots encrypted; DB access restricted; backups encrypted. |
| 7 | PDF uses core fonts (Windows-1252) | Low | Non-Latin characters transliterated in PDFs only. |
| 8 | English UI not provided | Low | Public UI in Bahasa Melayu baku as primary requirement. |
| 9 | Official ASF logo and official school list not in the provided project | — | Place `assets/img/asf-logo.png`; import official SBP/MRSM CSV. **Deployment blocker: school list.** |
| 10 | Secure deletion is best-effort | Low | Overwrite + unlink; SSD/journal/backups may retain data until backup expiry (14 days). |
| 11 | Privacy notice is a draft | — | Requires legal review against PDPA 2010 before launch. |
| 12 | External verification (SSL Labs, ZAP, real Turnstile/SMTP) not executed in development | — | See TEST_REPORT.md "Requires the deployed environment". Not production-ready until done. |
| 13 | Session timeouts rely on activity; shared-hosting clock | Low | Server time only; no client clock used. |
