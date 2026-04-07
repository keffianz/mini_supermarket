<?php
/**
 * Process Sale API Handler
 * Handles POS sales with strict validation and security
 * - Verifies stock availability
 * - Auto-calculates prices based on sale type
 * - Records sale in database
 * - Updates stock
 */

require '../includes/db_connect.php';
require '../includes/session.php';

// Must be staff and logged in
requireStaff();

// Only accept POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("HTTP/1.0 405 Method Not Allowed");
    exit("Invalid request method");
}

$error = "";
$success = false;

// Get and validate input
$product_id = intval($_POST['product_id'] ?? 0);
$quantity = intval($_POST['quantity'] ?? 0);
$sale_type = $_POST['sale_type'] ?? '';
$staff_id = $_SESSION['user_id'];

// Validate input
if ($product_id <= 0 || $quantity <= 0 || !in_array($sale_type, ['piece', 'roll', 'carton'])) {
    $error = "Invalid product or quantity.";
} else {
    // Get product details
    $product_result = $conn->query("SELECT * FROM products WHERE id = $product_id");
    
    if ($product_result->num_rows === 0) {
        $error = "Product not found.";
    } else {
        $product = $product_result->fetch_assoc();
        
        // Calculate pieces to be removed from stock
        $pieces_removed = 0;
        $total_price = 0;

        if ($sale_type === 'piece') {
            $pieces_removed = $quantity;
            $total_price = $quantity * $product['unit_price'];
        } elseif ($sale_type === 'roll') {
            $pieces_removed = $quantity * $product['units_per_roll'];
            $total_price = $quantity * $product['roll_price'];
        } elseif ($sale_type === 'carton') {
            $pieces_removed = $quantity * $product['units_per_roll'] * $product['rolls_per_carton'];
            $total_price = $quantity * $product['carton_price'];
        }

        // CHECK: Verify sufficient stock before proceeding
        if ($pieces_removed > $product['stock_pieces']) {
            $error = "Insufficient stock available. Available: " . $product['stock_pieces'] . " pieces, Required: " . $pieces_removed . " pieces.";
        } else {
            // All checks passed - proceed with sale
            // Start transaction for data consistency
            $conn->begin_transaction();

            try {
                // 1. Record the sale
                $sql = "INSERT INTO sales (product_id, staff_id, sale_type, quantity_entered, pieces_removed, total_price) 
                        VALUES (?, ?, ?, ?, ?, ?)";
                $stmt = $conn->prepare($sql);
                
                if (!$stmt) {
                    throw new Exception("Prepare failed: " . $conn->error);
                }

                // Types: product_id (i), staff_id (i), sale_type (s), quantity_entered (i), pieces_removed (i), total_price (d)
                $stmt->bind_param("iisiid", $product_id, $staff_id, $sale_type, $quantity, $pieces_removed, $total_price);

                if (!$stmt->execute()) {
                    throw new Exception("Sale recording failed: " . $stmt->error);
                }

                // Capture inserted sale id for receipt printing
                $sale_id = $stmt->insert_id;
                $stmt->close();

                // 2. Update product stock
                $new_stock = $product['stock_pieces'] - $pieces_removed;
                $update_sql = "UPDATE products SET stock_pieces = ? WHERE id = ?";
                $update_stmt = $conn->prepare($update_sql);

                if (!$update_stmt) {
                    throw new Exception("Prepare failed: " . $conn->error);
                }

                $update_stmt->bind_param("ii", $new_stock, $product_id);

                if (!$update_stmt->execute()) {
                    throw new Exception("Stock update failed: " . $update_stmt->error);
                }

                $update_stmt->close();

                // Commit transaction
                $conn->commit();
                $success = true;

                // On success redirect to printable receipt
                header("Location: ../receipt.php?sale_id=" . urlencode($sale_id));
                exit();

            } catch (Exception $e) {
                // Rollback on error
                $conn->rollback();
                $error = "Sale failed: " . $e->getMessage();
            }
        }
    }
}

// Redirect back with appropriate message
if ($success) {
    header("Location: ../pos.php?message=" . urlencode("Sale completed successfully! " . $product['product_name'] . " sold. Remaining stock: " . $new_stock . " pieces."));
} else {
    header("Location: ../pos.php?error=" . urlencode($error));
}
exit();
?>
