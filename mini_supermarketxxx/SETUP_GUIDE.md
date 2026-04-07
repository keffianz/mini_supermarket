# Mini Supermarket POS - SETUP GUIDE

## Quick Start - 5 Minutes Setup

### Step 1: Database Creation
Run this SQL in your MySQL client:

```bash
mysql -u root -p < database.sql
```

Or manually import the `database.sql` file in phpMyAdmin.

### Step 2: Configure Database Connection
Edit `includes/db_connect.php`:

```php
define('DB_HOST', 'localhost');    // MySQL server
define('DB_USER', 'root');         // MySQL username
define('DB_PASS', '');             // MySQL password
define('DB_NAME', 'mini_supermarket');
```

**Common Configurations:**
- **XAMPP**: host=localhost, user=root, pass='' (empty)
- **WAMP**: host=localhost, user=root, pass='' (empty)
- **Production**: Use actual credentials from your host provider

### Step 3: Upload Files
Copy all files to your web server:
- XAMPP: `C:\xampp\htdocs\mini_supermarket\`
- WAMP: `C:\wamp64\www\mini_supermarket\`
- Linux: `/var/www/html/mini_supermarket/`

### Step 4: Access Application
```
http://localhost/mini_supermarket/
```

### Step 5: Login
- **Admin**: username=`admin`, password=`admin123`
- **Staff**: username=`staff1`, password=`staff123`

---

## System Requirements

| Component | Requirement |
|-----------|-------------|
| PHP | 7.4 or higher |
| MySQL | 5.7 or higher |
| MySQLi Extension | Must be enabled |
| Web Server | Apache/Nginx |

### Check PHP Version
```bash
php -v
```

### Check MySQLi Extension
```bash
php -m | grep -i mysqli
```

---

## File Permissions

Ensure proper file permissions:

```bash
# Linux/Mac
chmod 755 /path/to/mini_supermarket
chmod 644 /path/to/mini_supermarket/*.php
chmod 755 /path/to/mini_supermarket/api
chmod 755 /path/to/mini_supermarket/includes
chmod 755 /path/to/mini_supermarket/css
```

---

## Database Initialization

### Default Users
The system comes with default users (change in production!):

| Username | Password | Role |
|----------|----------|------|
| admin | admin123 | Admin |
| staff1 | staff123 | Staff |
| staff2 | staff123 | Staff |

### Add More Users (Admin Only)
1. Login as admin
2. Go to "Manage Staff"
3. Create new staff accounts

### Change Admin Password
Edit the admin password directly in database:
```sql
UPDATE users SET password = PASSWORD('new_password') WHERE username = 'admin';
```

---

## Initial Setup - Adding Products

### Step 1: Login as Admin
- Username: `admin`
- Password: `admin123`

### Step 2: Add Products
1. Click "Manage Products"
2. Fill in product details:

**Example: Rice Bag**
```
Product Name: Rice (1kg)
Stock Pieces: 100
Unit Price: ₱25.00
Units Per Roll: 10
Roll Price: ₱250.00
Rolls Per Carton: 10
Carton Price: ₱2500.00
```

### Step 3: Add More Products
Repeat for each product in your store.

---

## Frequently Asked Questions

### Q: How to backup database?
```bash
mysqldump -u root -p mini_supermarket > backup.sql
```

### Q: How to restore database?
```bash
mysql -u root -p mini_supermarket < backup.sql
```

### Q: Staff forgot password?
Admin must delete and recreate the staff account in "Manage Staff".

### Q: How to change currency symbol?
Replace `₱` with your currency symbol in:
- All `.php` files
- `css/styles.css`

### Q: Can staff see other staff sales?
No, security feature prevents this. Only admins can see all sales.

### Q: Can sales be edited or deleted?
No, all sales are permanent. This prevents fraud.

### Q: What if product stock goes negative?
System prevents this! It checks stock before allowing sale.

---

## Production Deployment Checklist

- [ ] Change all default passwords
- [ ] Update database credentials
- [ ] Enable HTTPS on web server
- [ ] Set proper file permissions (644 for files, 755 for folders)
- [ ] Disable error display in production (edit `db_connect.php`)
- [ ] Create regular database backups
- [ ] Monitor log files
- [ ] Test all features before going live
- [ ] Train staff on system usage

---

## Troubleshooting

### Error: "Database connection failed"
1. Check MySQL service is running
2. Verify credentials in `db_connect.php`
3. Check database exists: `SHOW DATABASES;`
4. Check user has permissions

### Error: "Call to undefined function"
1. Check all include files are present
2. Verify `db_connect.php` path is correct
3. Check for typos in function names

### Error: "Table doesn't exist"
1. Run `database.sql` to create tables
2. Check database name matches in `db_connect.php`
3. Verify tables exist: `SHOW TABLES;`

### Blank page on login
1. Check PHP errors: `php -l login.php`
2. Enable error reporting temporarily
3. Check server error logs

### Calculator not working
1. Check JavaScript is enabled in browser
2. Check browser console for errors (F12)
3. Verify CSS is loaded properly

---

## Server Configuration

### Apache .htaccess (Optional)
Create `.htaccess` in root directory for clean URLs:

```apache
<IfModule mod_rewrite.c>
    RewriteEngine On
    RewriteCond %{REQUEST_FILENAME} !-f
    RewriteCond %{REQUEST_FILENAME} !-d
    RewriteRule ^(.*)$ index.php?url=$1 [QSA,L]
</IfModule>
```

### Nginx Configuration (Optional)
```nginx
server {
    listen 80;
    server_name yourdomain.com;
    root /var/www/html/mini_supermarket;
    
    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }
}
```

---

## Security Hardening

### 1. Protect Sensitive Files
Add to `.htaccess` (Apache):
```apache
<FilesMatch "\.(php|sql|db)$">
    Order allow,deny
    Deny from all
</FilesMatch>
```

### 2. Enable HTTPS
```apache
<IfModule mod_rewrite.c>
    RewriteEngine On
    RewriteCond %{HTTPS} off
    RewriteRule ^(.*)$ https://%{HTTP_HOST}%{REQUEST_URI} [L,R=301]
</IfModule>
```

### 3. Set Security Headers
In `includes/db_connect.php`:
```php
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: SAMEORIGIN');
header('X-XSS-Protection: 1; mode=block');
```

### 4. Session Security
In `includes/session.php`:
```php
ini_set('session.httponly', 1);
ini_set('session.secure', 1);  // HTTPS only
ini_set('session.use_only_cookies', 1);
```

---

## Performance Tips

1. **Add Database Indexes** (already done in database.sql)
2. **Cache Database Connections** for better performance
3. **Minify CSS** in production
4. **Use CDN** for static files if on cloud
5. **Regular Database Maintenance**:
   ```sql
   OPTIMIZE TABLE users;
   OPTIMIZE TABLE products;
   OPTIMIZE TABLE sales;
   ```

---

## Support & Maintenance

### Regular Maintenance Tasks
- Weekly: Check database size
- Monthly: Review and backup sales records
- Quarterly: Update products and pricing
- Yearly: Review system performance

### Contact Support
Check README.md for additional documentation.

---

**Last Updated**: 2026  
**Version**: 1.0
