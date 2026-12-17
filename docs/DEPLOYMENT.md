# 🚀 Setup and Deployment

The full step-by-step setup, how to check a deployment, and what to change before going live.

## Prerequisites

| Requirement | Version | Notes |
|-------------|---------|-------|
| PHP | 8.0+ | Extensions: `pdo_mysql`, `openssl`, `gd`, `mbstring` |
| MySQL / MariaDB | 8.0+ / 10.4+ | `utf8mb4` support required for Bangla |
| Web server | Apache 2.4+ | `mod_rewrite` and `mod_headers` enabled |

> **XAMPP users:** every extension above ships enabled by default. Nothing extra to install.

## 1 · Place the project

```bash
# XAMPP (Windows)
git clone https://github.com/Nazmussakib247/rokto-blood-bank.git C:\xampp\htdocs\rokto-blood-bank

# Laragon
git clone https://github.com/Nazmussakib247/rokto-blood-bank.git C:\laragon\www\rokto-blood-bank

# Linux / macOS
git clone https://github.com/Nazmussakib247/rokto-blood-bank.git /var/www/html/rokto-blood-bank
```

## 2 · Set up the database — one file, one command

Everything the database needs is bundled into **`sql/install.sql`**: it creates the
database, all 18 tables, and every row of reference data in a single pass.

> **You do not need to create the database first.** The file runs `CREATE DATABASE`
> and `USE` itself — that is why no database name appears in the command below.

#### Option A — MySQL command line *(recommended)*

```bash
mysql -u root -p < sql/install.sql
```

**XAMPP on Windows**, if `mysql` isn't on your `PATH`:

```cmd
"C:\xampp\mysql\bin\mysql.exe" -u root < sql\install.sql
```

**Laragon / WAMP:**

```cmd
"C:\laragon\bin\mysql\mysql-8.0.30-winx64\bin\mysql.exe" -u root < sql\install.sql
"C:\wamp64\bin\mysql\mysql8.0.31\bin\mysql.exe" -u root < sql\install.sql
```

#### Option B — phpMyAdmin

1. Open `http://localhost/phpmyadmin`
2. Click the **SQL** tab — **do not select a database first**
3. Either paste the entire contents of `sql/install.sql`, or use **Import → Choose file → `sql/install.sql`**
4. Click **Go**

#### Confirm it worked

The script ends by printing its own verification table. Compare `rows_loaded` against
`expected` — they should match exactly:

```
reference_table   rows_loaded   expected
districts         64            64
upazilas          495           495
unions            72            72
wards             607           607
settings          13            13

status
Installed 18 tables in database blood_donation
```

If any row is short, re-run the file — it is idempotent and will fill in what's missing.

#### What just got created

| | |
|---|---|
| **18 tables** | users, donations, blood_requests, request_responses, conversations, messages, user_blocks, reports, email_otps, contact_queries, settings, rate_limits, notifications, districts, upazilas, unions, wards, admin_activity_log |
| **Reference geography** | 64 districts · 495 upazilas · 72 Khulna unions · 607 wards — all bilingual |
| **Default settings** | 13 rows: site name, contact fields, cooldown days, notification toggle |

> ✅ **Every SQL file here is idempotent.** Running `install.sql` twice is safe — no
> errors, no data loss, no duplicated rows.

<details>
<summary><b>Prefer to run the four source files separately?</b></summary>

`install.sql` is generated from these four. Run them **in this exact order** — each one
depends on tables created by the ones before it:

```bash
# Create the database yourself first, in this route
mysql -u root -p -e "CREATE DATABASE blood_donation CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"

mysql -u root -p blood_donation < sql/schema.sql        # ① 18 tables
mysql -u root -p blood_donation < sql/seed.sql          # ② 64 districts + 495 upazilas
mysql -u root -p blood_donation < sql/seed_khulna.sql   # ③ Khulna: 72 unions + 607 wards
mysql -u root -p blood_donation < sql/migration_pro.sql # ④ avatars, offers, audit log
```

| File | Creates |
|------|---------|
| `schema.sql` | All 18 tables — users, requests, donations, messages, geography, settings |
| `seed.sql` | 64 districts and 495 upazilas, Bangla + English |
| `seed_khulna.sql` | Khulna's 72 unions and 607 wards; adds `union_name` / `ward_no` to `users` |
| `migration_pro.sql` | `users.avatar`, `request_responses`, `admin_activity_log`, default settings |

**When to use this route instead of `install.sql`:** when you already have a populated
database and only want to apply one piece. `migration_pro.sql` in particular is designed
to run safely against live data — it only adds columns and tables, never drops anything.

</details>

<details>
<summary><b>Troubleshooting the import</b></summary>

| Symptom | Cause & fix |
|---------|-------------|
| `Access denied for user 'root'` | Your MySQL root account has a password. Use `-p` and enter it when prompted. |
| `'mysql' is not recognized` | `mysql` isn't on your `PATH`. Use the full `C:\xampp\mysql\bin\mysql.exe` path shown above. |
| Bangla text shows as `????` | The database collation isn't `utf8mb4`. Drop the database and re-run `install.sql`, which sets it correctly. |
| phpMyAdmin: *"No data was received to import"* | The file exceeded the upload limit. Use the **SQL** tab and paste instead, or raise `upload_max_filesize` in `php.ini`. |
| `Unknown column 'union_name'` at runtime | The import stopped partway. Re-run `install.sql` — it will complete the missing pieces. |

</details>

## 3 · Configure the environment

```bash
cp env.example.php env.php     # Windows:  copy env.example.php env.php
```

```php
// env.php
return [
    'APP_ENV'  => 'dev',                             // 'dev' shows errors on screen
    'BASE_URL' => 'http://localhost/rokto-blood-bank',  // ⚠️ no trailing slash

    'DB_HOST'  => '127.0.0.1',
    'DB_PORT'  => 3306,
    'DB_NAME'  => 'blood_donation',
    'DB_USER'  => 'root',
    'DB_PASS'  => '',            // empty by default in XAMPP

    'SMTP_HOST' => '',           // leave blank in dev → OTPs go to logs/mail.log
    'SMTP_PORT' => 587,
    'SMTP_USER' => '',
    'SMTP_PASS' => '',
    'SMTP_FROM' => 'no-reply@example.com',
    'SMTP_FROM_NAME' => 'Rokto',
    'SMTP_SECURE'    => 'tls',
];
```

> ⚠️ **`BASE_URL` is the single most common setup mistake.** If it doesn't match the URL you actually visit, redirects and canonical links break.
> - In a subfolder → `http://localhost/rokto-blood-bank`
> - At the web root → `http://localhost`

## 4 · Create your admin account

No admin account or default password is shipped. Create the first admin from the
command line (the script refuses to run from a browser):

```bash
# XAMPP (Windows)
"C:\xampp\php\php.exe" tools\create_admin.php admin@example.com "Your Name" 01XXXXXXXXX

# Linux / macOS
php tools/create_admin.php admin@example.com "Your Name" 01XXXXXXXXX
```

It prints a **one-time temporary password**. Log in at `admin/login.php` with it — the
admin panel then sends you to **Settings → Change My Password** and stays locked until
you choose a new one. Run the same command again any time to reset a forgotten admin
password.

## 5 · Launch

Start **Apache** and **MySQL** from the XAMPP control panel, then open:

| | URL | Login |
|---|---|---|
| 🏠 **Site** | `http://localhost/rokto-blood-bank/` | — |
| 🛡️ **Admin** | `http://localhost/rokto-blood-bank/admin/dashboard.php` | the email + password from step 4 |

Quick smoke test that everything is wired up:

1. Open the home page — the donor and lives-helped counters should read `—` (an empty database, correctly reported rather than faked).
2. Go to **Search**, pick a district — the Upazila dropdown should populate. Pick Khulna and open **Advanced filters**; Union and Ward should populate too.
3. Register a donor, then check `logs/mail.log` — your 6-digit OTP is written there in dev mode.
4. Log into the admin panel — the sidebar and live stat cards should render.

## 6 · Optional — set your contact details

Until you do this, the footer and contact page simply omit the phone/email blocks
rather than showing placeholder text.

Easiest route is **Admin → Settings**, or do it directly in SQL:

```sql
INSERT INTO settings (`key`, `value`) VALUES
  ('site_name',       'Rokto'),
  ('contact_phone',   '+880-1700-000000'),
  ('contact_email',   'admin@yourdomain.com'),
  ('emergency_phone', '+880-1700-000000'),
  ('contact_address', 'Khulna, Bangladesh'),
  ('facebook_url',    'https://facebook.com/yourpage')
ON DUPLICATE KEY UPDATE `value` = VALUES(`value`);
```

## Free shared hosting without SSH (for example InfinityFree)

Free shared hosts give you phpMyAdmin and a file manager, but no command line, so two steps change.

1. **Create the database** in the host's control panel and note its host name, database name, user and password. The host name is usually not `localhost`.
2. **Import the schema.** Make a copy of `sql/install.sql`, delete the `CREATE DATABASE ...` statement and the `USE blood_donation;` line near the top (the host has already made your database), then import that copy in phpMyAdmin with your database selected.
3. **Create the admin without `tools/create_admin.php`.** On your own computer, make a password hash for a temporary password:

   ```bash
   php -r "echo password_hash('PUT-A-TEMPORARY-PASSWORD-HERE', PASSWORD_BCRYPT), PHP_EOL;"
   ```

   Then run this in phpMyAdmin's SQL tab with your own details and the hash:

   ```sql
   INSERT INTO users (role, name, email, phone, password_hash, gender, email_verified_at)
   VALUES ('admin', 'Your Name', 'you@example.com', '01XXXXXXXXX', 'PASTE-HASH-HERE', 'other', UTC_TIMESTAMP());
   ```

   `install.sql` already sets `admin_must_change_password` to `1`, so the first admin sign-in asks for a new password.
4. **Write `env.php`** from `env.example.php`: `APP_ENV` = `prod`, `BASE_URL` = your site address with `https://` and no trailing slash, the database values from step 1, and real SMTP settings. Many free hosts block PHP `mail()`, but Rokto talks to an SMTP server directly, so a free SMTP service or a Gmail app password works. Without SMTP nobody can verify their email.
5. **Upload** every file into the web root (often `htdocs/`) with the file manager or FTP. `env.php` goes to the server only, never to GitHub.
6. **Check:** open the site, sign in at `admin/login.php`, set the new password, then register a test donor with a real email address.

Free plans usually cap daily hits. A signed-in browser tab polls `api/ping.php` every 30 seconds, which is fine for a demo but adds up with many users.

## 🧪 Verifying a Deployment

```bash
# 1 · Every file parses
find . -name '*.php' -not -path './.git/*' -exec php -l {} \; | grep -v 'No syntax errors'

# 2 · Reference data imported
mysql -u root -p blood_donation -e "
  SELECT 'districts' t, COUNT(*) n FROM districts
  UNION SELECT 'upazilas', COUNT(*) FROM upazilas
  UNION SELECT 'unions',   COUNT(*) FROM unions
  UNION SELECT 'wards',    COUNT(*) FROM wards;"
# Expect: 64 districts · 495 upazilas · 72 unions · 607 wards

# 3 · Migration applied
mysql -u root -p blood_donation -e "DESCRIBE users;" | grep -E 'avatar|union_name|ward_no'

# 4 · Secrets are not web-readable  (expect 403)
curl -o /dev/null -s -w "%{http_code}\n" http://localhost/rokto-blood-bank/env.php

# 5 · Uploads cannot execute PHP  (expect 403)
curl -o /dev/null -s -w "%{http_code}\n" http://localhost/rokto-blood-bank/uploads/test.php

# 6 · Dev-mode OTP delivery
tail -f logs/mail.log     # register a donor and watch the code arrive
```

## 🌐 Production Deployment

<details>
<summary><b>Shared hosting — cPanel / Hostinger</b></summary>

1. Upload everything to `public_html/` (or a subdomain folder).
2. Create the database in cPanel → **MySQL Databases**.
3. Import the four SQL files in order via phpMyAdmin.
4. Edit `env.php`:
   ```php
   'APP_ENV'  => 'prod',                  // errors → logs, not the screen
   'BASE_URL' => 'https://yourdomain.com',
   'SMTP_HOST' => 'smtp.yourprovider.com',
   'SMTP_USER' => 'no-reply@yourdomain.com',
   'SMTP_PASS' => '••••••••',
   ```
5. Ensure `uploads/avatars/` is writable (`755`).
6. Enable HTTPS, then uncomment the HSTS header in `.htaccess`.
7. Submit `https://yourdomain.com/sitemap.xml` to Google Search Console.

</details>

<details>
<summary><b>Production checklist</b></summary>

- [ ] `APP_ENV` is `'prod'`
- [ ] `BASE_URL` uses `https://`
- [ ] Real SMTP credentials configured and a test email received
- [ ] Database user is **not** `root` and has only the privileges it needs
- [ ] `uploads/avatars/` writable; `logs/` writable but not web-readable
- [ ] `curl https://yourdomain.com/env.php` returns **403**
- [ ] Admin password is strong and unique
- [ ] HSTS header uncommented
- [ ] Contact details set in Admin → Settings
- [ ] Cooldown days reviewed against local medical guidance
- [ ] Automated database backups scheduled

</details>

---

[← Back to README](../README.md)
