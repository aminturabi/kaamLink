# KaamLink — Production Deployment Runbook (Phase 12)

> **Status: PREPARATION ONLY — the app is NOT deployed anywhere yet.**
> This runbook tells Amin (or whoever runs the deploy) exactly what to
> do when a host is chosen. No hosting account exists, no domain is
> bought, no production database exists. Nothing in this file spends
> money or touches a live server.

## 1. What the app needs

| Requirement | Minimum | Notes |
|---|---|---|
| PHP | **8.4** (`composer.json` requires `^8.4`) | Extensions: mbstring, xml, curl, mysql (pdo_mysql), zip, bcmath, intl, gd |
| Database | MySQL 8 (8.0 or 8.4) | 30 migrations, 41 tables. utf8mb4. No Postgres support — the code assumes MySQL (see §7) |
| Web server | Apache or Nginx | Document root **must** be `public/` — never the project root |
| SSL / HTTPS | Required | `SESSION_SECURE_COOKIE=true` in `.env.example`: sign-in breaks over plain HTTP |
| Node.js | Build time only | Needed to run `npm run build` once; the server itself never runs Node |
| Composer | 2.x | Needed on the server (or upload a pre-built `vendor/`) |
| Cron / scheduler | **Not needed** | The app has no scheduled jobs (`routes/console.php` only has the `inspire` demo) |
| Queue worker | **Not needed** | No queued jobs exist; notifications are database-only, mail is not sent yet |
| Redis / Memcached | **Not needed** | Cache, session and queue all use the database driver by default |
| Mailer | Needed before go-live | The app currently sends no email, but password reset only works with a real mailer (see §6) |
| Backups | Host backups + manual dumps | Must cover **both** the database **and** `storage/app/private` (CNIC documents live there) |

## 2. Host options (researched 21 Dec 2026 — verify prices again at checkout)

Full comparison, sources and the recommendation are in
`PROJECT_PROGRESS.md` (Phase 12 section). Short version:

| Host | Cost | PHP 8.4 | MySQL | SSL | Cron | Verdict |
|---|---|---|---|---|---|---|
| **Hostinger Premium (PK)** | Rs 599/mo intro, 48-mo prepay Rs 28,752; renews Rs 1,699/mo | Yes (7.4–8.4 selectable) | Yes, 10 DBs | Free | Yes | **Recommended** — cheapest real production fit, PKR pricing, SSH + Git |
| Railway Hobby | $5/mo minimum usage, metered (~$15–22/mo for app + MySQL) | Yes (auto-detected) | Yes, one-click | Free | Yes | Runner-up — Git push-to-deploy, but USD metered billing, needs a card |
| Render | Free web service, but no MySQL and no native PHP (Docker only) | Docker only | No (Postgres only; free DB expires after 30 days) | Free | Yes | Not recommended for this app |
| InfinityFree | $0 forever, no card | Yes, 8.4 | Yes | Free | **No** | Demo only — no SSH/Composer on server, no email, 50k hits/day cap, 30k file cap |

**Recommendation: Hostinger Premium.** It is the only option that is
simultaneously cheap in rupees, includes real MySQL + PHP 8.4 + cron +
SSH + SSL + backups, and is payable from Pakistan (card; JazzCash is
listed as temporarily unavailable — do not plan around it). Railway is
the fallback if Amin prefers Git push-to-deploy and can pay by card in USD.

**Hostinger-specific notes:** build the frontend assets locally
(`npm run build`) and upload `public/build/` — shared hosting has no
Node runtime. Run Composer over SSH (available on Premium). Set the
domain's document root to `public/`. The free domain covers year one;
renewal is a separate cost.

## 3. Pre-deploy checklist — decisions only Amin can make

Answer these before anyone runs a deploy. Each one blocks go-live
until decided:

1. **Host?** Hostinger Premium (recommended), Railway, or another?
   Without this, nothing can be provisioned.
2. **Domain name?** Which domain (or use the host's free subdomain
   first)? `APP_URL` must be the exact https URL of the live site.
3. **Mailer account?** Which SMTP service (e.g. Gmail SMTP, Mailgun,
   Resend, the host's own mail)? Needs host, port, username, password
   and a from-address. Without it, password reset does not work.
4. **Production database credentials?** The host gives these (host,
   port — usually 3306, database, username, strong password). Never
   reuse the local dev password.
5. **Admin account?** Name, email and password for the first
   `super_admin` — created interactively on the server with
   `php artisan kaamlink:create-admin` (the password is typed at the
   prompt, never written in a file or chat).
6. **Commission percentage?** Global only, or different per
   category/location — and what number? Until Amin sets one, completing
   a booking records **no commission**. This can be set after go-live
   in the admin finance area; it does not block deploy.
7. **Catalogue and launch locations?** The real 12-category /
   156-occupation list and the launch cities/areas. Without them the
   public site shows empty states. This can also be added after
   go-live from the admin panel; it does not block deploy.
8. **Backups?** Confirm the host's backup plan (Hostinger Premium:
   weekly) and who takes a manual dump before each deploy.

## 4. Deploy steps (host-agnostic)

Run on the server, in the project directory. Replace `example.com`
with the real domain.

```bash
# 0. Put the site in maintenance mode if this is a re-deploy.
php artisan down --render="errors::503" --retry=60

# 1. Get the code (first deploy: clone; later: pull the release tag/branch).
git clone https://github.com/aminturabi/kaamLink.git .
git checkout main
git pull origin main

# 2. Back up BEFORE touching the database (every deploy, no exceptions).
mysqldump -h <DB_HOST> -u <DB_USER> -p <DB_NAME> > ~/backups/kaamlink-$(date +%F-%H%M).sql
# Also back up the private files (CNIC documents + attachments):
tar -czf ~/backups/kaamlink-private-$(date +%F-%H%M).tar.gz storage/app/private

# 3. Install PHP dependencies (no dev packages in production).
composer install --no-dev --optimize-autoloader --no-interaction

# 4. Build frontend assets (run locally and upload public/build/ if the
#    server has no Node.js, e.g. Hostinger shared hosting).
npm install
npm run build

# 5. Environment file (first deploy only — never overwrite an existing
#    production .env, and never commit .env to git).
cp .env.example .env
# Edit .env and set: APP_URL=https://<real domain>, DB_HOST, DB_PORT
# (usually 3306), DB_DATABASE, DB_USERNAME, DB_PASSWORD (strong),
# MAIL_* (real mailer), TRUSTED_PROXIES (see .env.example comments).
php artisan key:generate

# 6. File permissions (web server must write storage/ and bootstrap/cache/).
chmod -R 775 storage bootstrap/cache

# 7. Database — migrate, then seed ONLY the safe seeder (it creates no
#    test users and no fake data: roles/permissions + the unset
#    commission state). NEVER run a seeder that creates demo data.
php artisan migrate --force
php artisan db:seed --force

# 8. First admin (first deploy only; interactive — password is typed,
#    never stored in a file).
php artisan kaamlink:create-admin

# 9. Cache config/routes/views for production speed. This is safe:
#    the codebase has no env() calls outside config/ (guarded by a
#    Phase 12 test), so config:cache cannot break anything.
php artisan config:cache
php artisan route:cache
php artisan view:cache

# 10. Bring the site back up and verify (see §5).
php artisan up
```

**Do NOT run in production:** `migrate:fresh`, `migrate:refresh`,
`db:wipe`, `db:seed` with any other seeder, `config:clear` as a
"fix" (it just disables the cache), or `composer install` with dev
dependencies.

## 5. Verify after deploy (smoke test)

1. `https://<domain>/up` returns `200 OK` (the health endpoint).
2. Homepage loads, language switcher changes en → اردو → پښتو.
3. Worker directory loads (empty state is expected until catalogue
   data is seeded — that is not an error).
4. Register a test customer account, sign in, sign out. Then
   **delete that test account** from the admin panel.
5. Sign in as the super_admin, open `/admin` — dashboard counts load.
6. Open `/security` as the admin — password change and 2FA pages load.
7. Confirm `APP_DEBUG=false`: visit a bad URL and check the 404 page
   shows no stack trace or file paths.

## 6. After go-live (same week, not deploy day)

- **Password reset needs a real mailer.** Set `MAIL_*` in `.env`
  (SMTP host/port/username/password + from-address) and send a test
  reset email to yourself. Until then, password reset is broken.
- **Email verification (optional, recommended).** Currently disabled
  (Phase 11 finding F13). To enable it, all three steps are needed:
  1. In `app/Models/User.php`, uncomment the `MustVerifyEmail` import
     and make the class `implements MustVerifyEmail`.
  2. In `config/fortify.php`, uncomment `Features::emailVerification()`.
  3. Add the `verified` middleware to the authenticated route groups
     in `routes/web.php`.
  Do this only after the mailer is proven working — otherwise new
  users can register but never verify.
- **Public-endpoint throttling (Phase 11 finding F12).** There is no
  in-app throttle on public GET routes (it would break the test
  suite's request volume). Use the host's rate limiting / WAF, or
  Cloudflare in front of the site, instead.
- **Commission rule:** set the percentage in Admin → Finance once
  Amin decides (§3 Q6).
- **Catalogue / locations:** import the real 12-category /
  156-occupation list and launch locations from the admin panel
  (§3 Q7).

## 7. Rollback

- **Code only:** `git checkout <previous commit>`, re-run
  `composer install --no-dev`, `npm run build`, `php artisan
  config:cache route:cache view:cache`, `php artisan up`.
- **Code + database:** restore the pre-deploy dump first, then roll
  the code back:
  `mysql -h <DB_HOST> -u <DB_USER> -p <DB_NAME> < ~/backups/kaamlink-<date>.sql`
  and restore `storage/app/private` from the tarball if files changed.
- **Migrations are one-way by design:** `php artisan migrate:rollback`
  only undoes the last batch and can destroy data — prefer restoring
  the dump. Never run `migrate:fresh` on production.

## 8. What production must never contain

- `APP_DEBUG=true` (stack traces leak code paths and config).
- `MAIL_MAILER=log` (password-reset links land in the log file).
- A `.env` file inside the git repo or a backup uploaded to a public
  folder. `.env` is git-ignored — keep it that way.
- The `local` (private) disk served over HTTP — `config/filesystems.php`
  already sets `'serve' => false` (Phase 11). Verification documents
  are served only through policy-checked controller downloads.
- `storage/app/private` inside the web root or behind a symlink.
  The document root is `public/`; `storage/` sits one level above it.
