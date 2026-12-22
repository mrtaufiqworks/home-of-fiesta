# Home of FIESTA

Team profiling and assessment portal.

> **Demo version.** All people, organisations' records and accounts in this repository are fictional. Production keys, uploads and logs are not included. The interface is mainly in Bahasa Melayu.

## Overview

Team captains submit a detailed team profile through a multi-step form. Assessors score each profile against set criteria, and administrators manage assignments, rankings and shortlists.

## Features

- Multi-step profile form with draft saving, versions, extensions and disputes
- File uploads that are quarantined, checked and stored encrypted
- Criteria-based scoring, assessor assignment, internal ranking and final approval
- Role-based access with mandatory TOTP login for staff, plus audit and security logs
- Cloudflare Turnstile, CSP and HSTS support

## Tech stack

| Layer | Technology |
|---|---|
| Backend | PHP 8.1+, custom MVC |
| Database | MySQL / MariaDB with reversible migrations |
| Libraries | PHPMailer, FPDF, chillerlan/php-qrcode |

## Project structure

```
homeoffiesta.my/   public web root
hof_app/           private application
  bin/             install, migrate and cron commands
  database/        migrations
  docs/            security architecture, threat model, test report
  src/             core, controllers, services
  views/           templates
```

## Run locally (Windows + XAMPP)

The setup scripts use fixed local paths, so clone into this exact folder:

```bash
git clone <repository-url> C:\xampp\htdocs\zz_hof
```

1. Start **Apache** and **MySQL** in the XAMPP Control Panel.
2. Run `zz_setup.bat`. It creates the `zz_hof` database, new local keys and the demo accounts.
3. Open <http://localhost/zz_hof/homeoffiesta.my/>. The admin area is at `/admin`.

## Demo accounts

These work only on your local copy.

| Role | Login | Password |
|---|---|---|
| Super admin | `superadmin_demo` | Temporary, in `zz_LOGIN-INFO.txt` |
| Admin | `admin_demo` | Temporary, in `zz_LOGIN-INFO.txt` |
| Assessor | `penilai_demo` | Temporary, in `zz_LOGIN-INFO.txt` |

## Author

Muhammad Taufiq bin Rosdan
