<<<<<<< HEAD
# Boxwell Rewards – Customer Loyalty Rewards System

A web app that lets a factory owner turn every product box into a loyalty reward. Each box contains a unique one-time code. Customers register, enter the code to earn points, and spend points on rewards the owner defines. The owner has an admin area to generate codes, manage rewards, handle claims, and watch for fraud.
**Local Link:** (http://localhost/demo/loyalty-rewards/)
**Deployed link:** _TODO – add your URL here (see "Deployment" below)_

## How it solves the brief
| Brief requirement | How it is solved |
|---|---|
| Customer proves purchase | A unique 12-character code printed inside each box; entering it credits points to the customer's account |
| Fraud / code reuse prevention | Codes are single-use (enforced by a DB row lock inside a transaction), stored only as HMAC hashes, brute-force lockouts, every attempt logged, batches can be voided, optional expiry |
| Owner views / manages / monitors | Verified-purchases report, admin dashboard, batch generator + CSV export, reward catalogue & stock, claim fulfilment/refund, customer blocking, fraud log |

## Tech stack
PHP 8 (no framework) · MySQL/MariaDB (InnoDB) · plain HTML/CSS · Apache (XAMPP). Reasons are in `ARCHITECTURE.md`.

## Setup on XAMPP (Windows or macOS)
1. Start **Apache** and **MySQL** in the XAMPP Control Panel.
2. Copy this folder into XAMPP's `htdocs` folder (`C:\xampp\htdocs\loyalty-rewards` on Windows, `/Applications/XAMPP/xamppfiles/htdocs/loyalty-rewards` on macOS).
3. Copy `.env.example` to `.env` and edit it:
   - set `CODE_PEPPER` to a long random string (16+ characters)
   - set `ADMIN_EMAIL` and `ADMIN_PASSWORD` (8+ characters)
   - leave `DB_USER=root` and `DB_PASS=` empty for default XAMPP; set `APP_DEBUG=1` while setting up.
4. Open (http://localhost/demo/loyalty-rewards/) **On first load the app creates the database, tables, the admin account and sample products/rewards by itself.** (You can still import `database/schema.sql` manually in phpMyAdmin if you prefer.)
5. Owner login: http://localhost/demo/loyalty-rewards/admin/login.php (the email/password from `.env`).

**Troubleshooting:** set `APP_DEBUG=1` in `.env`, then open `/diagnose.php` to see what the app sees (env file, database, admin account, sessions). Set `APP_DEBUG=0` afterwards.

## Try it
1. Log in to the admin area → **Code batches** → generate 10 codes → **Download CSV**.
2. Open the customer site in another browser (or private window) → register → paste a code from the CSV.
3. Try the same code again, or a fake code 5 times, and watch the **Fraud log**.
4. Claim a reward as the customer, then fulfil or reject it under **Claims**.

## Tests
`php tests/run_tests.php` (XAMPP PHP: `C:\xampp\php\php.exe` on Windows, `/Applications/XAMPP/xamppfiles/bin/php` on macOS) – creates and deletes its own `loyalty_rewards_test` database. Manual test plan: `TESTING.md`.

## Deployment
Any PHP 8 + MySQL host works (e.g. InfinityFree, or a VPS). Upload the files, create a database, import `schema.sql`, create `.env` on the server (never commit it), run the seed (or insert an admin row by hand), and **serve over HTTPS**.

## Project layout
```
index.php register.php login.php redeem.php purchases.php rewards.php   customer pages
admin/                                                    owner pages
includes/bootstrap.php   env, DB, sessions, CSRF, layout
includes/CodeService.php all business rules (code gen, redeem, claims)
database/schema.sql seed.php
tests/run_tests.php
```
=======
# LoyaltyRewards
>>>>>>> 3c5390ae5ab21322db003044e3a7654dd4796ad8
