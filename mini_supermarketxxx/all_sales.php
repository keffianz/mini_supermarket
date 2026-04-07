<?php
/**
 * All Sales (Admin Page)
 * Admin can view all sales records from all staff members
 */

require 'includes/db_connect.php';
require 'includes/session.php';

requireAdmin();

// Get filter parameters
$filter_staff = isset($_GET['staff']) ? intval($_GET['staff']) : '';
$filter_date = isset($_GET['date']) ? sanitize($_GET['date'], $conn) : '';

// Build query
$sql = "SELECT s.id, s.sale_date, p.product_name, u.username, s.sale_type, s.quantity_entered, s.pieces_removed, s.total_price 
        FROM sales s 
        JOIN products p ON s.product_id = p.id 
        JOIN users u ON s.staff_id = u.id 
        WHERE 1=1";

if (!empty($filter_staff)) {
    $sql .= " AND s.staff_id = $filter_staff";
}

if (!empty($filter_date)) {
    $sql .= " AND DATE(s.sale_date) = '$filter_date'";
}

$sql .= " ORDER BY s.sale_date DESC";

$sales = $conn->query($sql);

// Get all staff for filter dropdown
$staff_list = $conn->query("SELECT id, username FROM users WHERE role = 'staff' ORDER BY username");

// Calculate totals
$total_sales = $sales->num_rows;
$total_revenue = 0;
while ($sale = $sales->fetch_assoc()) {
    $total_revenue += $sale['total_price'];
}
$sales->data_seek(0);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>All Sales Records - Admin</title>
    <link rel="stylesheet" href="css/styles.css">
</head>
<body>
    <!-- Navigation Bar -->
    <nav class="navbar">
        <div class="nav-container">
            <h1>Mini Supermarket - Admin</h1>
            <div class="nav-links">
                <a href="admin_dashboard.php">Dashboard</a>
                <a href="logout.php" class="btn btn-danger">Logout</a>
            </div>
        </div>
    </nav>

    <div class="container">
        <div class="page-header">
            <h2>All Sales Records</h2>
            <p>Complete sales history and analytics</p>
        </div>

        <!-- Statistics -->
        <div class="stats-grid">
            <div class="stat-card">
                <h3>Total Sales</h3>
                <p class="stat-number"><?php echo $total_sales; ?></p>
            </div>
            <div class="stat-card">
                <h3>Total Revenue</h3>
                <p class="stat-number"><?php echo formatCurrency($total_revenue); ?></p>
            </div>
        </div>

        <!-- Filters -->
        <div class="filter-section">
            <h3>Filters</h3>
            <form method="GET" action="" class="filter-form">
                <div class="form-group">
                    <label for="staff">Filter by Staff:</label>
                    <select id="staff" name="staff">
                        <option value="">All Staff</option>
                        <?php 
                        $staff_list->data_seek(0);
                        while ($staff = $staff_list->fetch_assoc()): 
                        ?>
                            <option value="<?php echo $staff['id']; ?>" <?php echo ($filter_staff == $staff['id']) ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($staff['username']); ?>
                            </option>
                        <?php endwhile; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label for="date">Filter by Date:</label>
                    <input type="date" id="date" name="date" value="<?php echo htmlspecialchars($filter_date); ?>">
                </div>

                <button type="submit" class="btn btn-primary">Apply Filters</button>
                <a href="all_sales.php" class="btn btn-secondary">Clear Filters</a>
            </form>
        </div>

        <!-- Sales Table -->
        <div class="table-section">
            <h3>Sales Transactions</h3>
            <?php if ($sales->num_rows > 0): ?>
                <table class="table">
                    <thead>
                        <tr>
                            <th>Date & Time</th>
                            <th>Staff</th>
                            <th>Product</th>
                            <th>Type</th>
                            <th>Quantity</th>
                            <th>Pieces Removed</th>
                            <th>Amount</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($sale = $sales->fetch_assoc()): ?>
                        <tr>
                            <td><?php echo date('Y-m-d H:i:s', strtotime($sale['sale_date'])); ?></td>
                            <td><?php echo htmlspecialchars($sale['username']); ?></td>
                            <td><?php echo htmlspecialchars($sale['product_name']); ?></td>
                            <td><span class="badge"><?php echo ucfirst($sale['sale_type']); ?></span></td>
                            <td><?php echo $sale['quantity_entered']; ?></td>
                            <td><?php echo $sale['pieces_removed']; ?> pcs</td>
                            <td><strong><?php echo formatCurrency($sale['total_price']); ?></strong></td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <p class="no-data">No sales records found.</p>
            <?php endif; ?>
        </div>
    </div>

    <footer class="footer">
        <p>&copy; 2026 Mini Supermarket POS System. All rights reserved.</p>
    </footer>
</body>
</html>
