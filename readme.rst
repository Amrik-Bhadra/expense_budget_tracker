# Expense & Budget Tracker

A personal expense tracker built with **CodeIgniter 3** and **MySQL**. Record expenses, organise them into categories, set monthly budgets, and see at a glance where your money is going.

## Features

**Expenses**
- Add, edit and delete expenses with title, category, amount, date, payment mode (Cash / UPI / Card) and notes
- Paginated list with search and filters
- Amounts must be positive and dates cannot be in the future
- CSV export

**Categories**
- Unique names per user, with active / inactive status
- A category that has expenses cannot be deleted, only deactivated

**Budgets**
- One budget per category per month
- Progress colours: green under 80%, amber from 80% to 100%, red above 100%
- Going over budget shows a warning but never blocks saving an expense
- Editing an expense into another category or month recalculates both periods

**Import from Excel / CSV**
- Import expenses, categories and budgets from `.xlsx`, `.xls` or `.csv`
- Download a template first (the budgets template is pre-filled with your categories for the month you are viewing)
- Review step before anything is saved: valid rows and rows that need fixing are shown separately, with a reason for each problem
- Download a problem report, fix the file and upload again

**Accounts and security**
- Register, sign in, update profile, change password, delete account
- Forgot / reset password by email, and email change with confirmation from the new address
- Password and token handling: hashed one-time tokens, expiring links, generic responses that do not reveal whether an email exists, other sessions signed out after a password change
- CSRF protection, escaped output, and secrets kept in `.env`

## Requirements

- PHP **7.4** (tested), with these extensions: `mysqli`, `mbstring`, `openssl`, `fileinfo`, `gd`, `zip`, `xml`, `xmlreader`, `xmlwriter`, `dom`, `simplexml`, `zlib`, `iconv`, `ctype`
- MySQL 5.7+ or MariaDB 10.3+
- [Composer](https://getcomposer.org/)
- An SMTP account for email (Gmail with an app password works) or a local catcher such as Mailpit

PHP 8.2 or newer also runs the app, but CodeIgniter 3 may print dynamic-property deprecation notices there.

## Getting started (local)

```powershell
git clone https://github.com/YOUR_USERNAME/expense_tracker.git
cd expense_tracker

# Resolve packages for the PHP version you run the app on
composer config platform.php 7.4.33
composer install
```

1. Create an empty MySQL database and a user for it.
2. Import the table structure: `database/schema.sql`.
3. Create your environment file and fill it in:
   ```powershell
   Copy-Item .env.example .env
   ```
4. Start the development server:
   ```powershell
   php -S localhost:8080 router.php
   ```
5. Open <http://localhost:8080/> and register an account.

The built-in server ignores `.htaccess`, which is why `router.php` is used for local development. With Apache, point the document root at the project folder and make sure `mod_rewrite` is enabled.

## Configuration

All settings live in `.env`. Never commit this file.

| Variable | Purpose |
|---|---|
| `CI_ENV` | `development` locally, `production` on a server |
| `APP_BASE_URL` | Full site URL with a trailing slash, also used in emailed links |
| `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, `DB_PASS` | Database connection |
| `ENCRYPTION_KEY` | Long random string, for example `php -r "echo bin2hex(random_bytes(16));"` |
| `COOKIE_SECURE` | `true` when the site is served over HTTPS |
| `IMPORT_MAX_MB` | Upload limit for imports in MB (default 2, maximum 50) |
| `SMTP_HOST`, `SMTP_PORT`, `SMTP_USER`, `SMTP_PASS`, `SMTP_CRYPTO` | Outgoing email |
| `MAIL_FROM`, `MAIL_FROM_NAME` | Sender address and name |

Values that contain spaces or `#` must be quoted, for example `MAIL_FROM_NAME="Expense Tracker"`.

Email notes:
- Gmail on port 465 uses `SMTP_CRYPTO=ssl`; port 587 uses `SMTP_CRYPTO=tls`
- Use a Google **app password** (needs 2-step verification), not your normal password
- If you raise `IMPORT_MAX_MB`, also raise `upload_max_filesize` and `post_max_size` in `php.ini`
