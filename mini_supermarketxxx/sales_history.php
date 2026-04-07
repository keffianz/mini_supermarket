<?php
/**
 * Staff Sales History
 * Staff can view only their own sales records
 */

require 'includes/db_connect.php';
require 'includes/session.php';

requireStaff();

$staff_id = $_SESSION['user_id'];

// Get staff sales with product details
$sql = "SELECT s.id, s.sale_date, p.product_name, s.sale_type, s.quantity_entered, s.pieces_removed, s.total_price
        FROM sales s
        JOIN products p ON s.product_id = p.id
        WHERE s.staff_id = ?
        ORDER BY s.sale_date DESC";

$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $staff_id);
$stmt->execute();
$sales = $stmt->get_result();
$stmt->close();

// Calculate totals
$total_sales = $conn->query("SELECT COUNT(*) as count FROM sales WHERE staff_id = $staff_id")->fetch_assoc()['count'];
$total_revenue = $conn->query("SELECT SUM(total_price) as total FROM sales WHERE staff_id = $staff_id")->fetch_assoc()['total'] ?? 0;
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Staff Sales History</title>
    <link rel="stylesheet" href="css/styles.css">
</head>
<body>
    <div class="container">
        <div class="page-header">
            <h1>Staff Sales History</h1>
            <p>Welcome, <?php echo htmlspecialchars($_SESSION['username']); ?>! Here are your sales records.</p>
        </div>

        <div class="table-section">
            <table class="table">
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Product Name</th>
                        <th>Sale Type</th>
                        <th>Quantity Sold</th>
                        <th>Total Price</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($sale = $sales->fetch_assoc()): ?>
                        <tr>
                            <td><?php echo htmlspecialchars(date('Y-m-d H:i:s', strtotime($sale['sale_date']))); ?></td>
                            <td><?php echo htmlspecialchars($sale['product_name']); ?></td>
                            <td><?php echo htmlspecialchars($sale['sale_type']); ?></td>
                            <td><?php echo htmlspecialchars($sale['quantity_entered']); ?></td>
                            <td><?php echo formatCurrency($sale['total_price']); ?></td>
                        </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>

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

        <div style="text-align: center; margin-top: 30px;">
            <a href="pos.php" class="btn btn-primary">Back to POS</a>
        </div>
    </div>
</body>
</html>
