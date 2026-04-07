<?php
/**
 * Manage Discount Settings
 * Admin page to configure discount limits per role
 */

require 'includes/db_connect.php';
require 'includes/session.php';

requireAdmin();

$message = "";
$error = "";

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $role = $_POST['role'] ?? '';
    $max_percentage = floatval($_POST['max_percentage'] ?? 0);
    $max_amount = floatval($_POST['max_amount'] ?? 0);

    if (!in_array($role, ['admin', 'staff'])) {
        $error = "Invalid role selected.";
    } elseif ($max_percentage < 0 || $max_percentage > 100) {
        $error = "Discount percentage must be between 0 and 100.";
    } elseif ($max_amount < 0) {
        $error = "Discount amount cannot be negative.";
    } else {
        // Update or insert discount settings
        $sql = "INSERT INTO discount_settings (role, max_discount_percentage, max_discount_amount)
                VALUES (?, ?, ?)
                ON DUPLICATE KEY UPDATE
                max_discount_percentage = VALUES(max_discount_percentage),
                max_discount_amount = VALUES(max_discount_amount)";

        $stmt = $conn->prepare($sql);
        $stmt->bind_param("sdd", $role, $max_percentage, $max_amount);

        if ($stmt->execute()) {
            $message = "Discount settings updated successfully for " . ucfirst($role) . " role.";
        } else {
            $error = "Failed to update discount settings: " . $conn->error;
        }
        $stmt->close();
    }
}

// Get current discount settings
$discount_settings = [];
$sql = "SELECT * FROM discount_settings ORDER BY role";
$result = $conn->query($sql);
while ($row = $result->fetch_assoc()) {
    $discount_settings[$row['role']] = $row;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Discounts - Mini Supermarket POS</title>
    <link rel="stylesheet" href="css/styles.css">
</head>
<body>
    <!-- Navigation Bar -->
    <nav class="navbar">
        <div class="nav-container">
            <h1>Mini Supermarket - Admin</h1>
            <div class="nav-links">
                <span>Welcome, <?php echo htmlspecialchars($_SESSION['username']); ?></span>
                <a href="admin_dashboard.php" class="btn btn-secondary">Dashboard</a>
                <a href="logout.php" class="btn btn-danger">Logout</a>
            </div>
        </div>
    </nav>

    <div class="container">
        <div class="page-header">
            <h2>Manage Discount Settings</h2>
            <p>Configure discount limits for different user roles</p>
        </div>

        <?php if (!empty($message)): ?>
            <div class="alert alert-success"><?php echo htmlspecialchars($message); ?></div>
        <?php endif; ?>
        <?php if (!empty($error)): ?>
            <div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>

        <div class="form-section">
            <form method="POST" action="">
                <div class="form-group">
                    <label for="role">Select Role</label>
                    <select id="role" name="role" required onchange="loadCurrentSettings()">
                        <option value="">-- Choose Role --</option>
                        <option value="admin">Admin</option>
                        <option value="staff">Staff</option>
                    </select>
                </div>

                <div class="form-group">
                    <label for="max_percentage">Maximum Discount Percentage (%)</label>
                    <input type="number" id="max_percentage" name="max_percentage" min="0" max="100" step="0.01" required>
                    <small class="form-text">Maximum percentage discount allowed (0-100%)</small>
                </div>

                <div class="form-group">
                    <label for="max_amount">Maximum Discount Amount (₦)</label>
                    <input type="number" id="max_amount" name="max_amount" min="0" step="0.01" required>
                    <small class="form-text">Maximum fixed amount discount allowed</small>
                </div>

                <button type="submit" class="btn btn-primary">Update Settings</button>
            </form>
        </div>

        <!-- Current Settings Display -->
        <div class="table-section">
            <h3>Current Discount Settings</h3>
            <table class="table">
                <thead>
                    <tr>
                        <th>Role</th>
                        <th>Max Discount %</th>
                        <th>Max Discount Amount</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach (['admin', 'staff'] as $role): ?>
                    <tr>
                        <td><?php echo ucfirst($role); ?></td>
                        <td><?php echo isset($discount_settings[$role]) ? $discount_settings[$role]['max_discount_percentage'] . '%' : '0%'; ?></td>
                        <td><?php echo isset($discount_settings[$role]) ? formatCurrency($discount_settings[$role]['max_discount_amount']) : formatCurrency(0); ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <footer class="footer">
        <p>&copy; 2026 Mini Supermarket POS System. All rights reserved.</p>
    </footer>

    <script>
        const discountSettings = <?php echo json_encode($discount_settings); ?>;

        function loadCurrentSettings() {
            const role = document.getElementById('role').value;
            if (role && discountSettings[role]) {
                document.getElementById('max_percentage').value = discountSettings[role].max_discount_percentage;
                document.getElementById('max_amount').value = discountSettings[role].max_discount_amount;
            } else {
                document.getElementById('max_percentage').value = '';
                document.getElementById('max_amount').value = '';
            }
        }
    </script>
</body>
</html>
