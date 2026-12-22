# Konfigurasi Cloudflare (Pelan Percuma diutamakan)

## DNS
- Nameserver domain → Cloudflare. Rekod `A homeoffiesta.my` dan `CNAME www` → **Proxied (oren)**.
- Rekod `mail`, `MX`, `TXT (SPF/DKIM/DMARC)` → **DNS only (kelabu)**.
- Padam rekod lama yang tidak digunakan (cpanel., webmail. jika tidak perlu) — ia boleh mendedahkan IP asal.
- **DNSSEC**: DNS → Settings → Enable, kemudian tambah rekod DS di Namecheap (Domain List → Advanced DNS → DNSSEC).

## SSL/TLS
- Mod **Full (strict)** (jangan Flexible). Pasang sijil AutoSSL cPanel atau *Cloudflare Origin Certificate* di cPanel → SSL/TLS.
- Edge Certificates: *Always Use HTTPS* = On, *Minimum TLS* = 1.2, *TLS 1.3* = On, *Automatic HTTPS Rewrites* = On.
- HSTS: aktifkan di aplikasi (`HSTS_ENABLED=true`) selepas semua subdomain HTTPS. Jangan aktifkan *preload* tanpa semakan.

## Perlindungan pelayan asal (Free plan + hosting kongsi)
Namecheap shared tidak membenarkan firewall IP. Kawalan pampasan:
1. Rules → **Transform Rules → Modify Request Header** → *Set static*: `X-Origin-Auth` = (rentetan rawak 40+ aksara). Expression: `(http.host in {"homeoffiesta.my" "www.homeoffiesta.my"})`.
2. Letak nilai sama dalam `.env`: `ORIGIN_SHARED_SECRET=...`. Aplikasi menolak (403) semua permintaan tanpa header ini → akses terus ke IP asal disekat untuk halaman dinamik.
3. Fail statik (CSS/JS) masih boleh diakses terus — ia awam dan tidak sensitif.
4. Authenticated Origin Pulls / Cloudflare Tunnel memerlukan kawalan pelayan (VPS) — **tidak tersedia** pada shared hosting.
> Semak Admin → Keselamatan → "Peer TCP dari julat Cloudflare". Jika "Ya", anda juga boleh set `ORIGIN_REQUIRE_CLOUDFLARE=true`.

## WAF (Security → WAF)
- *Managed rules*: Free plan termasuk **Cloudflare Free Managed Ruleset** — kekalkan aktif.
- Custom rules (maks 5 di Free):
  1. Sekat kaedah luar biasa: `not http.request.method in {"GET" "POST" "HEAD"}` → Block
  2. Lindungi fail sensitif: `http.request.uri.path contains "/." or http.request.uri.path contains "hof_app" or ends_with(http.request.uri.path, ".env") or ends_with(http.request.uri.path, ".sql")` → Block
  3. Cabaran untuk admin dari luar Malaysia (pilihan, perlu kelulusan): `starts_with(http.request.uri.path, "/admin") and ip.src.country ne "MY"` → Managed Challenge
  4. Lindungi API daripada bot: `starts_with(http.request.uri.path, "/api/") and cf.client.bot` → Block
- Elakkan sekatan geografi menyeluruh untuk laman awam.
- Uji positif palsu: hantar borang lengkap dengan muat naik selepas mengaktifkan peraturan.

## Bot & DDoS
- *Bot Fight Mode* = On (tidak menjejaskan Turnstile). DDoS L3/L4/L7 aktif secara automatik.

## Rate limiting (Security → WAF → Rate limiting rules; Free: 1 peraturan)
- Expression: `http.request.uri.path in {"/asf2027/profiling/masuk" "/asf2027/profiling/sahkan" "/admin/log-masuk" "/admin/mfa"} and http.request.method eq "POST"` → 10 permintaan / 10 saat / IP → Block 10 s.
- Aplikasi mempunyai had kadar sendiri (OTP, log masuk, muat naik, eksport) yang kekal berkesan walaupun tanpa peraturan ini.

## Turnstile
- Dashboard → Turnstile → Add site: hostname `homeoffiesta.my`, Widget mode *Managed*.
- `.env`: `TURNSTILE_SITE_KEY`, `TURNSTILE_SECRET_KEY`, `TURNSTILE_MODE=enforce`.
- Pelayan mengesahkan melalui Siteverify: hostname, action (`otp_request`, `admin_login`), umur token ≤ 5 min dan penggunaan semula.

## Cloudflare Access (Zero Trust Free ≤ 50 pengguna) — disyorkan untuk /admin
1. Zero Trust → Access → Applications → Self-hosted: domain `homeoffiesta.my`, path `admin`.
2. Policy: Allow → Emails (senarai e-mel pentadbir). Identity provider: One-time PIN atau Google (aktifkan MFA/passkey di IdP).
3. Salin *Application Audience (AUD)* → `.env`: `CF_ACCESS_AUD=...`, `CF_ACCESS_TEAM_DOMAIN=namaanda.cloudflareaccess.com`.
4. Aplikasi mengesahkan JWT `Cf-Access-Jwt-Assertion` (RS256, iss, aud, exp). Log masuk + MFA aplikasi kekal wajib.

## Cache (Caching → Cache Rules)
- Rule 1 *Bypass cache*: `starts_with(http.request.uri.path, "/admin") or starts_with(http.request.uri.path, "/api/") or starts_with(http.request.uri.path, "/fail/") or starts_with(http.request.uri.path, "/asf2027/profiling")`.
- Rule 2 *Eligible for cache*: `starts_with(http.request.uri.path, "/assets/")` (aset berversi, `immutable`).
- Aplikasi menghantar `Cache-Control: no-store, private` untuk semua halaman dinamik.

## Ciri berbayar / tidak tersedia
| Ciri | Status |
|---|---|
| Managed Ruleset penuh OWASP | Pro ($20/bln) |
| Rate limiting lanjutan / lebih banyak peraturan | Pro/Business |
| Authenticated Origin Pulls per-hostname / Tunnel | Memerlukan VPS |
| Advanced Bot Management | Enterprise |
