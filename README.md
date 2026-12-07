# Innes Eye & Visioncare Centre – Website & Management Platform

A web platform for **Innes Eye & Visioncare Centre, Ghana**: a public website, online appointment requests
with deposits, enquiries, an online shop with Paystack, optional customer accounts, and a staff dashboard
with role-based access.

It is written in **plain PHP 8.2+ with MySQL**. There is no framework, no Composer and no Node.js: you copy the
files to any PHP host, fill in `.env` and run three commands.

| Document | What it covers |
|---|---|
| [docs/DEPLOY.md](docs/DEPLOY.md) | Putting the site live on any PHP + MySQL host, step by step |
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
   php -S localhost:8000 -t public server.php
   ```

   Keep `-t public` in the last command: without it the pages load with no styling.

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
  - Products and services are paginated (Previous, page numbers, Next); page links keep the chosen filters.
  - Each product page shows the product, then a strip of the other products that scrolls by itself from
    left to right (it pauses on hover).
  - Eye-health articles have their own black design; the header and the green footer are the same on every page.
  - Every password box has an eye button to show or hide what was typed.
- **Appointment requests:** only genuinely free times are offered; a deposit (default 30% of GH₵ 500) is paid on
  Paystack; every request starts as *pending* until staff confirm it; customers choose SMS and/or email updates.
  Submitting the same request twice (double click, back button) does not create duplicates.
- **Online shop:** cart, **pickup from a branch only** (delivery is not offered), Paystack card and mobile-money
  payment, stock tracking. Customers get an SMS and email when staff mark an order as being prepared, ready to
  collect, completed or cancelled.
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

### Adding products

In **Admin → Products → New product**, "Published in the catalogue" is ticked by default, so a saved product
appears on the website straight away. Untick it to save a draft that only staff can see; the message after
saving says which happened. For a sharp product page, upload a photo at least 1500 px wide on a plain light
background. A product shows in the shop only when it is published, has a price and "Sell online" is ticked.

### Articles

Articles are written in **Admin → Articles** using simple Markdown (headings, paragraphs, bold, lists, links)
and published by a Content Manager, Administrator or Super Admin. Give each article its own photo; without one, a stock
eye-care photo is shown. Have health content reviewed by one of the centre's optometrists before publishing.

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
MAIL_HOST=smtp.your-mail-provider.com   # e.g. smtp.gmail.com with MAIL_PORT=465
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

## Updating the live site

The live server does not update itself when you push to GitHub. After pushing, on the server run:

```bash
cd ~/innes-app        # the folder the site was installed in
git pull
php bin/innes migrate
```

or upload the changed files by SFTP / the host's file manager and then run `php bin/innes migrate`.
See [docs/DEPLOY.md](docs/DEPLOY.md) for the first installation.

## Hosting notes

- **Shared database:** the shop tables are named `innes_products` and `innes_orders`, so the site can share a
  MySQL database with another application that already has `products` or `orders` tables. Existing
  installations are renamed by `database/migrations/2026_12_05_000001_prefix_products_orders.sql` when you run
  `php bin/innes migrate`.
- **Sub-folder installs:** if the site lives in a sub-folder (for example `https://host/~user/innes/`), set
  `APP_URL` to that full address and set `RewriteBase` in `public/.htaccess` to the same path.
- **`.env` permissions:** the web server must be able to read `.env` (for example `chmod 644 .env` when the web
  server runs as a different user). If it cannot, the site falls back to default settings and shows an error page.
- Keep the application folder outside the web root and point the web root (or a symbolic link) at `public/`.
- Never commit `.env` or files holding server or staff passwords.

## Decisions still needed from the business

- Verified branch details, opening hours and services per branch
- Approved service descriptions, products, prices and article content (with clinical review)
- Booking rules: slot length, capacity, minimum notice, booking window, cancellation cut-off
- Whether customer accounts are wanted
- Shop: prices, stock, returns/refund policy, prescription checks; deposit refund policy
- SMS sender ID approved by Arkesel; email mailbox (for Gmail, an App Password) so password-reset emails are sent; staff alert address
- Logo, photography, company history, mission, vision, values and team profiles (with consent)
- Privacy notice review against Ghana's Data Protection Act, 2012 (Act 843), and a data-retention period
