# Authentication System Migration Guide

## Overview

This is a complete rewrite of the authentication system using MySQLi (instead of PDO) with modern best practices, secure session handling, and a beautiful Bootstrap 5 UI.

## New Files Created

### 1. `includes/db_mysqli.php`
- **MySQLi Database Connection Class**
- Singleton pattern for single connection instance
- Secure prepared statements
- Error handling and logging
- Methods: `query()`, `fetchOne()`, `fetchAll()`, `execute()`, `lastInsertId()`

### 2. `includes/auth_new.php`
- **Complete Authentication System**
- Secure session management
- Password hashing with `password_hash()` / `password_verify()`
- Auto-rehashing for old passwords
- Methods: `register()`, `login()`, `logout()`, `isLoggedIn()`, `isAdmin()`, `requireLogin()`, etc.

### 3. `login_new.php`
- **Modern Login/Registration Page**
- Bootstrap 5 UI with tabs
- Responsive design
- CSRF protection
- Flash messages
- Social login buttons (non-functional, ready for integration)

## Key Features

### Security Enhancements
✅ **CSRF Protection** - All forms protected with CSRF tokens  
✅ **Secure Sessions** - HttpOnly, Secure, SameSite cookies  
✅ **Password Hashing** - Uses `PASSWORD_DEFAULT` (bcrypt)  
✅ **Auto-Rehashing** - Upgrades old password hashes automatically  
✅ **Session Regeneration** - Prevents session fixation attacks  
✅ **Input Validation** - Comprehensive validation on all inputs  
✅ **SQL Injection Protection** - Prepared statements only  

### User Experience
✅ **Modern UI** - Clean Bootstrap 5 design  
✅ **Tabbed Interface** - Easy switching between login/register  
✅ **Flash Messages** - Visual feedback for all actions  
✅ **Form Validation** - Client-side and server-side  
✅ **Auto-login** - After successful registration  
✅ **Redirect Handling** - Returns to intended page after login  

### Code Quality
✅ **PHP 8+ Compatible** - No deprecated functions  
✅ **Clean Code** - Well-commented and organized  
✅ **Error Handling** - Comprehensive error logging  
✅ **Modular Design** - Easy to maintain and extend  

## How to Use

### Step 1: Update `includes/init.php`

Replace the database include line:

```php
// OLD (PDO)
require_once __DIR__ . '/db.php';

// NEW (MySQLi)
require_once __DIR__ . '/db_mysqli.php';
```

### Step 2: Update Authentication Files

Option A: Replace existing files (recommended for new projects)
```bash
# Backup old files
mv includes/auth.php includes/auth_old.php
mv login.php login_old.php

# Use new files
mv includes/auth_new.php includes/auth.php
mv login_new.php login.php
```

Option B: Keep both systems (for gradual migration)
- Keep using `auth.php` for existing functionality
- Use `auth_new.php` and `login_new.php` for new features
- Gradually migrate other files

### Step 3: Database Connection

The new system uses the same constants from `config.php`:
- `DB_HOST` - Database host (default: localhost)
- `DB_NAME` - Database name (default: bestdrive_db)
- `DB_USER` - Database username (default: root)
- `DB_PASS` - Database password (default: empty)

No database changes required! Works with existing `users` table.

### Step 4: Update Other Files

If you want to use the new auth system everywhere, update file includes:

```php
// OLD
require_once __DIR__ . '/includes/auth.php';

// NEW
require_once __DIR__ . '/includes/auth_new.php';
```

## API Reference

### Auth::register()
```php
$result = Auth::register($name, $email, $password, $phone);

// Returns:
// ['success' => true, 'message' => 'Registration successful!']
// ['success' => false, 'message' => 'Error message']
```

### Auth::login()
```php
$success = Auth::login($email, $password);

// Returns: true on success, false on failure
```

### Auth::logout()
```php
Auth::logout();
// Clears session and logs user out
```

### Auth::isLoggedIn()
```php
if (Auth::isLoggedIn()) {
    // User is logged in
}
```

### Auth::isAdmin()
```php
if (Auth::isAdmin()) {
    // User is admin
}
```

### Auth::requireLogin()
```php
Auth::requireLogin();
// Redirects to login if not logged in
```

## Database Schema

Works with existing `users` table:

```sql
CREATE TABLE `users` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(255) NOT NULL,
  `email` varchar(255) NOT NULL UNIQUE,
  `password_hash` varchar(255) NOT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `role` enum('customer','admin','mechanic') NOT NULL DEFAULT 'customer',
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_email` (`email`),
  KEY `idx_role` (`role`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
```

## Testing

### Test Registration
1. Go to `login_new.php?tab=register`
2. Fill in the form
3. Submit and verify auto-login

### Test Login
1. Go to `login_new.php?tab=login`
2. Enter credentials
3. Verify redirect to home page

### Test Session
1. Login successfully
2. Check `$_SESSION['user_id']` exists
3. Verify `Auth::isLoggedIn()` returns true

## Migration Checklist

- [ ] Backup existing `auth.php` and `login.php`
- [ ] Update `includes/init.php` to use `db_mysqli.php`
- [ ] Test database connection
- [ ] Test registration
- [ ] Test login
- [ ] Test logout
- [ ] Verify session persistence
- [ ] Test CSRF protection
- [ ] Update other files that use Auth class
- [ ] Remove old files if migration complete

## Troubleshooting

### "Database connection failed"
- Check `config.php` has correct credentials
- Verify MySQL/MariaDB is running
- Ensure database exists

### "CSRF token invalid"
- Clear browser cookies
- Refresh the page
- Check session is working

### "Password verification failed"
- Verify password hash in database is correct
- Check `password_hash()` function is available
- Try resetting password through database

### Session not persisting
- Check `session.save_path` in php.ini
- Verify write permissions on session directory
- Check cookie settings in browser

## Security Notes

1. **Never commit** `config.php` with real credentials
2. **Delete** debug files after use (`debug_login.php`, `reset_admin_password.php`)
3. **Use HTTPS** in production
4. **Change default passwords** after setup
5. **Review error logs** regularly
6. **Keep PHP updated** to latest version

## Support

For issues or questions:
1. Check PHP error logs
2. Enable error display in development
3. Review database connection settings
4. Verify all files are uploaded correctly

---

**Version:** 2.0  
**Last Updated:** 2024  
**PHP Version Required:** 8.0+

