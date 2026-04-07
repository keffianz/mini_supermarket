require 'includes/db_connect.php';
require 'includes/session.php';

// Ensure user is staff and logged in
requireStaff();

$sale_id = intval($_GET['sale_id'] ?? 0);
if ($sale_id <= 0) {
    header("Location: pos.php?error=" . urlencode('Invalid sale id.'));
    exit();
}

$sql = "SELECT s.*, p.product_name, p.unit_price, u.username AS staff_name
        FROM sales s
        LEFT JOIN products p ON s.product_id = p.id
        LEFT JOIN users u ON s.staff_id = u.id
        WHERE s.id = ? LIMIT 1";
$stmt = $conn->prepare($sql);
if (!$stmt) {
    header("Location: pos.php?error=" . urlencode('Unable to prepare receipt query.'));
    exit();
}
$stmt->bind_param('i', $sale_id);
$stmt->execute();
$result = $stmt->get_result();
if ($result->num_rows === 0) {
    $stmt->close();
    header("Location: pos.php?error=" . urlencode('Sale not found.'));
    exit();
}
$sale = $result->fetch_assoc();
$stmt->close();

// Render a simple printable receipt and auto-trigger print
?>
=======
<?php
require 'includes/db_connect.php';
require 'includes/session.php';

// Ensure user is staff and logged in
requireStaff();

$invoice_id = intval($_GET['invoice_id'] ?? 0);
if ($invoice_id <= 0) {
    header("Location: pos.php?error=" . urlencode('Invalid invoice id.'));
    exit();
}

// Get invoice details
$sql = "SELECT i.*, u.username AS staff_name
        FROM invoices i
        LEFT JOIN users u ON i.staff_id = u.id
        WHERE i.id = ? AND i.staff_id = ? LIMIT 1";
$stmt = $conn->prepare($sql);
if (!$stmt) {
    header("Location: pos.php?error=" . urlencode('Unable to prepare receipt query.'));
    exit();
}
$stmt->bind_param('ii', $invoice_id, $_SESSION['user_id']);
$stmt->execute();
$result = $stmt->get_result();
if ($result->num_rows === 0) {
    $stmt->close();
    header("Location: pos.php?error=" . urlencode('Invoice not found or access denied.'));
    exit();
}
$invoice = $result->fetch_assoc();
$stmt->close();

// Get invoice items
$items_sql = "SELECT ii.*, p.product_name
              FROM invoice_items ii
              LEFT JOIN products p ON ii.product_id = p.id
              WHERE ii.invoice_id = ?
              ORDER BY ii.id";
$items_stmt = $conn->prepare($items_sql);
$items_stmt->bind_param('i', $invoice_id);
$items_stmt->execute();
$items = $items_stmt->get_result();
$items_stmt->close();

// Function to convert number to words
function numberToWords($number) {
    $words = array(
        0 => 'Zero', 1 => 'One', 2 => 'Two', 3 => 'Three', 4 => 'Four', 5 => 'Five',
        6 => 'Six', 7 => 'Seven', 8 => 'Eight', 9 => 'Nine', 10 => 'Ten',
        11 => 'Eleven', 12 => 'Twelve', 13 => 'Thirteen', 14 => 'Fourteen', 15 => 'Fifteen',
        16 => 'Sixteen', 17 => 'Seventeen', 18 => 'Eighteen', 19 => 'Nineteen', 20 => 'Twenty',
        30 => 'Thirty', 40 => 'Forty', 50 => 'Fifty', 60 => 'Sixty', 70 => 'Seventy',
        80 => 'Eighty', 90 => 'Ninety'
    );

    if ($number < 21) {
        return $words[$number];
    } elseif ($number < 100) {
        $tens = floor($number / 10) * 10;
        $units = $number % 10;
        return $words[$tens] . ($units ? ' ' . $words[$units] : '');
    } elseif ($number < 1000) {
        $hundreds = floor($number / 100);
        $remainder = $number % 100;
        return $words[$hundreds] . ' Hundred' . ($remainder ? ' ' . numberToWords($remainder) : '');
    } else {
        return number_format($number); // For larger numbers, just format
    }
}

// Render a thermal-style printable receipt and auto-trigger print
?>
