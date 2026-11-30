# Testing

## 1. Automated tests
```
C:\xampp\php\php.exe tests\run_tests.php
```
Uses a temporary database `loyalty_rewards_test` (created and dropped by the script).

**Covers:** unique code generation · codes not stored in plaintext · valid redemption · reuse by same/other customer · normalisation (case, spaces) · invalid/malformed codes · attempt logging · lockout (blocks even valid codes, doesn't affect others) · void batch · expired batch · purchase history and filters · reward claim, insufficient points, out of stock · reject-and-refund · double-processing a claim · ledger equals balance.

**Result (fill in after you run it):**
```
Date run: ____      Output summary: ___ passed, ___ failed
```

## 2. Manual test plan (browser)
Fill the **Result** column after running each test on your machine.

| # | Steps | Expected | Result |
|---|---|---|---|
| M1 | Register a new customer | Redirected to "My points" with 0 points | |
| M2 | Register again with same email | Error "already registered" | |
| M3 | Admin: generate 10 codes, download CSV | CSV has 10 codes; second click on download link fails | |
| M4 | Customer enters a CSV code | "You earned N points"; balance updates | |
| M5 | Same customer enters same code | Rejected; balance unchanged | |
| M6 | Second customer enters same code | Rejected as already used | |
| M7 | Enter 5 wrong codes, then a valid one | Locked-out message even for the valid code | |
| M8 | Admin → Fraud log | Shows the failed attempts with IP and result | |
| M9 | Admin voids a batch; customer enters its code | "Cancelled" message | |
| M10 | Customer claims reward with enough points | Points drop; claim shows pending | |
| M11 | Customer tries reward costing more than balance | Button disabled; forced POST is rejected | |
| M12 | Admin rejects the claim | Points refunded, stock restored | |
| M13 | Admin fulfils a claim | Status becomes fulfilled | |
| M14 | Open `/admin/index.php` while logged out | Redirected to admin login | |
| M15 | Open `/includes/bootstrap.php` and `/.env` in browser | 403 Forbidden | |
| M16 | Admin blocks a customer; customer reloads | Logged out / cannot log in | |
| M17 | Submit a form with a tampered/missing CSRF token | "Invalid request token" | |
| M18 | Register with empty name / bad email / 5-char password / mismatched confirm | Each problem shows its own red message under the field | |
| M19 | Register with an already-used email | "An account with this email already exists" | |
| M20 | Log in with unknown email | "No account found with this email" | |
| M21 | Log in with correct email, wrong password | "Incorrect password" under the password field | |
| M22 | Drop the `loyalty_rewards` database, reload the site | Database and tables are re-created automatically | |
| M23 | Stop MySQL, reload the site | Error page says to start MySQL in XAMPP | |
| M24 | Customer redeems a code | Message names the product: "Purchase verified: Classic Biscuits 500g..." | |
| M25 | Customer opens My purchases | Row with date, product, batch, masked code, points; totals above | |
| M26 | New customer opens My purchases | Friendly empty message | |
| M27 | Admin → Purchases; filter by email, product and dates | Only matching purchases; totals update | |
| M28 | Check the whole site visually | Sage green theme on customer and admin pages | |
