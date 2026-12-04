# Putting the site live on Hostinger

The site is plain PHP and MySQL: no Composer, no Node.js and no build step. You upload the files, create a
database, fill in `.env` and run three commands (or use the web-only route below if your plan has no SSH).

Throughout, replace `example.com` with your domain and `u123456789` with your Hostinger username
(hPanel → **Advanced → SSH Access**).

## What the server needs

- PHP **8.2 or newer** with the extensions `pdo_mysql`, `mbstring`, `openssl`, `curl`, `gd`, `fileinfo`, `zlib`
  (all on by default at Hostinger: hPanel → **Advanced → PHP Configuration → PHP extensions**)
- A MySQL database (MySQL 8 or MariaDB 10.4+)
- HTTPS (Hostinger's free SSL certificate)

## 1. Create the database

hPanel → **Databases → MySQL Databases**: create a database and a user with a strong password. Write down the
database name, user name and password (they look like `u123456789_innes`).

## 2. Upload the files

Only the `public/` folder may be reachable from the web. Everything else (including `.env` with your keys)
must sit **outside** `public_html`.

**With SSH (recommended):**

```bash
cd ~
git clone https://github.com/<your-account>/<your-repo>.git innes-app
```

or upload a zip of the project to your home folder with hPanel's **File Manager** and extract it as `~/innes-app`.

Then point the domain at the `public` folder. The simplest way on shared hosting is to replace `public_html`
with a link to it:

```bash
mv ~/domains/example.com/public_html ~/domains/example.com/public_html_old
ln -s ~/innes-app/public ~/domains/example.com/public_html
```

The project's top-level `.htaccess` refuses all web access as a safety net, so if you ever see
*403 Forbidden* for the whole project, the web address points at the project folder instead of `public/`.

## 3. Create `.env`

```bash
cd ~/innes-app
cp .env.example .env
nano .env
```

Set at least:

```
APP_ENV=production
APP_DEBUG=false
APP_URL=https://example.com
FORCE_HTTPS=true
SESSION_SECURE_COOKIE=true

DB_HOST=localhost
DB_DATABASE=u123456789_innes
DB_USERNAME=u123456789_innes
DB_PASSWORD=the-database-password

MAIL_MAILER=smtp
MAIL_SCHEME=smtps
MAIL_HOST=smtp.hostinger.com
MAIL_PORT=465
MAIL_USERNAME=no-reply@example.com
MAIL_PASSWORD=the-mailbox-password
MAIL_FROM_ADDRESS=no-reply@example.com

SHOW_DEMO_NOTICE=true
```

Add the Paystack and SMS settings when you are ready (see the README). Never share `.env` or put it in Git.

## 4. Set up the database and the first administrator

```bash
php bin/innes key:generate
php bin/innes migrate
php bin/innes db:seed
php bin/innes create-admin
php bin/innes doctor
```

- `key:generate` creates `APP_KEY` (keep a private copy: changing it signs everyone out and breaks links already emailed).
- `migrate` creates all tables. `db:seed` creates the staff roles only; on a production server it never loads demo data.
- `create-admin` asks for the first Super Admin's name, email and password. There is no default password.
- `doctor` lists anything still missing (email, SMS, Paystack, folders, PHP limits) and how to fix it.

If `php` is an old version over SSH, use the full path Hostinger shows in hPanel (for example `/usr/bin/php8.2`).

**No SSH?** Import `database/schema.sql` in hPanel → **Databases → phpMyAdmin** (Import tab), then create
the roles and the first admin from your own PC: run the site locally against the live database once, or ask
Hostinger support to enable SSH (included on Premium and Business plans).

## 5. Folders and PHP limits

`storage/logs`, `storage/sessions` and `storage/cache` must be writable by PHP (they are by default after upload).
Photos are uploaded through PHP: `public/.user.ini` raises the limits to 20 MB per file and 64 MB per form. If
uploads still fail, set the same values in hPanel → **Advanced → PHP Configuration → PHP options**.

## 6. Payments webhook

In the Paystack dashboard (Settings → API Keys & Webhooks) set the **Webhook URL** to
`https://example.com/paystack/webhook`. Paystack then confirms payments even if a customer closes the browser
before returning to the site.

## 7. Content

Sign in at `https://example.com/admin`, enter the real content or import it from your PC (Admin → **Content
transfer**), then set `SHOW_DEMO_NOTICE=false` in `.env`.

## Updating later

```bash
cd ~/innes-app
git pull            # or upload the changed files
php bin/innes migrate
```

`migrate` only adds new tables or columns; it never removes data. There are no caches to clear.

## Backups

- Back up the database daily: hPanel → **Databases → phpMyAdmin → Export**, or over SSH:
  `mysqldump --single-transaction --hex-blob -u USER -p DATABASE | gzip > innes-$(date +%F).sql.gz`.
  Uploaded pictures are stored in the database, so this one file holds everything.
- Keep a private copy of `.env` (it contains `APP_KEY`).
- To restore: upload the code, restore `.env`, import the SQL dump.

## Troubleshooting

| Problem | Fix |
|---|---|
| *403 Forbidden* | The domain points at the project folder. Point it at `public/` (step 2) |
| Every page except the home page shows *Not Found* | Apache's rewrite module is off, or the site runs from a user folder (`/~username/...`): add `RewriteBase /~username/innes/` after `RewriteEngine On` in `public/.htaccess` |
| *500 Something went wrong* | Read `storage/logs/app.log`. Run `php bin/innes doctor` |
| Styling missing | `APP_URL` must match the address in the browser exactly (https, with or without www) |
| "This page has expired" on every form | Sessions cannot be saved: make `storage/sessions` writable. With `SESSION_SECURE_COOKIE=true` the site must be opened over https |
