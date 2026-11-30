# Assumptions – gaps in the brief and how I filled them

| # | Gap in the brief | Decision | Why |
|---|---|---|---|
| 1 | "Code inside the box" – how long / what format? | 12 chars from a 32-char alphabet (no 0/O/1/I), shown as `XXXX-XXXX-XXXX` | 32^12 ≈ 2^60 combinations makes guessing infeasible; no look-alike characters means fewer misreads from printed boxes |
| 2 | Should the DB store the codes? | Store only `HMAC-SHA256(code, secret pepper)` plus last 4 characters | A leaked database cannot be used to redeem codes. Trade-off: the owner can only get the plaintext codes once, at generation |
| 3 | How does the owner get codes onto boxes? | CSV download shown once right after generation | Printers need a list; one-time download limits exposure |
| 4 | Do customers need accounts? | Yes, email + password | Points need an owner; accounts also let us rate-limit and block abusers |
| 5 | Email verification? | Not implemented | Out of scope for the project; listed as a future improvement |
| 6 | What does "reuse" cover? | One code = one redemption, ever, by anyone | Simplest rule that matches a code printed in one box |
| 7 | Points per product | Owner sets points per product (not per code) | Lets bigger packs earn more |
| 8 | Brute-force protection | 5 failed attempts per customer **or** per IP in 15 minutes → locked out (configurable in `.env`) | Stops guessing. Trade-off: a shared IP (office) could lock out others; acceptable for this scale |
| 9 | Reward redemption flow | Points are deducted on claim; the owner marks fulfilled or rejects (reject refunds + restores stock) | Prevents double-spending points while the owner processes the request |
| 10 | Physical delivery of rewards | Out of scope: owner handles it offline and marks the claim fulfilled | The brief is about the software side |
| 11 | Code expiry | Optional expiry date per batch | Stock can sit in warehouses; owner may want campaign windows |
| 12 | Compromised / mis-printed batch | Owner can void a whole batch | Lets the owner react quickly to a leak at a packaging line |
| 13 | Single owner vs multiple admins | One admin account created by seed script; no admin UI to add more | Client is one factory owner |
| 14 | Admin login brute force | 1-second delay on failure only | Simple; stronger throttling is a future improvement |
| 15 | Scale | Up to ~10,000 codes per batch, one server | A single factory; no need for queues or caching |
| 16 | Currency / language | English, "Rs" in sample reward text, points not money | Factory is assumed to be in India |
| 17 | Deployment | Developed on XAMPP; deployed link on any PHP+MySQL host | Matches the available environment |
| 18 | Known limitation | A thief who photographs a code inside an unopened box could redeem it first | Cannot be solved purely in software; mitigated by hidden codes (scratch/inside box) and the fraud log |
| 19 | Manual database setup is error-prone | The app auto-creates the database, tables, first admin and sample data on first load | A missing import caused "Could not register"; removing the manual step removes that failure |
| 20 | How specific should login errors be? | Customer login says whether the email is unknown or the password is wrong; admin login stays generic | Better UX for customers (requested). Trade-off: it lets someone check whether an email is registered; the lockout and 1s delay limit abuse. Owner account stays generic |
| 21 | Password rules | 8+ characters with at least one letter and one number, entered twice at sign-up | Basic protection against typos and trivially weak passwords |
| 22 | Owner password changes | `.env` (`ADMIN_EMAIL` / `ADMIN_PASSWORD`) is the credential of record: logging in with those values re-syncs the admin row | Prevents a stale hash locking out the only admin; trade-off: the owner password is changed by editing `.env`, and whoever can read `.env` already controls the server |
| 23 | What does "customer purchase" mean? | A purchase = a verified code redemption. Customers get a "My purchases" history; the owner gets a filterable "Purchases" report. No online shop, cart or payment | The brief proves purchase with a code inside the box (sold through shops), so the factory does not take payment in this app |
| 24 | Purchase points history | Points per purchase are read from the ledger, not the product's current value | Changing a product's points later must not rewrite old history |
