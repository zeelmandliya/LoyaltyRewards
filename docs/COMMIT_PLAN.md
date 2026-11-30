# Suggested commit plan (make these as REAL commits as you work, not all at once)

1. `git init`, add `.gitignore`, `.env.example`, `.htaccess` – "Project skeleton and secrets hygiene"
2. `database/schema.sql` – "Add database schema"
3. `includes/bootstrap.php` – "Add bootstrap: env, DB, sessions, CSRF"
4. `includes/CodeService.php` (code generation only first, then redeem) – "Add hashed one-time code generation" / "Add atomic redemption and attempt logging"
5. Customer pages + `assets/style.css` – "Add customer registration, login and redeem page"
6. Rewards pages + claim logic – "Add reward claiming with points ledger"
7. `admin/` pages one or two at a time – "Add admin dashboard", "Add batch generation + CSV", "Add claims and fraud log"
8. `tests/run_tests.php` – "Add automated tests"
9. Any bug you find while testing – one commit per fix, message says what broke (this is evidence for AI_LOG.md)
10. Docs: `ASSUMPTIONS.md`, `ARCHITECTURE.md`, `TESTING.md` (with real results), `AI_LOG.md`, `README.md` with deployed link
