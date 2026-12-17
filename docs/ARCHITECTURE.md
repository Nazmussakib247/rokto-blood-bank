# 🏗 Architecture

How Rokto is put together: request lifecycle, database schema, the request → donation flow, the privacy model and the file layout.

## Request lifecycle

```mermaid
flowchart TD
    A[Browser Request] --> B{.htaccess}
    B -->|blocked path| Z403[403.php]
    B -->|sitemap.xml| SM[sitemap.php]
    B -->|*.php| C[includes/bootstrap.php]

    C --> C1[config.php<br/>load env.php · constants · error mode]
    C1 --> C2[includes/db.php<br/>lazy PDO singleton]
    C2 --> C3[includes/helpers.php<br/>escaping · flash · rate limit]
    C3 --> C4[includes/csrf.php<br/>token issue &amp; verify]
    C4 --> C5[includes/i18n.php<br/>merge lang/*.php]
    C5 --> C6[Secure session start<br/>HttpOnly · SameSite · Secure]

    C6 --> D{Auth guard}
    D -->|require_admin| E[Admin Panel]
    D -->|require_login| F[Donor Dashboard]
    D -->|require_guest| G[Login / Register]
    D -->|public| H[Search · Requests · Home]

    E --> I[Business logic layer]
    F --> I
    G --> I
    H --> I

    I --> I1[eligibility.php<br/>cooldown maths]
    I --> I2[search.php<br/>privacy-aware query]
    I --> I3[responses.php<br/>offer workflow]
    I --> I4[notifications.php<br/>in-app bell]
    I --> I5[mailer.php<br/>SMTP or log]
    I --> I6[upload.php<br/>image re-encode]

    I1 --> J[(MySQL)]
    I2 --> J
    I3 --> J
    I4 --> J
    I6 --> FS[/uploads/avatars/]

    J --> K[View layer<br/>head.php + page + footer.php]
    K --> L[HTML Response]

    style A fill:#dc3545,color:#fff
    style L fill:#198754,color:#fff
    style J fill:#4479A1,color:#fff
    style C fill:#777BB4,color:#fff
```

## Database schema

```mermaid
erDiagram
    users ||--o{ donations : "logs"
    users ||--o{ blood_requests : "posts"
    users ||--o{ request_responses : "offers"
    users ||--o{ messages : "sends"
    users ||--o{ notifications : "receives"
    users ||--o{ email_otps : "verifies with"
    users ||--o{ reports : "files"
    users ||--o{ user_blocks : "blocks"
    users ||--o{ admin_activity_log : "acts"
    blood_requests ||--o{ request_responses : "receives"
    conversations ||--o{ messages : "contains"
    divisions ||--o{ districts : "contains"
    districts ||--o{ upazilas : "contains"
    upazilas ||--o{ unions : "contains"
    unions ||--o{ wards : "contains"

    users {
        int id PK
        enum role "donor|admin"
        varchar name
        varchar email UK
        varchar phone UK
        varchar password_hash "bcrypt"
        enum gender
        date date_of_birth "18-60 enforced"
        enum blood_group "8 types"
        varchar district
        varchar upazila
        varchar union_name
        tinyint ward_no
        varchar avatar "re-encoded jpg"
        tinyint show_phone "privacy"
        tinyint show_address "privacy"
        tinyint is_available "pause switch"
        date last_donation_date "drives eligibility"
        datetime email_verified_at
        tinyint is_blocked
    }
    blood_requests {
        int id PK
        int requester_id FK "NULL = guest"
        varchar patient_name
        enum blood_group
        tinyint units
        varchar hospital
        varchar district
        date needed_by
        enum urgency "normal|urgent|critical"
        enum status "open|fulfilled|expired|cancelled"
    }
    request_responses {
        int id PK
        int request_id FK
        int donor_id FK
        varchar message
        enum status "offered|accepted|declined|donated"
    }
    donations {
        int id PK
        int user_id FK
        date donation_date
        varchar location
    }
    settings {
        varchar key PK
        varchar value
    }
    rate_limits {
        int id PK
        varbinary ip "packed inet_pton"
        varchar action
        datetime created_at "purged after 24h"
    }
```

## Blood request → donation flow

```mermaid
sequenceDiagram
    actor P as Patient / Family
    participant W as Web App
    participant DB as MySQL
    participant M as Mailer
    actor D as Matching Donor

    P->>W: POST request_create.php
    W->>W: csrf_verify() + rate_limit(3/hour)
    W->>DB: INSERT blood_requests
    W->>DB: match_donors(group, district)
    Note over DB: filter: verified · available<br/>· not blocked · ELIGIBLE NOW<br/>· same district first
    DB-->>W: eligible donor rows

    loop each match (email capped at 50)
        W->>DB: INSERT notification
        W->>M: send_mail(donor)
        M-->>D: "🩸 A+ blood needed in Khulna"
    end

    D->>W: GET request_view.php?id=N
    W->>W: can_respond_to_request()
    Note over W: verified? · group match?<br/>· eligible? · not own request?
    D->>W: POST "I can help" + message
    W->>DB: INSERT request_responses (offered)
    W->>DB: notify requester
    W-->>P: 🔔 "A donor offered to help"

    P->>W: View offers → Accept
    W->>DB: status = accepted
    W->>DB: notify donor
    P->>D: Contact by phone or in-app chat

    Note over P,D: Donation happens at a<br/>licensed medical facility

    P->>W: POST "Mark as donated"
    W->>DB: response.status = donated
    W->>DB: request.status = fulfilled
    W->>DB: INSERT donations + set last_donation_date
    Note over DB: Donor's cooldown starts —<br/>auto-hidden from search
    W->>DB: notify donor
```

## Privacy decision model

```mermaid
flowchart LR
    Q[Someone views a donor] --> A{is_available?}
    A -->|no| X[Not in results at all]
    A -->|yes| B{email verified?}
    B -->|no| X
    B -->|yes| C{is_blocked?}
    C -->|yes| X
    C -->|no| D{eligible today?}
    D -->|no| X
    D -->|yes| E[Appears in search]

    E --> F[Always shown:<br/>name · blood group · district]
    E --> G{show_address?}
    G -->|on| H[+ upazila · union · ward]
    G -->|off| I[location hidden]
    E --> J{show_phone?}
    J -->|off| K[Offer in-app chat instead]
    J -->|on| L{viewer logged in?}
    L -->|yes| M[Phone number shown]
    L -->|no| N['Log in to view' prompt]

    E --> O[Never public:<br/>email · exact DOB<br/>exact donation date · street address]

    style X fill:#6c757d,color:#fff
    style E fill:#198754,color:#fff
    style O fill:#dc3545,color:#fff
    style M fill:#0dcaf0
```

## 📁 Project Structure

```
rokto-blood-bank/
│
├── 📄 config.php                  Env loader, constants, error-mode switch
├── 📄 env.example.php             Config template  →  copy to env.php
├── 📄 index.php                   Front controller  →  redirects to home.php
├── 📄 .htaccess                   Security headers, CSP, error docs, caching
├── 📄 robots.txt                  Crawler rules
├── 📄 sitemap.php                 Dynamic XML sitemap (served as /sitemap.xml)
│
├── 📂 includes/                   ── Application core (never web-served) ──
│   ├── bootstrap.php              Boots everything; every page starts here
│   ├── config → db → helpers → csrf → i18n   (load order)
│   ├── db.php                     PDO singleton · q() row() all() insert() setting()
│   ├── auth.php                   Session auth · require_login/admin/guest
│   ├── csrf.php                   Token issue and verification
│   ├── helpers.php                e() redirect() flash() rate_limit() validators
│   ├── i18n.php                   t() te() current_lang() · loads lang/<code>.php
│   ├── eligibility.php            Cooldown maths + reusable SQL fragment
│   ├── search.php                 Privacy-aware donor query + public view mapper
│   ├── blood.php                  ABO/Rh compatibility matrix
│   ├── requests.php               Lazy expiry + donor matching
│   ├── responses.php              "I can help" offer workflow
│   ├── notifications.php          In-app notification bell
│   ├── chat.php                   Conversations, messages, blocks
│   ├── otp.php                    6-digit codes, bcrypt-hashed, single-use
│   ├── mailer.php                 Dependency-free SMTP · logs to file in dev
│   ├── upload.php                 Avatar validation · crop · re-encode
│   ├── page_head.php              Shared <head>: meta, Bootstrap, site + page CSS
│   ├── meta.php                   SEO / Open Graph / JSON-LD partial
│   ├── dashboard/                 Donor dashboard: actions.php (POST) + one file per tab
│   └── admin.php                  Audit log · settings upsert · pagination
│
├── 📂 lang/                       ── i18n dictionaries (488 keys × 2) ──
│   ├── bn.php
│   └── en.php
│
├── 📂 admin/                      ── Admin panel (require_admin) ──
│   ├── _header.php  _footer.php   Shared sidebar layout
│   ├── login.php    logout.php
│   ├── dashboard.php              Live stats + recent activity
│   ├── donors.php                 Search · filter · verify · block · delete
│   ├── requests.php               Status transitions
│   ├── contacts.php               Inbox with email reply
│   ├── reports.php                Abuse queue
│   ├── settings.php               Site config · cooldowns · admin accounts
│   └── export.php                 CSV download (UTF-8 BOM)
│
├── 📂 api/                        ── JSON endpoints ──
│   ├── ping.php                   Notification/message badge poll
│   ├── search_donors.php          Donor search as JSON
│   └── chat/                      start · send · poll · list · read
│                                  block · unblock · report · _guard.php
│
├── 📂 sql/
│   ├── schema.sql                 ① All tables (idempotent)
│   ├── seed.sql                   ② 64 districts + all upazilas
│   ├── seed_khulna.sql            ③ Khulna unions + wards (72 + 607)
│   └── migration_pro.sql          ④ Avatars, offers, audit log, defaults
│
├── 📂 uploads/avatars/            User photos (PHP execution disabled)
├── 📂 logs/                       app.log · mail.log (web-inaccessible)
├── 📂 assets/image/               Static imagery
├── 📂 assets/css/                 app.css (site-wide) + pages/<page>.css
├── 📂 docs/                       Architecture, API, deployment, screenshots
│
├── ── Public pages ──
│   home.php  search.php  requests.php  request_create.php  request_view.php
│   donor.php  about_us.php  contact_us.php  why_donate_blood.php
│   privacy_policy.php  terms.php
│
├── ── Auth ──
│   register.php  login.php  logout.php  verify_email.php
│   forgot_password.php  reset_password.php
│
├── ── Authenticated ──
│   dashboard.php  messages.php  notifications.php
│
├── 📂 tools/                      create_admin.php (CLI only, web access denied)
├── 📂 tests/                      run_tests.php (CLI only)
│
├── ── Partials & endpoints ──
│   head.php  footer.php  set_lang.php
│   get_districts.php  get_upazilas.php  get_unions.php  get_wards.php
│
└── ── Error pages ──
    _error.php  403.php  404.php  500.php
```

---

[← Back to README](../README.md)
