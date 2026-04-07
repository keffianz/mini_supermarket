# Mini Supermarket POS System

A simple, secure Point of Sale (POS) system built with **HTML, CSS, PHP, and MySQL** - no frameworks required.

## Features

### 🔐 Security & Authentication
- Two user roles: **Admin** and **Staff**
- PHP sessions for secure authentication
- Password hashing with bcrypt
- Session-based access control
- Role-based page restrictions

### 📦 Product Management (Admin Only)
- Add/edit/delete products
- Manage pricing (unit, roll, carton)
- Control stock levels
- Define conversion ratios (pieces/roll, rolls/carton)

### 👥 Staff Management (Admin Only)
- Create staff user accounts
- Delete staff members
- Username and password management

### 🛒 Point of Sale (Staff)
- Sell products by: Piece, Roll, or Carton
- Auto-calculated prices (system prevents manual price entry)
- Real-time stock validation
- Transaction recording with staff tracking
- Built-in calculator for customer change

### 📊 Sales History
- **Staff**: View only their own sales
- **Admin**: View all sales with filters (by staff, by date)
- Sales cannot be edited or deleted (anti-fraud)
- Detailed transaction records

### 🎯 Stock Management
- All stock stored in **pieces only**
- Automatic conversion: pieces → rolls → cartons
- Stock validation before sale completion
- Prevents overselling

## Directory Structure

```
mini_supermarket/
├── index.php                 # Entry point
├── login.php                 # Login page
├── logout.php                # Logout handler
├── admin_dashboard.php       # Admin main page
├── manage_products.php       # Product management
├── manage_staff.php          # Staff management
├── all_sales.php             # Admin sales view
├── pos.php                   # POS/Selling page
├── sales_history.php         # Staff sales view
├── database.sql              # Database schema
├── includes/
│   ├── db_connect.php        # Database connection
│   └── session.php           # Session management
├── api/
│   └── process_sale.php      # Sale processing handler
└── css/
    └── styles.css            # All styling
```

## Installation

### 1. Prerequisites
- **PHP 7.4+** with MySQLi extension
- **MySQL 5.7+**
- **Web Server** (Apache/Nginx)

### 2. Setup Steps

#### A. Database Setup
```bash
# 1. Create the database
mysql -u root -p < database.sql

# Or manually:
# - Open phpMyAdmin
# - Create database: mini_supermarket
# - Import database.sql file
```

#### B. File Upload
- Copy all files to your web server directory
- Example: `C:\xampp\htdocs\mini_supermarket\`

#### C. Configure Database Connection
Edit `includes/db_connect.php`:
```php
define('DB_HOST', 'localhost');
define('DB_USER', 'root');        // Your MySQL user
define('DB_PASS', '');            // Your MySQL password
define('DB_NAME', 'mini_supermarket');
```

#### D. Access Application
```
http://localhost/mini_supermarket/
or
http://localhost/mini_supermarket/login.php
```

## Demo Credentials

| Role | Username | Password | Access |
|------|----------|----------|--------|
| Admin | admin | admin123 | Admin Dashboard |
| Staff | staff1 | staff123 | POS System |
| Staff | staff2 | staff123 | POS System |

## User Guide

### Admin Workflow
1. **Login** with admin credentials
2. **Dashboard**: View statistics
3. **Manage Products**: Add products with pricing and stock
4. **Manage Staff**: Create staff user accounts
5. **All Sales**: View complete sales history

### Staff Workflow
1. **Login** with staff credentials
2. **POS Page**: 
   - Select product
   - Choose sale type (Piece/Roll/Carton)
   - Enter quantity
   - Price auto-calculates
   - Complete sale
3. **My Sales**: View personal sales history
4. **Calculator**: Built-in calculator for change calculation

## Security Features

### Anti-Theft & Manipulation Protection
1. **Price Protection**
   - Prices auto-calculated by system
   - Staff cannot manually enter prices
   - All calculations done server-side

2. **Stock Protection**
   - Stock validated before sale
   - Automatic conversion (pieces/rolls/cartons)
   - Prevents overselling

3. **Sales Records**
   - All sales logged with staff ID
   - Cannot be edited or deleted by staff
   - Admin-only view for all sales

4. **Authentication**
   - Secure password hashing
   - PHP session-based
   - Role-based access control

5. **Database**
   - Prepared statements prevent SQL injection
   - Input sanitization
   - Transaction support for data consistency

## Database Schema

### users table
```sql
id (INT, PRIMARY KEY)
username (VARCHAR, UNIQUE)
password (VARCHAR, hashed)
role (ENUM: admin, staff)
created_at (TIMESTAMP)
```

### products table
```sql
id (INT, PRIMARY KEY)
product_name (VARCHAR)
stock_pieces (INT)
unit_price (DECIMAL)
roll_price (DECIMAL)
carton_price (DECIMAL)
units_per_roll (INT)
rolls_per_carton (INT)
created_at (TIMESTAMP)
```

### sales table
```sql
id (INT, PRIMARY KEY)
product_id (INT, FOREIGN KEY)
staff_id (INT, FOREIGN KEY)
sale_type (ENUM: piece, roll, carton)
quantity_entered (INT)
pieces_removed (INT)
total_price (DECIMAL)
sale_date (TIMESTAMP)
```

## Calculation Examples

### Example: Milo Sachets
- Unit price: ₱5.00 per sachet
- Roll: 12 sachets = ₱50.00
- Carton: 10 rolls (120 sachets) = ₱500.00

**Scenario: Sell 2 rolls**
- Quantity entered: 2
- Pieces removed: 2 × 12 = 24 sachets
- Total price: 2 × ₱50.00 = ₱100.00

## API Endpoints

### POST /api/process_sale.php
**Purpose**: Process and record a sale transaction

**Required Parameters**:
- `product_id`: Product ID
- `quantity`: Quantity to sell
- `sale_type`: piece|roll|carton
- `total_price`: Auto-calculated price

**Validation**:
- Stock availability check
- Price calculation server-side
- Transaction rollback on error

## Tips & Best Practices

1. **Regular Backups**: Backup database regularly
2. **Product Setup**: Define conversion ratios accurately
3. **Staff Training**: Ensure staff understand piece/roll/carton logic
4. **Inventory Checks**: Monitor stock levels regularly
5. **Password Management**: Change demo passwords before production use

## Troubleshooting

### Database Connection Error
- Check MySQL service is running
- Verify credentials in `db_connect.php`
- Ensure database and tables exist

### Login Issues
- Clear browser cookies/session
- Check username/password spelling
- Verify user exists in database

### Sale Not Processing
- Check product stock availability
- Verify quantity is valid number
- Ensure all form fields are filled

## Support

For issues or questions, check the code comments throughout the application.

## License

Free to use and modify for your supermarket.

---

**Created**: 2026  
**Mini Supermarket POS System v1.0**
