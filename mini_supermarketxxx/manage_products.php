<?php
/**
 * Manage Products
 * Admin page to add, edit, and view all products
 */

require 'includes/db_connect.php';
require 'includes/session.php';

requireAdmin();

$message = "";
$error = "";
$edit_id = null;
$edit_data = null;

// Handle product addition
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action'])) {
    $action = $_POST['action'];

    if ($action == 'add' || $action == 'edit') {
        $product_name = sanitize($_POST['product_name'] ?? '', $conn);
        $stock_pieces = intval($_POST['stock_pieces'] ?? 0);
        $unit_price = floatval($_POST['unit_price'] ?? 0);
        $roll_price = floatval($_POST['roll_price'] ?? 0);
        $carton_price = floatval($_POST['carton_price'] ?? 0);
        $units_per_roll = intval($_POST['units_per_roll'] ?? 1);
        $rolls_per_carton = intval($_POST['rolls_per_carton'] ?? 1);

        // Validate
        if (empty($product_name) || $stock_pieces < 0 || $unit_price <= 0 || $roll_price <= 0 || $carton_price <= 0) {
            $error = "Please fill all fields with valid values.";
        } else {
            if ($action == 'add') {
                // Add new product
                $sql = "INSERT INTO products (product_name, stock_pieces, unit_price, roll_price, carton_price, units_per_roll, rolls_per_carton) 
                        VALUES (?, ?, ?, ?, ?, ?, ?)";
                $stmt = $conn->prepare($sql);
                $stmt->bind_param("sidddii", $product_name, $stock_pieces, $unit_price, $roll_price, $carton_price, $units_per_roll, $rolls_per_carton);
                
                if ($stmt->execute()) {
                    $message = "Product added successfully!";
                } else {
                    $error = "Error adding product: " . $conn->error;
                }
                $stmt->close();
            } else {
                // Edit existing product
                $product_id = intval($_POST['product_id']);
                $sql = "UPDATE products SET product_name=?, stock_pieces=?, unit_price=?, roll_price=?, carton_price=?, units_per_roll=?, rolls_per_carton=? WHERE id=?";
                $stmt = $conn->prepare($sql);
                $stmt->bind_param("sidddiii", $product_name, $stock_pieces, $unit_price, $roll_price, $carton_price, $units_per_roll, $rolls_per_carton, $product_id);
                
                if ($stmt->execute()) {
                    $message = "Product updated successfully!";
                } else {
                    $error = "Error updating product: " . $conn->error;
                }
                $stmt->close();
            }
        }
    }
}

// Handle delete
if (isset($_GET['delete'])) {
    $product_id = intval($_GET['delete']);
    $sql = "DELETE FROM products WHERE id=?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $product_id);
    
    if ($stmt->execute()) {
        $message = "Product deleted successfully!";
    } else {
        $error = "Error deleting product: " . $conn->error;
    }
    $stmt->close();
}

// Handle edit request
if (isset($_GET['edit'])) {
    $edit_id = intval($_GET['edit']);
    $result = $conn->query("SELECT * FROM products WHERE id = $edit_id");
    $edit_data = $result->fetch_assoc();
}

// Get all products
$products = $conn->query("SELECT * FROM products ORDER BY product_name");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Products - Admin</title>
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
            <h2><?php echo $edit_id ? "Edit Product" : "Add New Product"; ?></h2>
            <a href="manage_products.php" class="btn btn-secondary">Clear</a>
        </div>

        <!-- Alert Messages -->
        <?php if (!empty($message)): ?>
            <div class="alert alert-success"><?php echo htmlspecialchars($message); ?></div>
        <?php endif; ?>
        <?php if (!empty($error)): ?>
            <div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>

        <!-- Product Form -->
        <div class="form-section">
            <form method="POST" action="">
                <input type="hidden" name="action" value="<?php echo $edit_id ? 'edit' : 'add'; ?>">
                <?php if ($edit_id): ?>
                    <input type="hidden" name="product_id" value="<?php echo $edit_id; ?>">
                <?php endif; ?>

                <div class="form-row">
                    <div class="form-group">
                        <label for="product_name">Product Name</label>
                        <input type="text" id="product_name" name="product_name" required value="<?php echo $edit_data['product_name'] ?? ''; ?>">
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="stock_pieces">Stock (Pieces)</label>
                        <input type="number" id="stock_pieces" name="stock_pieces" min="0" required value="<?php echo $edit_data['stock_pieces'] ?? 0; ?>">
                        <small>Total pieces in stock</small>
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="unit_price">Unit Price (₦)</label>
                        <input type="number" id="unit_price" name="unit_price" step="0.01" min="0" required value="<?php echo $edit_data['unit_price'] ?? 0; ?>">
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="units_per_roll">Units Per Roll</label>
                        <input type="number" id="units_per_roll" name="units_per_roll" min="1" required value="<?php echo $edit_data['units_per_roll'] ?? 1; ?>">
                    </div>
                    <div class="form-group">
                        <label for="roll_price">Roll Price (₦)</label>
                        <input type="number" id="roll_price" name="roll_price" step="0.01" min="0" required value="<?php echo $edit_data['roll_price'] ?? 0; ?>">
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="rolls_per_carton">Rolls Per Carton</label>
                        <input type="number" id="rolls_per_carton" name="rolls_per_carton" min="1" required value="<?php echo $edit_data['rolls_per_carton'] ?? 1; ?>">
                    </div>
                    <div class="form-group">
                        <label for="carton_price">Carton Price (₦)</label>
                        <input type="number" id="carton_price" name="carton_price" step="0.01" min="0" required value="<?php echo $edit_data['carton_price'] ?? 0; ?>">
                    </div>
                </div>

                <button type="submit" class="btn btn-primary"><?php echo $edit_id ? 'Update Product' : 'Add Product'; ?></button>
            </form>
        </div>

        <!-- Products Table -->
        <div class="table-section">
            <h3>All Products</h3>
            <table class="table">
                <thead>
                    <tr>
                        <th>Product Name</th>
                        <th>Stock (Pcs)</th>
                        <th>Unit Price</th>
                        <th>Roll Info</th>
                        <th>Carton Info</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($product = $products->fetch_assoc()): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($product['product_name']); ?></td>
                        <td><?php echo $product['stock_pieces']; ?></td>
                        <td><?php echo formatCurrency($product['unit_price']); ?></td>
                        <td>
                            <small><?php echo $product['units_per_roll']; ?> pcs/roll = <?php echo formatCurrency($product['roll_price']); ?></small>
                        </td>
                        <td>
                            <small><?php echo $product['rolls_per_carton']; ?> rolls/carton = <?php echo formatCurrency($product['carton_price']); ?></small>
                        </td>
                        <td>
                            <a href="?edit=<?php echo $product['id']; ?>" class="btn btn-small btn-info">Edit</a>
                            <a href="?delete=<?php echo $product['id']; ?>" class="btn btn-small btn-danger" onclick="return confirm('Delete this product?')">Delete</a>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>

    <footer class="footer">
        <p>&copy; 2026 Mini Supermarket POS System. All rights reserved.</p>
    </footer>
</body>
</html>
