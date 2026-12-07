# Putting the site live

The site is plain PHP and MySQL: no Composer, no Node.js and no build step. You upload the files, create a
database, fill in `.env` and run three commands (or use the web-only route below if your plan has no SSH).
It runs on any PHP host with MySQL: shared hosting with cPanel or a similar control panel, a VPS, or your own
server with Apache (the included `.htaccess` files handle the routing) or Nginx.

Throughout, replace `example.com` with your domain, `~/innes-app` with the folder you put the project in, and
the database names with the ones your host gives you.

## What the server needs

- PHP **8.2 or newer** with the extensions `pdo_mysql`, `mbstring`, `openssl`, `curl`, `gd`, `fileinfo`, `zlib`
  (usually on by default; on shared hosting check the control panel's PHP settings)
- A MySQL database (MySQL 8 or MariaDB 10.4+)
- HTTPS (most hosts offer a free Let's Encrypt certificate)

## 1. Create the database

In your host's control panel (or with `mysql` on a VPS) create a database and a user with a strong password,
and give the user all privileges on that database. Write down the database name, user name and password.

## 2. Upload the files

Only the `public/` folder may be reachable from the web. Everything else (including `.env` with your keys)
must sit **outside** the web root (often called `public_html`, `www` or `htdocs`).

**With SSH (recommended):**

```bash
cd ~
git clone https://github.com/<your-account>/<your-repo>.git innes-app
```

or upload a zip of the project to your home folder with the control panel's **File Manager** (or SFTP) and
extract it as `~/innes-app`.

Then point the domain at the `public` folder:

- **Control panel:** set the domain's *document root* to `~/innes-app/public` if the panel allows it.
- **Shared hosting that does not:** replace the web root with a link to it, for example
  `mv ~/public_html ~/public_html_old && ln -s ~/innes-app/public ~/public_html`.
- **VPS:** set Apache's `DocumentRoot` (with `AllowOverride All`) or Nginx's `root` to `/path/to/innes-app/public`.
  On Nginx send every request that is not a file to `index.php`: `try_files $uri /index.php?$query_string;`.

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
DB_DATABASE=innes
DB_USERNAME=innes
DB_PASSWORD=the-database-password

MAIL_MAILER=smtp
MAIL_SCHEME=smtps
MAIL_HOST=smtp.your-mail-provider.com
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

If `php` is an old version over SSH, use the full path to PHP 8.2+ that your host lists (for example
`/usr/bin/php8.2`). Check with `php -v`.

**No SSH?** Import `database/schema.sql` in the host's **phpMyAdmin** (Import tab), then create the roles and
the first admin from your own PC: run the site locally against the live database once, or ask your host to
enable SSH.

## 5. Folders and PHP limits

`storage/logs`, `storage/sessions` and `storage/cache` must be writable by PHP (they are by default after upload).
Photos are uploaded through PHP: `public/.user.ini` raises the limits to 20 MB per file and 64 MB per form. If
uploads still fail, set the same values in the control panel's PHP options (or in `php.ini` on a VPS).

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

- Back up the database daily: **phpMyAdmin → Export**, or over SSH:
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
