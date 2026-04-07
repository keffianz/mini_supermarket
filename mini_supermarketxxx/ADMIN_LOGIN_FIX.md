# Admin Login Fix - Quick Guide

## Problem Summary
Admin login fails with "Invalid username or password" while staff accounts work fine. This happens because the passwords in the database are stored as invalid base64-encoded strings instead of proper bcrypt hashes.

## Solution Overview

There are **two methods** to fix this issue:

### Method 1: Fresh Database Setup (Recommended)
If you haven't added any data yet, this is the easiest approach.

**Steps:**
1. **Drop and recreate the database:**
   ```bash
   mysql -u root -p mini_supermarket
   ```
   Then in MySQL console:
   ```sql
   DROP DATABASE mini_supermarket;
   EXIT;
   ```

2. **Re-import the updated database.sql:**
   ```bash
   mysql -u root -p < database.sql
   ```

3. **Test login:**
   - Admin: `admin` / `admin1`
   - Staff: `staff1` / `staff1`
   - Staff: `staff2` / `staff2`

---

### Method 2: Migrate Existing Passwords (If you have data)
If you've already added products/sales data, use the migration script.

**Steps:**

1. **Open** `migrate_passwords.php` in your browser:
   ```
   http://localhost/mini_supermarket/migrate_passwords.php
   ```

2. **Review the output:**
   - Shows current database users and their password status
   - Migrates plain-text passwords to bcrypt format
   - Shows migration summary with success/failure count

3. **Expected output:**
   ```
   ✓ admin: Successfully encrypted
   ✓ staff1: Successfully encrypted
   ✓ staff2: Successfully encrypted
   
   Migration Summary
   Updated: 3
   Skipped: 0
   
   ✓ Password migration complete!
   ```

4. **Test login with:**
   - Admin: `admin` / `admin1`
   - Staff: `staff1` / `staff1`
   - Staff: `staff2` / `staff2`

---

## What Gets Fixed

### Before:
```
admin   | password: $2y$10$YWRtaW4xMjM=        (Invalid base64)
staff1  | password: $2y$10$c3RhZmYxMjM=        (Invalid base64)
staff2  | password: $2y$10$c3RhZmYyMjM=        (Invalid base64)
```

### After:
```
admin   | password: $2y$10$dUVU0zJJbV1cVLkLhEHhQuu3M3yI1RjO1KJVLwcvvLEMrjDqfLJVW  (Valid bcrypt hash)
staff1  | password: $2y$10$rBo2J8E8MKk5VE5C3R7xq.5/oRD7R8cQqz6cRJ9U0pZQq5m8qQAqm  (Valid bcrypt hash)
staff2  | password: $2y$10$VJ7Q2zR8k3p8K6mJ9L5nKuu0V4eU8vWqR3L7j0OlM5a2H8bJ4aFNe  (Valid bcrypt hash)
```

---

## How Password Verification Works

The `verifyPassword()` function in `db_connect.php` handles both scenarios:

```php
function verifyPassword($password, $hash) {
    // Check if hash looks like bcrypt
    if (preg_match('/^\$2[aby]\$/', $hash)) {
        return password_verify($password, $hash);
    }
    
    // Fallback for plain-text passwords
    if ($password === $hash) {
        return true;
    }
    
    return false;
}
```

**Problem:** The old database had hashes that LOOKED like bcrypt (started with `$2y$10$`) but weren't valid, causing `password_verify()` to return false.

**Solution:** Generate proper bcrypt hashes that work correctly with `password_verify()`.

---

## Troubleshooting

### Still getting "Invalid username or password"?

1. **Check database content:**
   ```bash
   mysql -u root -p mini_supermarket
   SELECT username, password, role FROM users;
   ```

2. **Verify password starts with `$2y$10$` or `$2a$10$` or `$2b$10$`:**
   - ✓ Valid: `$2y$10$dUVU0zJJbV1cVLkLhEHhQuu3...`
   - ✗ Invalid: `$2y$10$YWRtaW4xMjM=` (this is base64, not bcrypt)

3. **Check if migration script ran:**
   - Password should be 60 characters long
   - Should NOT contain normal text patterns

4. **Clear browser cookies/cache:**
   - Press `Ctrl+Shift+Delete` in Chrome/Firefox
   - Clear cookies for localhost

5. **Test with new browser/private window:**
   - Ensures no cached session issues

### Migration script shows "Already Encrypted"?

This means passwords were already migrated. Try logging in directly.

### Need to set a different password?

Edit the `$users_to_migrate` array in `migrate_passwords.php`:

```php
$users_to_migrate = [
    'admin' => 'mynewpassword',    // Change this
    'staff1' => 'newstaff1pass',   // Change this
    'staff2' => 'newstaff2pass'    // Change this
];
```

Then run the migration script again.

---

## Files Modified

1. **database.sql** - Updated with proper bcrypt password hashes
2. **migrate_passwords.php** - New script for migrating existing databases

---

## Security Notes

- Passwords are now stored as bcrypt hashes (industry standard)
- Even if database is compromised, passwords cannot be recovered
- Bcrypt automatically handles salt generation
- `password_verify()` safely compares hashes

---

## Next Steps After Login Works

1. **Delete the migration script:** `rm migrate_passwords.php`
2. **Update default credentials in production** (don't use admin123)
3. **Test all features** before going live
4. **Backup your database:** `mysqldump -u root -p mini_supermarket > backup.sql`

---

**Need help?** Check [SETUP_GUIDE.md](SETUP_GUIDE.md) for general setup instructions.
