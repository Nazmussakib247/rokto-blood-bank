<div align="center">

# 🩸 রক্ত (Rokto)

**A bilingual, privacy-first blood donor registry for Bangladesh**

[![PHP](https://img.shields.io/badge/PHP-8.0%2B-777BB4?style=flat-square&logo=php&logoColor=white)](https://www.php.net/)
[![MySQL](https://img.shields.io/badge/MySQL-8.0%2B-4479A1?style=flat-square&logo=mysql&logoColor=white)](https://www.mysql.com/)
[![Bootstrap](https://img.shields.io/badge/Bootstrap-5.3-7952B3?style=flat-square&logo=bootstrap&logoColor=white)](https://getbootstrap.com/)
[![License: MIT](https://img.shields.io/badge/License-MIT-green.svg?style=flat-square)](LICENSE)
[![Checks](https://img.shields.io/github/actions/workflow/status/Nazmussakib247/rokto-blood-bank/checks.yml?branch=main&label=checks&style=flat-square)](https://github.com/Nazmussakib247/rokto-blood-bank/actions/workflows/checks.yml)
[![No Dependencies](https://img.shields.io/badge/dependencies-zero-brightgreen?style=flat-square)](#-tech-stack)
[![i18n](https://img.shields.io/badge/i18n-বাংলা%20%7C%20English-dc3545?style=flat-square)](#-internationalisation)
[![Live demo](https://img.shields.io/badge/Live%20demo-bloodbank247.site.je-c8102e?style=flat-square&logo=googlechrome&logoColor=white)](https://bloodbank247.site.je)

Connecting blood donors with patients across all **64 districts** of Bangladesh — free, verified, and built with donor privacy as a first-class concern.

**[🔗 Live demo](https://bloodbank247.site.je)** · [Features](#-features) · [Screenshots](#-screenshots) · [Quick start](#-quick-start) · [Security](#-security) · [Docs](#-documentation)

</div>

---

## 📖 About

**রক্ত (Rokto)** is a full-stack web application that helps patients and their families find compatible, *currently eligible* blood donors nearby. It is deliberately built with **no framework and zero third-party PHP dependencies** — vanilla PHP 8 with PDO, hand-rolled SMTP, and a from-scratch i18n layer — as an exercise in understanding what frameworks actually do for you.

What makes it more than a CRUD directory:

- **Eligibility is computed, never stored.** Donors who donated too recently are filtered out at the SQL level, so an ineligible donor can never appear in a search result anywhere in the app.
- **Privacy is granular and donor-controlled.** A donor decides independently whether their phone and address are public, and can pause themselves from search entirely. Phone numbers are never shown to guests.
- **Full bilingual parity.** 554 translation keys in both Bangla and English, checked automatically on every push — no half-translated screens.
- **Administrative depth down to the ward.** Bangladesh's hierarchy is modelled properly: Division → District → Upazila → Union/Thana → Ward.

---

## ✨ Features

<table>
<tr><td width="50%" valign="top">

### 👤 For Donors
- Register with **email OTP verification**
- Automatic **eligibility cooldown** (90d male / 120d female, admin-configurable)
- **Donation register** — log and edit your own history
- **Granular privacy switches** — hide phone, hide address, pause availability
- **Profile photo upload** — validated, re-encoded, metadata stripped
- **"I can help"** — respond to blood requests directly
- Change password · delete account (full data erasure)

</td><td width="50%" valign="top">

### 🔍 For People Who Need Blood
- Search by **blood group + district + upazila + union + ward**
- **Compatibility suggestions** — see other groups that can safely donate to you
- **Blood request board** — post publicly, no account needed
- Matching donors notified **in-app and by email**
- **Donor-to-donor chat** with block & report
- Filter by donation history and live availability

</td></tr>
<tr><td width="50%" valign="top">

### 🛡️ For Administrators
- Live **dashboard** — donors, requests, blood-group and district breakdowns
- **Donor management** — search, filter, verify, block, delete
- **Request management** — status transitions with requester notification
- **Contact inbox** — reply by email directly from the panel
- **Report queue** — review and block accused users in one click
- **CSV export** (UTF-8 BOM, so Bangla opens correctly in Excel)
- **Settings** — contact details, socials, cooldown tuning
- **Audit log** of every administrative action

</td><td width="50%" valign="top">

### 🌐 Platform
- **Bangla / English** toggle, no page reload
- **Dark mode** with system-preference detection
- **Toast notifications** with graceful no-JS fallback
- Custom **403 / 404 / 500** pages that survive a dead database
- **SEO**: dynamic sitemap, robots.txt, Open Graph, JSON-LD
- **Legal**: privacy policy and terms of service
- Fully **responsive**, lazy-loaded imagery
- **DB-backed rate limiting** — no cron, no Redis

</td></tr>
</table>

---

## 🧱 Tech Stack

| Layer | Choice | Why |
|-------|--------|-----|
| **Language** | PHP 8.0+ | Ubiquitous on cheap shared hosting in Bangladesh |
| **Database** | MySQL 8 / MariaDB 10.4+ | InnoDB, `utf8mb4` throughout for Bangla |
| **Data access** | Raw PDO, prepared statements | No ORM — zero SQL injection surface, no hidden queries |
| **Frontend** | Bootstrap 5.3 · Font Awesome 6 · vanilla JS | No build step; edit a file and reload |
| **Email** | Hand-written SMTP client | No Composer needed; logs to file in dev |
| **Auth** | PHP sessions · bcrypt · email OTP | Standard, boring, correct |
| **i18n** | One dictionary file per language | ~60 lines, does exactly what's needed |
| **Dependencies** | **None** | `composer install` is not part of setup |

---

## 📸 Screenshots

> Taken from the live site, **[bloodbank247.site.je](https://bloodbank247.site.je)**. The donors you see there are demo accounts: every name ends in "(ডেমো)" and the phone numbers are not real.

![Home page](docs/screenshots/home.png)

| Find donors | Features |
|---|---|
| ![Donor search](docs/screenshots/search.png) | ![What Rokto gives you](docs/screenshots/features.png) |
| **Donor dashboard** | **Dark mode** |
| ![Donor dashboard](docs/screenshots/dashboard.png) | ![Dark mode](docs/screenshots/dark-mode.png) |
| **Admin dashboard** | **Admin: donor management** |
| ![Admin dashboard](docs/screenshots/admin-dashboard.png) | ![Admin donor management](docs/screenshots/admin-donors.png) |
| **Admin sign-in** | **On a phone** |
| ![Admin sign-in](docs/screenshots/admin-login.png) | ![Mobile view of the home and search pages](docs/screenshots/mobile.png) |

---

## 🚀 Quick start

### Try it online

Open **[bloodbank247.site.je](https://bloodbank247.site.je)**. It runs on free shared hosting (InfinityFree) with demo donors loaded.

### Run it on Windows with one double-click

1. Install [XAMPP](https://www.apachefriends.org/) in `C:\xampp` (PHP 8 and MariaDB come with it).
2. Download or clone this repository anywhere on your PC.
3. Double-click **`run_local.bat`** in the project folder.

The script creates `env.php` from `env.example.php`, starts MySQL, builds the database, loads the demo donors, asks once for an admin email and phone, and opens the site at `http://localhost:8000/`.

### Manual setup (any OS)

Needs PHP 8.0+, MySQL 8 or MariaDB 10.4+, and Apache. The full guide is in [docs/DEPLOYMENT.md](docs/DEPLOYMENT.md).

```bash
# 1 · Clone into your web root
git clone https://github.com/Nazmussakib247/rokto-blood-bank.git
cd rokto-blood-bank

# 2 · Build the database (creates it, all tables, all reference data)
mysql -u root -p < sql/install.sql
mysql -u root -p blood_donation < sql/demo_donors.sql   # optional demo donors

# 3 · Configure
cp env.example.php env.php
#    then edit env.php  →  set BASE_URL and your DB password

# 4 · Create the admin (prints a one-time temporary password)
php tools/create_admin.php admin@example.com "Your Name" 01XXXXXXXXX

# 5 · Serve it
php -S localhost:8000
#    then open http://localhost:8000/
```

The admin is asked to choose a new password on first sign-in. Run `php tests/run_tests.php` for a quick self-check. GitHub Actions runs the same check, plus a syntax check of every PHP file, on PHP 8.0 to 8.3 for every push.

---

## 🔐 Security

Defence in depth, applied at every layer:

| Threat | Mitigation |
|--------|-----------|
| **SQL injection** | 100 % prepared statements via PDO, `ATTR_EMULATE_PREPARES => false`. No query anywhere concatenates input. |
| **XSS** | Every dynamic value passes through `e()` (`htmlspecialchars` with `ENT_QUOTES`). Chat renders via `textContent`, never `innerHTML`. |
| **CSRF** | Per-session token on every state-changing form; `hash_equals()` comparison; 419 on mismatch. |
| **Password theft** | bcrypt (`PASSWORD_BCRYPT`). Passwords are never logged, echoed, or emailed. |
| **Session fixation** | `session_regenerate_id(true)` on every login. |
| **Session hijacking** | Cookies are `HttpOnly`, `SameSite=Lax`, and `Secure` when HTTPS is detected. |
| **Brute force** | DB-backed per-IP rate limits: login 5/15 min · register 3/hour · OTP 5/15 min · geo 60/min · uploads 10/hour. IPs stored packed via `inet_pton`, purged after 24 h. |
| **Malicious uploads** | Extension allow-list **and** `getimagesize()` content check, then a full GD re-encode — output is always a fresh JPEG, so any embedded payload is destroyed. Random filenames. PHP execution disabled in `/uploads` via `.htaccess` and a rewrite `[F]` rule. |
| **Account enumeration** | Password reset returns an identical message whether or not the email exists. |
| **Open redirect** | `set_lang.php` and the login `next` parameter only accept a local page name like `search.php`; anything else falls back to home. |
| **Clickjacking** | `X-Frame-Options: SAMEORIGIN` plus CSP `frame-ancestors 'none'`. |
| **MIME sniffing** | `X-Content-Type-Options: nosniff`. |
| **Secret exposure** | `env.php`, `*.sql`, `*.log`, and internal partials are denied by `.htaccess` and git-ignored. |
| **Privilege escalation** | `require_admin()` re-reads the role from the database on every request; admins cannot act on their own account in destructive flows. |
| **Data indexing** | `robots.txt` and per-page `noindex` keep donor profiles and requests out of search engines. |

### Known trade-off

Scripts are locked down with a per-request CSP nonce (sent from `includes/bootstrap.php`),
so `script-src` has no `'unsafe-inline'`. `style-src` still allows inline styles, because
many pages use `style=""` attributes.

---

## 🌍 Internationalisation

Dictionaries live in `lang/bn.php` and `lang/en.php`, one file per language, grouped by
feature with comment headers. Both languages carry **554 keys with full parity** — English acts as the fallback if a key is ever missing.

```php
echo te('reg_district');                              // escaped output
echo t('resp_count', ['n' => 3]);                     // "3 donor(s) offered to help"
echo te('legal_last_updated', ['date' => '30 July 2026']);
```

Switching is a single request to `set_lang.php?l=en|bn`, which stores the choice in the session and returns the user to where they were.

---

## 📚 Documentation

| Doc | What's in it |
|---|---|
| [docs/DEPLOYMENT.md](docs/DEPLOYMENT.md) | Full setup on XAMPP / Laragon / Linux, free shared hosting without SSH, checking a deployment, going live |
| [docs/ARCHITECTURE.md](docs/ARCHITECTURE.md) | Request lifecycle, database schema, request → donation flow, privacy model, project structure |
| [docs/API.md](docs/API.md) | JSON endpoints for geography, donor search, notifications and chat |

---

## 🗺 Roadmap

- [ ] SMS notifications (Twilio / SSL Wireless) — deferred until a gateway account exists
- [ ] Union and ward seed data for the remaining 63 districts
- [ ] PHPUnit test suite (a small dependency-free check runs with `php tests/run_tests.php`)
- [ ] Progressive Web App with offline donor caching
- [ ] Hospital accounts that can post verified requests
- [ ] Donor badges and milestone recognition
- [ ] Move the remaining inline `style=""` attributes into CSS so `'unsafe-inline'` can leave `style-src`

---

## 🤝 Contributing

Contributions are welcome — particularly **union and ward seed data for other districts**.

```bash
git checkout -b feature/dhaka-unions
# follow the pattern in sql/seed_khulna.sql
git commit -m "Add Dhaka district unions and wards"
git push origin feature/dhaka-unions
```

House rules: prepared statements only · escape output with `e()` · add both `lang/en.php` and `lang/bn.php` keys for anything user-facing · CSRF token on every POST.

---

## 📜 License

Released under the [MIT License](LICENSE) — free to use, modify, and deploy, including commercially.

---

## 👨‍💻 Author

<div align="center">

**Nazmus Sakib**

[![GitHub](https://img.shields.io/badge/GitHub-Nazmussakib247-181717?style=for-the-badge&logo=github&logoColor=white)](https://github.com/Nazmussakib247)
[![LinkedIn](https://img.shields.io/badge/LinkedIn-nazmussakib247-0A66C2?style=for-the-badge&logo=linkedin&logoColor=white)](https://www.linkedin.com/in/nazmussakib247/)

</div>

---

<div align="center">

### 🩸 One donation can save up to three lives

*Built for Bangladesh, where a compatible donor is often only a few kilometres away —
the hard part has always been finding them in time.*

**If this project helps you, please consider giving it a ⭐**

</div>
