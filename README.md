# Innes Eye & Visioncare Centre – Website & Management Platform

A web platform for **Innes Eye & Visioncare Centre, Ghana**: a public website, online appointment requests
with deposits, enquiries, an online shop with Paystack, optional customer accounts, and a staff dashboard
with role-based access.

It is written in **plain PHP 8.2+ with MySQL**. There is no framework, no Composer and no Node.js: you copy the
files to any PHP host, fill in `.env` and run three commands.

| Document | What it covers |
|---|---|
| [docs/DEPLOY_HOSTINGER.md](docs/DEPLOY_HOSTINGER.md) | Putting the site live on Hostinger, step by step |
| [docs/DEVELOPING.md](docs/DEVELOPING.md) | How the code is organised and how to change it |
| [docs/UI.md](docs/UI.md) | The public website's design system and the sites it is modelled on |

## Run it on your PC

You need PHP 8.2+ and MySQL (or MariaDB). The easiest way on Windows or macOS is
[XAMPP](https://www.apachefriends.org) (start **MySQL** in its control panel); use its `php` program in the
commands below (macOS: `/Applications/XAMPP/xamppfiles/bin/php`, Windows: `C:\xampp\php\php.exe`).

1. Create an empty database, for example in phpMyAdmin (http://localhost/phpmyadmin):
   `CREATE DATABASE innes CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;`
2. Copy `.env.example` to `.env` and set `DB_DATABASE`, `DB_USERNAME` and `DB_PASSWORD`
   (XAMPP: user `root`, empty password).
3. In the project folder run:

   ```bash
   php bin/innes key:generate
   php bin/innes migrate
   php bin/innes db:seed
   php -S localhost:8000 server.php
   ```

4. Open http://localhost:8000. The staff dashboard is at http://localhost:8000/admin.

`db:seed` loads clearly marked demo content and these demo accounts on a PC (never on a production server).
They all use the password in `DEMO_USER_PASSWORD` (default `Demo-Password-2026`):

| Email | Role |
|---|---|
| superadmin@innes.test | Super Admin |
| admin@innes.test | Administrator |
| reception@innes.test | Receptionist |
| content@innes.test | Content Manager |
| customer@innes.test | Customer |

Emails and text messages are not sent on a PC: they are written to `storage/logs/app.log` while
`MAIL_MAILER=log` and `SMS_DRIVER=log`.

## Commands

| Command | What it does |
|---|---|
| `php bin/innes key:generate` | Creates `APP_KEY` in `.env` |
| `php bin/innes migrate` | Creates the tables, or adds new ones after an update (keeps your data) |
| `php bin/innes migrate --fresh` | **Erases everything** and recreates the tables (refused in production) |
| `php bin/innes db:seed` | Creates the staff roles; on a PC also loads demo content |
| `php bin/innes create-admin` | Creates a Super Admin (no default password exists) |
| `php bin/innes doctor` | Checks the set-up and explains how to fix what is missing |
| `php bin/innes setup-notifications` | Guided SMS and email set-up |
| `php bin/innes export-content` / `import-content <file>` | Copies website content between installations |
| `php bin/test` | Runs the automated tests on a separate test database |

## Features

- **Public website:** home, about, services, frames & lenses catalogue, branches, eye-health articles,
  contact form, privacy notice, sitemap and SEO tags.
- **Appointment requests:** only genuinely free times are offered; a deposit (default 30% of GH₵ 500) is paid on
  Paystack; every request starts as *pending* until staff confirm it; customers choose SMS and/or email updates.
- **Online shop:** cart, pickup or delivery, Paystack card and mobile-money payment, stock tracking, order status updates.
- **Customer accounts** (optional, `FEATURE_CUSTOMER_ACCOUNTS`): own appointments, orders, enquiries and notifications.
- **Staff dashboard** (`/admin`): appointments, enquiries, orders, payments, customers, services, products,
  categories, branches, articles, team profiles, media library, staff & roles, settings, reports, activity log,
  read-only database viewer and content transfer.

### Roles

| Role | Can use |
|---|---|
| Super Admin | Everything, including staff management, booking rules, Database and Content transfer |
| Administrator | Appointments, enquiries, customers, orders, payments, all website content, media, business details, reports, activity log |
| Receptionist | Appointments, enquiries, orders and the customer details needed for them |
| Content Manager | Services, products, categories, articles, team profiles and media |
| Customer | Own profile, requests, orders and enquiries |

Permissions are defined in `config/innes.php` and checked on every route and action.

## Payments (Paystack)

Add your keys to `.env`:

```
PAYSTACK_PUBLIC_KEY=pk_test_...
PAYSTACK_SECRET_KEY=sk_test_...
```

Until the secret key is set, the cart and payment buttons stay hidden. Test card: **4084 0840 8408 4081**, any
future expiry, CVV **408**, PIN **0000**, OTP **123456**. On the live site set the Paystack webhook URL to
`https://your-domain/paystack/webhook` and switch to the live keys when the business is ready.

## SMS and email

Run `php bin/innes setup-notifications`, or set the values in `.env` by hand:

```
SMS_DRIVER=arkesel          # or hubtel, twilio, log, or empty for off
SMS_SENDER_ID=InnesEye      # max 11 letters/numbers, approved by the provider
ARKESEL_API_KEY=...

MAIL_MAILER=smtp
MAIL_SCHEME=smtps
MAIL_HOST=smtp.hostinger.com
MAIL_PORT=465
MAIL_USERNAME=no-reply@your-domain.com
MAIL_PASSWORD=...
MAIL_FROM_ADDRESS=no-reply@your-domain.com
```

Then sign in as Super Admin → **Settings** → tick the customer email and SMS options and use **Send test**.
Every message's outcome is stored in the `notification_deliveries` table.

## Images

Upload pictures in **Admin → Media library** (JPG, PNG or WebP up to 10 MB). They are turned upright, shrunk to
2000 px and compressed, and stored in the database, so a database backup includes every picture.

## Backups

Back up the MySQL database daily (phpMyAdmin → Export, or `mysqldump`) and keep a private copy of `.env`.

## Decisions still needed from the business

- Verified branch details, opening hours and services per branch
- Approved service descriptions, products, prices and article content (with clinical review)
- Booking rules: slot length, capacity, minimum notice, booking window, cancellation cut-off
- Whether customer accounts are wanted
- Shop: prices, stock, delivery options, returns/refund policy, prescription checks; deposit refund policy
- SMS provider and approved sender ID; email mailbox; staff alert address
- Logo, photography, company history, mission, vision, values and team profiles (with consent)
- Privacy notice review against Ghana's Data Protection Act, 2012 (Act 843), and a data-retention period
