# Kate's Aquatics Website - Project Structure

## Directory Organization

```
website/
├── frontend/                 # All HTML pages
│   ├── index.html           # Homepage
│   ├── login.html           # Login page
│   ├── register.html        # Registration page
│   ├── Beginners.html       # Beginners guide page
│   ├── Experts.html         # Experts guide page
│   ├── Shops.html           # Shops page
│   ├── Shops copy.html      # Backup shops page
│   └── dashboard_jwt.html   # User dashboard (JWT)
│
├── backend/                 # All PHP backend files
│   ├── db_config.php        # Database configuration
│   ├── jwt_handler.php      # JWT token creation & verification
│   ├── token_middleware.php # JWT token middleware
│   ├── login_process.php    # Session-based login (legacy)
│   ├── login_jwt.php        # JWT-based login
│   ├── register_process.php # User registration
│   ├── refresh_token.php    # Token refresh endpoint
│   ├── logout.php           # Session-based logout (legacy)
│   ├── logout_jwt.php       # JWT logout with token revocation
│   └── dashboard.php        # User dashboard (session-based, legacy)
│
├── assets/                  # Static assets
│   ├── css/                 # Stylesheets
│   │   ├── stylesheet.css   # Main stylesheet
│   │   └── fonts.css        # Font definitions
│   ├── js/                  # JavaScript files
│   │   └── menubar.js       # Navigation menu toggle
│   └── images/              # Image files
│       ├── fish-blue.png
│       ├── fish-blue+yellow.png
│       ├── fish-stripes.png
│       └── [other images]
│
├── database/                # Database files
│   └── database_setup.sql   # SQL schema and initialization
│
├── docs/                    # Documentation
│   ├── PHP_SETUP_GUIDE.md   # Traditional PHP authentication guide
│   ├── JWT_SETUP_GUIDE.md   # JWT OAuth authentication guide
│   └── fish-editing.clip    # Fish editing project file
│
└── imgs/                    # Legacy images folder (kept for compatibility)
    └── [image files]
```

## File Organization By Category

### Frontend (HTML Pages)

- **frontend/index.html** - Main landing page
- **frontend/login.html** - User login form (connects to JWT backend)
- **frontend/register.html** - User registration form
- **frontend/dashboard_jwt.html** - Protected user dashboard with 15-min inactivity timeout
- **frontend/Beginners.html** - Content for beginners
- **frontend/Experts.html** - Content for experts
- **frontend/Shops.html** - Shop listings
- **frontend/Shops copy.html** - Backup version of Shops page

### Backend (PHP APIs)

- **backend/db_config.php** - Database connection configuration
- **backend/jwt_handler.php** - JWT token creation, verification, and validation
- **backend/token_middleware.php** - Middleware for validating JWT tokens
- **backend/login_jwt.php** - JWT-based login API endpoint
- **backend/register_process.php** - User registration API endpoint
- **backend/refresh_token.php** - Token refresh API endpoint
- **backend/logout_jwt.php** - JWT logout with token revocation
- **backend/login_process.php** - Legacy session-based login
- **backend/logout.php** - Legacy session-based logout
- **backend/dashboard.php** - Legacy session-based dashboard

### Assets

- **assets/css/stylesheet.css** - Main styling
- **assets/css/fonts.css** - Font definitions
- **assets/js/menubar.js** - Mobile menu toggle functionality
- **assets/images/** - All website images

### Database & Documentation

- **database/database_setup.sql** - MySQL schema with users and refresh_tokens tables
- **docs/PHP_SETUP_GUIDE.md** - Setup instructions for traditional authentication
- **docs/JWT_SETUP_GUIDE.md** - Setup instructions for JWT OAuth authentication

## How to Update URLs

### In Frontend (HTML) Files

**For CSS files:**

```html
<!-- From root: -->
<link rel="stylesheet" href="stylesheet.css" />

<!-- Now in frontend folder: -->
<link rel="stylesheet" href="../assets/css/stylesheet.css" />
```

**For JavaScript files:**

```html
<!-- From root: -->
<script src="menubar.js"></script>

<!-- Now in frontend folder: -->
<script src="../assets/js/menubar.js"></script>
```

**For Images:**

```html
<!-- From root: -->
<img src="imgs/fish-blue.png" />

<!-- Now in frontend folder: -->
<img src="../assets/images/fish-blue.png" />
```

**For Backend API calls:**

```javascript
// From root:
fetch('login_jwt.php', {...})

// Now from frontend folder:
fetch('../backend/login_jwt.php', {...})
```

### In Backend (PHP) Files

**For includes:**

```php
// Before:
include 'db_config.php';
include 'jwt_handler.php';

// Now use absolute paths:
include __DIR__ . '/db_config.php';
include __DIR__ . '/jwt_handler.php';
```

## Web Server Configuration

For the application to work correctly, configure your web server:

### Apache (.htaccess)

```apache
<IfModule mod_rewrite.c>
    RewriteEngine On
    RewriteCond %{REQUEST_FILENAME} !-f
    RewriteCond %{REQUEST_FILENAME} !-d
</IfModule>
```

### Nginx

```nginx
location / {
    try_files $uri $uri/ =404;
}
```

## Access Points

### Local Development (XAMPP/WAMP)

- **Homepage:** `http://localhost/website/frontend/index.html`
- **Login:** `http://localhost/website/frontend/login.html`
- **Register:** `http://localhost/website/frontend/register.html`
- **Dashboard:** `http://localhost/website/frontend/dashboard_jwt.html` (after login)

### Production

- **Homepage:** `https://your-domain.com/frontend/index.html`
- **Login:** `https://your-domain.com/frontend/login.html`
- **Register:** `https://your-domain.com/frontend/register.html`

## Navigation Between Pages

All HTML pages are now in the `frontend/` folder. Update navigation links:

```html
<!-- From one frontend page to another: -->
<a href="login.html">Login</a>

<!-- From backend files referencing frontend (if needed): -->
<a href="frontend/index.html">Home</a>
```

## Database Files

Run the SQL setup from `database/database_setup.sql`:

```sql
-- Import in MySQL or phpMyAdmin
SOURCE database/database_setup.sql;
```

## Documentation

- **JWT_SETUP_GUIDE.md** - How to set up JWT OAuth with 15-minute inactivity timeout
- **PHP_SETUP_GUIDE.md** - How to set up traditional PHP authentication

Read these files in the `docs/` folder for detailed setup instructions.

## Quick Start

1. **Setup Database**
   - Run `database/database_setup.sql` in MySQL
   - Update credentials in `backend/db_config.php`

2. **Configure Web Server**
   - Point web root to the `website/` directory
   - Or access via `website/frontend/index.html`

3. **Access Application**
   - Open `frontend/index.html` in browser
   - Navigate to `frontend/login.html` to login
   - After login, redirected to `frontend/dashboard_jwt.html`

## Important Notes

- All PHP files use `__DIR__` for includes (relative paths work correctly)
- Session storage in `sessionStorage` for JWT tokens
- HTTP-only cookies for access tokens (secure)
- Images still referenced from `imgs/` legacy folder and `assets/images/`
- All paths have been updated to work with new folder structure

## Maintenance

- Add new HTML pages to `frontend/`
- Add new PHP files to `backend/`
- Add new CSS files to `assets/css/`
- Add new JavaScript files to `assets/js/`
- Add new images to `assets/images/`
- Keep documentation in `docs/`
- Keep database scripts in `database/`

---

**Last Updated:** May 16, 2026
**Version:** 2.1 (Organized File Structure)

**Plesk Deployment**

- **Overview:** This project can be hosted on Plesk, but a few server-side settings and install steps are required. The items below describe what to check or run on the Plesk subscription/server.

- **Minimum requirements:**
    - PHP >= 8.0 (8.4 recommended)
    - MySQL/MariaDB database
    - CLI `php` available for Composer tasks

- **Required PHP extensions:** enable `pdo_mysql`, `openssl`, `mbstring`, `fileinfo`, `gd`, `curl`.

- **Recommended php.ini settings:** (adjust in Plesk PHP Settings)
    - `post_max_size = 32M`
    - `upload_max_filesize = 16M` (or larger for images)
    - `max_execution_time = 120`
    - `memory_limit = 256M`

- **Document root:**
    - In Plesk, set the domain's Document Root to the folder that contains the public `index.html` you want served (for example, `httpdocs` or the repository root if you copy files there). The front-end pages live in the `frontend/` folder; if you want `https://example.com/` to serve the frontend, point document root to the repository root and use `/frontend/index.html` or configure a redirect.

- **Database setup:**
    1. Create a database in Plesk and a database user.
 2. Import `database/database_setup.sql` using phpMyAdmin or the Plesk database import tool.
 3. Update `backend/db_config.php` with the Plesk-provided database credentials or modify the file to read credentials from environment variables (recommended).

- **Composer (PHP dependencies):**
    - Use Plesk's Composer support (recommended) or SSH into the server and run:

```bash
cd /path/to/your/site
composer install --no-dev --optimize-autoloader
```

    - If `composer` is not available, you can install it via Plesk UI or `sudo apt install composer` (server permissions required).

- **Node / Prettier / Development tools:**
    - Do NOT rely on Node or `node_modules` on the production Plesk server. Formatting tools (Prettier) are development-time only. Run `npm run format` locally and commit the formatted files before deploying.
    - If you accidentally deployed `node_modules/`, remove it on the server to reduce disk usage: `rm -rf node_modules`.

- **File permissions & ownership:**
    - Ensure files are owned by the subscription user (Plesk user) and the webserver user can read the files. Example (SSH):

```bash
cd /var/www/vhosts/example.com/httpdocs
chown -R psaadm:psacln .
find . -type d -exec chmod 755 {} \;
find . -type f -exec chmod 644 {} \;
```

    - If your application writes files to disk (not typical here — images are stored in the DB), ensure those directories are writable by the webserver user.

- **SSL / HTTPS:**
    - Enable SSL via Plesk (Let's Encrypt or your certificate) and force HTTPS in the domain settings.

- **Cron / Background jobs:**
    - If you plan to run scheduled tasks, add them under the Plesk Scheduled Tasks with the correct PHP binary path.

- **Post-deploy checklist:**
    1. Import DB and update `backend/db_config.php`.
 2. Ensure required PHP extensions are enabled.
 3. Verify `frontend/index.html` and `frontend/login.html` are accessible.
 4. Test registration and login flows.

- **Troubleshooting notes:**
    - If file uploads fail, check `upload_max_filesize` and `post_max_size` in Plesk PHP settings.
    - If database connections fail, confirm host, DB user, password, and that the DB user is allowed to connect from the host.
    - If JWT or cryptography functions fail, ensure `openssl` is enabled in PHP.

Add any hosting-specific secrets (DB credentials, JWT keys) to the server outside version control and reference them from `backend/db_config.php` or a small bootstrap file.
