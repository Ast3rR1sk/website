# Bike Registry — README (accurate & current)

This repository contains a PHP-based Bike Registry web application. The web-visible tree is under `public/` and includes static frontend assets, server-side PHP endpoints, and helper scripts. This README documents the current layout, environment variables, quick setup, and important implementation notes (May 21, 2026).

Project layout (concise)
- `public/`
  - `frontend/` — static HTML pages (login, register, admin, owner, shops)
  - `backend/` — PHP endpoints and server-side pages (DB, auth, reports, AI)
  - `assets/` — CSS, JS, images
- `database/` — `database_setup.sql` (schema)
- `docs/` — generated per-file notes and asset guidance
- `vendor/` — Composer dependencies (install with `composer install`)

Top-level responsibilities
- `public/backend/db_config.php` — reads `.env` via phpdotenv and creates `$pdo` (PDO instance).
- `public/backend/db_handler.php` — transaction + audit-log helpers.
- `public/backend/jwt_handler.php` — JWT creation/verification and inactivity timeout handling.
- `public/backend/login_process.php` — session-based login (sets `$_SESSION`).
- `public/backend/login_jwt.php` — JWT login (issues access + refresh tokens; stores refresh tokens in DB).
- `public/backend/identify-bike.php` — image recognition proxy (configured to use Google Cloud Vision; requires `GCP_VISION_API_KEY`).

Environment variables (.env) — create in project root
DON'T commit `.env` to version control.

Example `.env` (replace placeholders):

DB_HOST=127.0.0.1
DB_NAME=your_database
DB_USER=your_db_user
DB_PASS=your_db_password
GCP_VISION_API_KEY=your_google_vision_api_key
JWT_SECRET=replace_this_with_a_strong_secret

Requirements
- PHP 7.4+ (PHP 8 recommended)
- Composer
- MySQL / MariaDB
- PHP extensions: `pdo_mysql`, `openssl`, `mbstring`, `fileinfo`, `gd`, `curl`

Quick setup (development)
1. Install Composer dependencies:

```bash
composer install
```

2. Create `.env` (see example above).

3. Import the database schema:

```bash
mysql -u root -p your_db_name < database/database_setup.sql
```

4. Serve the `public/` directory locally for a smoke test:

```bash
php -S 127.0.0.1:8000 -t public
```

5. Open `http://127.0.0.1:8000/frontend/index.html` in your browser.

API & endpoint notes
- Authentication
  - The app supports both session-based auth (`login_process.php`) and JWT-based auth (`login_jwt.php`, `refresh_token.php`, `logout_jwt.php`).
  - `jwt_handler.php` contains defaults useful for development; set `JWT_SECRET` in `.env` for production.

- Image recognition (`public/backend/identify-bike.php`)
  - Uses Google Cloud Vision `images:annotate` if `GCP_VISION_API_KEY` is set.
  - Returns structured JSON: `labels`, `objects`, `colors`, `confidence`.
  - Google Vision provides descriptive labels but will not reliably return bike brand/model out-of-the-box — for brand/model detection consider a custom Vertex AI model or product search.

- Reports APIs
  - `owner_reports_api.php`, `officer_reports_api.php` return report lists consumed by frontend dashboards.
  - Frontend code expects a `Status` field in report objects; ensure `r.Status` is included in server-side SELECT queries.

Security & deployment notes
- Never commit secrets (service keys, DB credentials, JWT secrets).
- Use HTTPS and set cookies with `HttpOnly` and `Secure` in production.
- For refresh tokens: consider hashing tokens in the DB and rotating secrets periodically.

Docs generated during review
- `docs/ASSETS_NOTES.md` — asset management and optimization notes.
- `docs/FILE_NOTES.md` — concise notes for key files.
- `docs/PUBLIC_FILE_NOTES_COMPLETE.md` — a single-file summary for `public/`.
- `docs/file-notes/` — per-file markdown notes for many files.

Common next actions (suggested)
- Fix the `r.Status` omission in officer-related SELECT queries (officer APIs) so the UI receives `Status`.
- Provide `GCP_VISION_API_KEY` in `.env` and test `identify-bike.php` with sample images.
- Align `login_jwt.php` DB queries with the actual user tables if they differ from `users`.
- Consider moving large image storage out of the DB to object storage for scalability.

Support
- For more detail on specific files, see `docs/file-notes/` or ask me to expand any file's notes into a diagnostic with code excerpts and recommended fixes.

---

**Last Updated:** May 21, 2026
