# AI Log

> **Instructions to myself:** this log must be MY real record. Replace every `TODO` with what actually happened. The brief requires 5–10 entries and at least 2 AI mistakes I caught and fixed. Do not invent mistakes: run the tests and the manual plan, and log what really breaks.

## How I directed the AI
- I gave the AI the full brief, told it my environment (XAMPP = PHP + MySQL), and asked for a complete repo.
- I reviewed the design decisions (hashed codes, row locking, lockout) against the brief's three questions.

## Entries

### 1. Initial brief and environment (real)
**Prompt:** Pasted the full Assignment 2 brief, said the server is XAMPP, and asked for a zip containing all required files.
**AI output:** A PHP + MySQL project with customer pages, admin pages, `CodeService`, schema, tests and the five docs.
**My decision:** Accepted PHP/MySQL because it runs on XAMPP. Chose to store hashed codes instead of plaintext. TODO: add what I changed after reading it.

### 2. TODO – Prompt about fraud prevention
**Prompt:** TODO
**AI output:** TODO
**What I did:** TODO

### 3. TODO – Mistake caught (1)
**Prompt / situation:** TODO (e.g. a test failed, a page errored on XAMPP, a SQL error)
**What the AI got wrong:** TODO
**How I noticed:** TODO
**Fix:** TODO (link the commit)

### 4. TODO – Mistake caught (2)
**Prompt / situation:** TODO
**What the AI got wrong:** TODO
**How I noticed:** TODO
**Fix:** TODO (link the commit)

### 5. TODO – Prompt about tests / docs / deployment
**Prompt:** TODO
**AI output:** TODO
**What I did:** TODO

## Places in the AI's code worth challenging (review these – genuine trade-offs, log what you decide)
- IP-based lockout can block everyone behind one shared IP. Keep, change, or make per-customer only?
- Admin login only has a 1-second delay; should it have the same lockout as customers?
- Lockout counts `reused_self` as a failure. Is that fair to a customer who double-clicks?
- Is the one-time CSV download (kept in the session) acceptable if the admin's browser crashes?
- Does the schema/tests behave on *your* MySQL/MariaDB version? Note any errors you hit.
