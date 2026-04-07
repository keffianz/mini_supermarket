<?php
/**
 * Process Invoice API Handler
 * Handles invoice-based sales with multiple products
 * - Validates all items and stock availability
 * - Generates invoice numbers
 * - Records invoice and items in database
 * - Updates stock for all products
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
$customer_name = trim($_POST['customer_name'] ?? '');
$customer_phone = trim($_POST['customer_phone'] ?? '');
$invoice_items_json = $_POST['invoice_items'] ?? '';
$total_quantity = intval($_POST['total_quantity'] ?? 0);
$subtotal = floatval($_POST['subtotal'] ?? 0);
$total_discount = floatval($_POST['total_discount'] ?? 0);
$vat = floatval($_POST['vat'] ?? 0);
$net_payable = floatval($_POST['net_payable'] ?? 0);
$staff_id = $_SESSION['user_id'];

// Validate input
if (empty($invoice_items_json) || $total_quantity <= 0 || $net_payable <= 0) {
    $error = "Invalid invoice data.";
} else {
    // Decode invoice items
    $invoice_items = json_decode($invoice_items_json, true);
    if (json_last_error() !== JSON_ERROR_NONE || empty($invoice_items)) {
        $error = "Invalid invoice items data.";
    } else {
        // Validate all products and stock
        $stock_errors = [];
        $total_pieces_to_remove = 0;

        foreach ($invoice_items as $item) {
            $product_id = intval($item['product_id']);
            $quantity = intval($item['quantity']);
            $sale_type = $item['sale_type'];

            // Get product details
            $product_result = $conn->query("SELECT * FROM products WHERE id = $product_id");
            if ($product_result->num_rows === 0) {
                $stock_errors[] = "Product not found.";
                continue;
            }

            $product = $product_result->fetch_assoc();

            // Calculate pieces to be removed
            $pieces_removed = 0;
            if ($sale_type === 'piece') {
                $pieces_removed = $quantity;
            } elseif ($sale_type === 'roll') {
                $pieces_removed = $quantity * $product['units_per_roll'];
            } elseif ($sale_type === 'carton') {
                $pieces_removed = $quantity * $product['units_per_roll'] * $product['rolls_per_carton'];
            }

            // Check stock
            if ($pieces_removed > $product['stock_pieces']) {
                $stock_errors[] = "Insufficient stock for {$product['product_name']}. Available: {$product['stock_pieces']} pieces, Required: {$pieces_removed} pieces.";
            }

            $total_pieces_to_remove += $pieces_removed;
        }

        if (!empty($stock_errors)) {
            $error = implode(" ", $stock_errors);
        } else {
            // Generate invoice number
            $current_year = date('Y');
            $sql = "SELECT COUNT(*) as count FROM invoices WHERE YEAR(created_at) = YEAR(CURRENT_DATE)";
            $result = $conn->query($sql);
            $invoice_count = $result->fetch_assoc()['count'] + 1;
            $invoice_number = sprintf("INV-%s-%04d", $current_year, $invoice_count);

            // All checks passed - proceed with invoice creation
            $conn->begin_transaction();

            try {
                // 1. Insert invoice
                $invoice_sql = "INSERT INTO invoices (invoice_number, staff_id, customer_name, customer_phone, total_quantity, subtotal, total_discount, vat, net_payable)
                               VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)";
                $invoice_stmt = $conn->prepare($invoice_sql);

                if (!$invoice_stmt) {
                    throw new Exception("Prepare failed: " . $conn->error);
                }

                $invoice_stmt->bind_param("sisssdddd", $invoice_number, $staff_id, $customer_name, $customer_phone, $total_quantity, $subtotal, $total_discount, $vat, $net_payable);

                if (!$invoice_stmt->execute()) {
                    throw new Exception("Invoice creation failed: " . $invoice_stmt->error);
                }

                $invoice_id = $invoice_stmt->insert_id;
                $invoice_stmt->close();

                // 2. Insert invoice items
                $item_sql = "INSERT INTO invoice_items (invoice_id, product_id, sale_type, quantity, unit_price, discount, line_total)
                            VALUES (?, ?, ?, ?, ?, ?, ?)";
                $item_stmt = $conn->prepare($item_sql);

                if (!$item_stmt) {
                    throw new Exception("Prepare failed: " . $conn->error);
                }

                foreach ($invoice_items as $item) {
                    $product_id = intval($item['product_id']);
                    $sale_type = $item['sale_type'];
                    $quantity = intval($item['quantity']);
                    $unit_price = floatval($item['unit_price']);
                    $discount = floatval($item['discount']);
                    $line_total = floatval($item['line_total']);

                    $item_stmt->bind_param("iisdddd", $invoice_id, $product_id, $sale_type, $quantity, $unit_price, $discount, $line_total);

                    if (!$item_stmt->execute()) {
                        throw new Exception("Invoice item insertion failed: " . $item_stmt->error);
                    }
                }

                $item_stmt->close();

                // 3. Update product stock
                foreach ($invoice_items as $item) {
                    $product_id = intval($item['product_id']);
                    $quantity = intval($item['quantity']);
                    $sale_type = $item['sale_type'];

                    // Get product details again
                    $product_result = $conn->query("SELECT * FROM products WHERE id = $product_id");
                    $product = $product_result->fetch_assoc();

                    // Calculate pieces to remove
                    $pieces_removed = 0;
                    if ($sale_type === 'piece') {
                        $pieces_removed = $quantity;
                    } elseif ($sale_type === 'roll') {
                        $pieces_removed = $quantity * $product['units_per_roll'];
                    } elseif ($sale_type === 'carton') {
                        $pieces_removed = $quantity * $product['units_per_roll'] * $product['rolls_per_carton'];
                    }

                    $new_stock = $product['stock_pieces'] - $pieces_removed;
                    $update_sql = "UPDATE products SET stock_pieces = ? WHERE id = ?";
                    $update_stmt = $conn->prepare($update_sql);
                    $update_stmt->bind_param("ii", $new_stock, $product_id);

                    if (!$update_stmt->execute()) {
                        throw new Exception("Stock update failed: " . $update_stmt->error);
                    }
                    $update_stmt->close();
                }

                // Commit transaction
                $conn->commit();
                $success = true;

                // On success redirect to printable receipt
                header("Location: ../print_receipt.php?invoice_id=" . urlencode($invoice_id));
                exit();

            } catch (Exception $e) {
                // Rollback on error
                $conn->rollback();
                $error = "Invoice creation failed: " . $e->getMessage();
            }
        }
    }
}

// Redirect back with error message
if (!$success) {
    header("Location: ../pos.php?error=" . urlencode($error));
}
exit();
?>
