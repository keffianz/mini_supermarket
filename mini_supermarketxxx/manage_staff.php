<?php
/**
 * Manage Staff
 * Admin page to add and manage staff user accounts
 */

require 'includes/db_connect.php';
require 'includes/session.php';

requireAdmin();

$message = "";
$error = "";

// Handle staff addition/update
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action'])) {
    $action = $_POST['action'];
    $username = sanitize($_POST['username'] ?? '', $conn);
    $password = $_POST['password'] ?? '';

    if (empty($username) || empty($password)) {
        $error = "Username and password are required.";
    } else if (strlen($password) < 6) {
        $error = "Password must be at least 6 characters.";
    } else {
        if ($action == 'add') {
            // Check if username exists
            $check = $conn->query("SELECT id FROM users WHERE username = '$username'");
            if ($check->num_rows > 0) {
                $error = "Username already exists.";
            } else {
                $hashed_password = hashPassword($password);
                $sql = "INSERT INTO users (username, password, role) VALUES (?, ?, 'staff')";
                $stmt = $conn->prepare($sql);
                $stmt->bind_param("ss", $username, $hashed_password);
                
                if ($stmt->execute()) {
                    $message = "Staff account created successfully!";
                } else {
                    $error = "Error creating account: " . $conn->error;
                }
                $stmt->close();
            }
        }
    }
}

// Handle delete
if (isset($_GET['delete'])) {
    $staff_id = intval($_GET['delete']);
    $sql = "DELETE FROM users WHERE id=? AND role='staff'";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $staff_id);
    
    if ($stmt->execute()) {
        $message = "Staff member deleted successfully!";
    } else {
        $error = "Error deleting staff: " . $conn->error;
    }
    $stmt->close();
}

// Get all staff
$staff = $conn->query("SELECT id, username, created_at FROM users WHERE role = 'staff' ORDER BY created_at DESC");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Staff - Admin</title>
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
            <h2>Add New Staff Member</h2>
        </div>

        <!-- Alert Messages -->
        <?php if (!empty($message)): ?>
            <div class="alert alert-success"><?php echo htmlspecialchars($message); ?></div>
        <?php endif; ?>
        <?php if (!empty($error)): ?>
            <div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>

        <!-- Staff Form -->
        <div class="form-section">
            <form method="POST" action="">
                <input type="hidden" name="action" value="add">

                <div class="form-row">
                    <div class="form-group">
                        <label for="username">Username</label>
                        <input type="text" id="username" name="username" required placeholder="e.g., staff3">
                        <small>Must be unique</small>
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="password">Password</label>
                        <input type="password" id="password" name="password" required placeholder="Minimum 6 characters">
                        <small>At least 6 characters</small>
                    </div>
                </div>

                <button type="submit" class="btn btn-primary">Create Staff Account</button>
            </form>
        </div>

        <!-- Staff List -->
        <div class="table-section">
            <h3>Current Staff Members</h3>
            <?php if ($staff->num_rows > 0): ?>
                <table class="table">
                    <thead>
                        <tr>
                            <th>Username</th>
                            <th>Created Date</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($member = $staff->fetch_assoc()): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($member['username']); ?></td>
                            <td><?php echo date('Y-m-d H:i', strtotime($member['created_at'])); ?></td>
                            <td>
                                <a href="?delete=<?php echo $member['id']; ?>" class="btn btn-small btn-danger" onclick="return confirm('Delete this staff member?')">Delete</a>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <p>No staff members found.</p>
            <?php endif; ?>
        </div>
    </div>

    <footer class="footer">
        <p>&copy; 2026 Mini Supermarket POS System. All rights reserved.</p>
    </footer>
</body>
</html>
