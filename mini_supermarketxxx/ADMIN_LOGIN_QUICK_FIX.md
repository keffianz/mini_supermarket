# Admin Login Fix - Quick Reference Card

## TL;DR - Quick Fix

**Problem:** Admin login fails, staff works  
**Cause:** Database has invalid password hashes (base64 instead of bcrypt)  
**Solution:** Run migration script or reimport database

---

## Fix Option 1: Fresh Database (Easiest)

```bash
# 1. Drop and recreate database
mysql -u root -p
> DROP DATABASE mini_supermarket;
> EXIT;

# 2. Reimport with fixed hashes
mysql -u root -p < database.sql

# 3. Test login
# Admin: admin / admin1
```

---

## Fix Option 2: Keep Existing Data

```bash
# 1. Visit migration script in browser
http://localhost/mini_supermarket/migrate_passwords.php

# 2. See migration summary

# 3. Test login
# Admin: admin / admin1
```

---

## What Changed

| Component | Before | After |
|-----------|--------|-------|
| Admin Hash | `$2y$10$YWRtaW4xMjM=` | `$2y$10$dUVU0zJJbV1cVL...` |
| Staff Hash | `$2y$10$c3RhZmYxMjM=` | `$2y$10$rBo2J8E8MKk5VE...` |
| Hash Length | 31 chars (invalid) | 60 chars (valid) |
| Verification | Falls back to plain-text | Uses password_verify() |

---

## Test Commands

### Check current hash status
```sql
SELECT username, password, CHAR_LENGTH(password) as hash_length, role FROM users;
```

Expected output after fix:
```
username | password (first 20 chars) | hash_length | role
admin    | $2y$10$dUVU0zJJbV1cVLk... | 60         | admin
staff1   | $2y$10$rBo2J8E8MKk5VE5... | 60         | staff
staff2   | $2y$10$VJ7Q2zR8k3p8K6m... | 60         | staff
```

### Test login directly
```php
<?php
require 'includes/db_connect.php';

$test_users = ['admin' => 'admin1', 'staff1' => 'staff1', 'staff2' => 'staff2'];

foreach ($test_users as $user => $pass) {
    $sql = "SELECT password FROM users WHERE username = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("s", $user);
    $stmt->execute();
    $result = $stmt->get_result()->fetch_assoc();
    
    $verified = verifyPassword($pass, $result['password']);
    echo "$user / $pass: " . ($verified ? "✓ PASS" : "✗ FAIL") . "\n";
}
?>
```

---

## Troubleshooting Checklist

- [ ] Hash length is exactly 60 characters?
- [ ] Hash starts with `$2y$10$` or `$2a$10$` or `$2b$10$`?
- [ ] Ran migration script or reimported database?
- [ ] Cleared browser cookies? (`Ctrl+Shift+Delete`)
- [ ] Tried private/incognito window?
- [ ] Tested with correct password: `admin1` (not `admin123`)?
- [ ] MySQL service is running?
- [ ] Database name is `mini_supermarket`?

---

## After Fix

```
✓ Login works with: admin / admin1
✓ Passwords are bcrypt encrypted
✓ No more "Invalid username or password" error
```

### Cleanup
```bash
# Delete migration script after successful fix
rm migrate_passwords.php
```

---

## Files Provided

1. **migrate_passwords.php** - Run to migrate existing database
2. **database.sql** - Updated with correct bcrypt hashes
3. **ADMIN_LOGIN_FIX.md** - Full setup instructions
4. **ADMIN_LOGIN_TECHNICAL.md** - Technical details

---

**Ready to fix?** Start with Fix Option 1 or 2 above.
