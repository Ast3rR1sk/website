# Kate's Aquatics - PHP/MySQL Authentication Setup

> File: docs/PHP_SETUP_GUIDE.md — setup notes for running the PHP/MySQL stack.

## Files Created

1. **db_config.php** - Database connection configuration
2. **login_process.php** - Handles login validation against MySQL
3. **register_process.php** - Handles user registration with password hashing
4. **logout.php** - Destroys session and logs out user
5. **dashboard.php** - Protected user dashboard (requires login)
6. **register.html** - User registration form
7. **database_setup.sql** - Database and table creation script
8. **login.html** - Updated to use PHP backend (modified)

## Setup Instructions

### Step 1: Create MySQL Database

1. Open MySQL command line or phpMyAdmin
2. Run the SQL commands from `database_setup.sql`:

   ```sql
   CREATE DATABASE IF NOT EXISTS kates_aquatics;
   USE kates_aquatics;

   CREATE TABLE IF NOT EXISTS users (
       id INT AUTO_INCREMENT PRIMARY KEY,
       username VARCHAR(50) NOT NULL UNIQUE,
       email VARCHAR(100) NOT NULL UNIQUE,
       password_hash VARCHAR(255) NOT NULL,
       created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
       updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
       is_active BOOLEAN DEFAULT TRUE
   );

   CREATE INDEX idx_email ON users(email);
   CREATE INDEX idx_username ON users(username);
   ```

### Step 2: Update Database Credentials

Edit `db_config.php` and update these variables with your MySQL credentials:

```php
define('DB_HOST', 'localhost');      // Your MySQL host
define('DB_USER', 'root');           // Your MySQL username
define('DB_PASS', '');               // Your MySQL password
define('DB_NAME', 'kates_aquatics'); // Database name
```

### Step 3: Set Up Web Server

Ensure you have a PHP-enabled web server running:

- **Local Development**: Use XAMPP, WAMP, or MAMP
- **Production**: Upload to a web hosting provider with PHP support

### Step 4: Place Files in Web Root

Move all files to your web server's root directory (typically `htdocs` for XAMPP):

```
/htdocs/website/
├── login.html
├── register.html
├── login_process.php
├── register_process.php
├── logout.php
├── dashboard.php
├── db_config.php
├── database_setup.sql
└── [other existing files]
```

## Features

### Security

- ✅ Passwords hashed using **BCRYPT** (PASSWORD_BCRYPT)
- ✅ Prepared statements to prevent **SQL Injection**
- ✅ Email validation
- ✅ Password strength requirements (min 6 characters)
- ✅ Session management

### User Flow

1. **Registration** (`register.html` → `register_process.php`)
   - User creates account with username, email, and password
   - Password is hashed before storing in database
   - Validation for duplicate emails

2. **Login** (`login.html` → `login_process.php`)
   - User enters email and password
   - Password verified against stored hash
   - Session created upon successful login
   - Optional "Remember Me" functionality

3. **Dashboard** (`dashboard.php`)
   - Protected page (requires login)
   - Displays personalized welcome message
   - User can access protected content
   - Logout option available

4. **Logout** (`logout.php`)
   - Destroys session
   - Clears user data
   - Redirects to home page

## Database Schema

### Users Table

| Column        | Type         | Description                 |
| ------------- | ------------ | --------------------------- |
| id            | INT          | Primary key, auto-increment |
| username      | VARCHAR(50)  | Unique username             |
| email         | VARCHAR(100) | Unique email address        |
| password_hash | VARCHAR(255) | Bcrypt hashed password      |
| created_at    | TIMESTAMP    | Account creation time       |
| updated_at    | TIMESTAMP    | Last update time            |
| is_active     | BOOLEAN      | Account status              |

## Usage Examples

### Registering a User

1. Navigate to `register.html`
2. Enter username, email, password
3. Confirm password matches
4. Click "Create Account"
5. Upon success, redirected to login page

### Logging In

1. Navigate to `login.html`
2. Enter email and password
3. Optional: Check "Remember me" for cookie storage
4. Click "Login"
5. Upon success, redirected to `dashboard.php`

### Protected Pages

To protect any page, add this to the top:

```php
<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header('Location: login.html');
    exit;
}
?>
```

## Password Hashing & Verification

Passwords are securely hashed using PHP's `password_hash()` function:

```php
// Hashing during registration
$password_hash = password_hash($password, PASSWORD_BCRYPT);

// Verifying during login
if (password_verify($password, $user['password_hash'])) {
    // Password is correct
}
```

## Session Management

Sessions are stored in PHP's default session storage. To use database sessions instead:

1. Configure PHP session handler in `db_config.php`
2. Or use the `sessions` table created in `database_setup.sql`

## Testing

### Test Credentials

1. Register a new account via `register.html`
2. Use those credentials to login
3. Verify dashboard appears after successful login
4. Check "Logout" works correctly

### Common Issues

**"Connection failed"** - Check MySQL is running and credentials in `db_config.php` are correct

**"Email already registered"** - Use a different email address during registration

**"Invalid password"** - Ensure password is at least 6 characters during registration

**"Session not working"** - Verify PHP sessions are enabled in `php.ini`

## Next Steps

1. **Email Verification**: Add email confirmation before activating accounts
2. **Password Reset**: Implement "Forgot Password" functionality
3. **Admin Panel**: Create admin user management interface
4. **User Profile**: Allow users to edit their profile information
5. **Two-Factor Authentication**: Add extra security layer

## File Locations

- Login: `http://localhost/website/login.html`
- Register: `http://localhost/website/register.html`
- Dashboard: `http://localhost/website/dashboard.php`
- Logout: `http://localhost/website/logout.php`

---

**Security Note**: This setup is suitable for development and learning. For production environments:

- Use HTTPS (SSL/TLS)
- Implement rate limiting on login attempts
- Add CSRF tokens to forms
- Use environment variables for database credentials
- Implement proper error logging (don't show errors to users)
- Consider using a framework like Laravel for additional security features
