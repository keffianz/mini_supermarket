<?php
/**
 * Admin Dashboard
 * Main admin page with menu for product management, staff management, and sales viewing
 */

require 'includes/db_connect.php';
require 'includes/session.php';

requireAdmin();

// Get statistics
$product_count = $conn->query("SELECT COUNT(*) as count FROM products")->fetch_assoc()['count'];
$staff_count = $conn->query("SELECT COUNT(*) as count FROM users WHERE role = 'staff'")->fetch_assoc()['count'];
$total_invoices = $conn->query("SELECT COUNT(*) as count FROM invoices")->fetch_assoc()['count'];
$total_revenue = $conn->query("SELECT SUM(net_payable) as total FROM invoices")->fetch_assoc()['total'] ?? 0;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - Mini Supermarket POS</title>
    <link rel="stylesheet" href="css/styles.css">
</head>
<body>
    <!-- Navigation Bar -->
    <nav class="navbar">
        <div class="nav-container">
            <h1>Mini Supermarket - Admin</h1>
            <div class="nav-links">
                <span>Welcome, <?php echo htmlspecialchars($_SESSION['username']); ?></span>
                <a href="logout.php" class="btn btn-danger">Logout</a>
            </div>
        </div>
    </nav>

    <!-- Main Content -->
    <div class="container">
        <div class="dashboard-header">
            <h2>Dashboard</h2>
            <p>Manage your supermarket POS system</p>
            <div class="current-datetime">
                <small>Current Date & Time: <?php echo date('l, F j, Y \a\t g:i A'); ?> (Nigeria Time)</small>
            </div>
        </div>

        <!-- Statistics Cards -->
        <div class="stats-grid">
            <div class="stat-card">
                <h3>Total Products</h3>
                <p class="stat-number"><?php echo $product_count; ?></p>
            </div>
            <div class="stat-card">
                <h3>Staff Members</h3>
                <p class="stat-number"><?php echo $staff_count; ?></p>
            </div>
            <div class="stat-card">
                <h3>Total Sales</h3>
                <p class="stat-number"><?php echo number_format($total_invoices); ?></p>
            </div>
            <div class="stat-card">
                <h3>Total Revenue</h3>
                <p class="stat-number"><?php echo formatCurrency($total_revenue); ?></p>
            </div>
        </div>

        <!-- Admin Menu -->
        <div class="admin-menu">
            <div class="menu-section">
                <h3>📦 Product Management</h3>
                <div class="menu-grid">
                    <a href="manage_products.php" class="menu-card">
                        <h4>Manage Products</h4>
                        <p>Add, edit, and manage product details, prices, and stock</p>
                    </a>
                </div>
            </div>

            <div class="menu-section">
                <h3>👥 Staff Management</h3>
                <div class="menu-grid">
                    <a href="manage_staff.php" class="menu-card">
                        <h4>Add/Edit Staff</h4>
                        <p>Create new staff accounts and manage existing users</p>
                    </a>
                    <a href="manage_discounts.php" class="menu-card">
                        <h4>Discount Settings</h4>
                        <p>Configure discount limits for staff and admin roles</p>
                    </a>
                </div>
            </div>

            <div class="menu-section">
                <h3>📊 Reports & Analytics</h3>
                <div class="menu-grid">
                    <a href="all_sales.php" class="menu-card">
                        <h4>All Sales Records</h4>
                        <p>View complete sales history with filters and search</p>
                    </a>
                </div>
            </div>
        </div>
    </div>

    <!-- Footer -->
    <footer class="footer">
        <p>&copy; 2026 Mini Supermarket POS System. All rights reserved.</p>
    </footer>
</body>
</html>
