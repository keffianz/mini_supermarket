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
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Receipt - <?php echo htmlspecialchars($invoice['invoice_number']); ?></title>
    <style>
        body {
            font-family: 'Courier New', monospace;
            font-size: 12px;
            line-height: 1.2;
            margin: 0;
            padding: 10px;
            max-width: 300px;
            margin: 0 auto;
        }
        .receipt {
            text-align: center;
        }
        .header {
            border-bottom: 1px dashed #000;
            padding-bottom: 10px;
            margin-bottom: 10px;
        }
        .business-name {
            font-size: 14px;
            font-weight: bold;
            margin-bottom: 5px;
        }
        .business-info {
            font-size: 10px;
            margin-bottom: 5px;
        }
        .invoice-title {
            font-size: 13px;
            font-weight: bold;
            margin: 10px 0;
        }
        .info-row {
            display: flex;
            justify-content: space-between;
            margin-bottom: 3px;
        }
        .items {
            border-top: 1px dashed #000;
            border-bottom: 1px dashed #000;
            padding: 5px 0;
            margin: 10px 0;
        }
        .item-row {
            display: flex;
            justify-content: space-between;
            margin-bottom: 3px;
            font-size: 11px;
        }
        .item-name {
            flex: 2;
            text-align: left;
        }
        .item-qty {
            flex: 1;
            text-align: center;
        }
        .item-price {
            flex: 1;
            text-align: right;
        }
        .summary {
            border-top: 1px dashed #000;
            padding-top: 5px;
        }
        .summary-row {
            display: flex;
            justify-content: space-between;
            margin-bottom: 3px;
            font-size: 11px;
        }
        .total {
            font-weight: bold;
            font-size: 13px;
            border-top: 1px solid #000;
            padding-top: 5px;
            margin-top: 5px;
        }
        .amount-words {
            font-size: 10px;
            text-align: center;
            margin: 10px 0;
            font-style: italic;
        }
        .footer {
            text-align: center;
            font-size: 10px;
            margin-top: 15px;
            border-top: 1px dashed #000;
            padding-top: 10px;
        }
        .no-print {
            display: none;
        }
        @media print {
            body {
                max-width: none;
                margin: 0;
                padding: 5px;
            }
            .no-print {
                display: none !important;
            }
        }
    </style>
</head>
<body>
    <div class="receipt">
        <div class="header">
            <div class="business-name">MINI SUPERMARKET</div>
            <div class="business-info">123 Main Street, Lagos, Nigeria</div>
            <div class="business-info">Phone: +234 123 456 7890</div>
            <div class="business-info">Email: info@minisupermarket.com</div>
        </div>

        <div class="invoice-title">INVOICE RECEIPT</div>

        <div class="info-row">
            <span>Invoice #:</span>
            <span><?php echo htmlspecialchars($invoice['invoice_number']); ?></span>
        </div>
        <div class="info-row">
            <span>Date:</span>
            <span><?php echo date('d/m/Y H:i', strtotime($invoice['created_at'])); ?></span>
        </div>
        <div class="info-row">
            <span>Print Time:</span>
            <span><?php echo date('d/m/Y H:i'); ?> (Nigeria Time)</span>
        </div>
        <div class="info-row">
            <span>Staff:</span>
            <span><?php echo htmlspecialchars($invoice['staff_name']); ?></span>
        </div>
        <?php if (!empty($invoice['customer_name'])): ?>
        <div class="info-row">
            <span>Customer:</span>
            <span><?php echo htmlspecialchars($invoice['customer_name']); ?></span>
        </div>
        <?php endif; ?>
        <?php if (!empty($invoice['customer_phone'])): ?>
        <div class="info-row">
            <span>Phone:</span>
            <span><?php echo htmlspecialchars($invoice['customer_phone']); ?></span>
        </div>
        <?php endif; ?>

        <div class="items">
            <div class="item-row" style="font-weight: bold; border-bottom: 1px dashed #000; padding-bottom: 3px; margin-bottom: 5px;">
                <span class="item-name">Item</span>
                <span class="item-qty">Qty</span>
                <span class="item-price">Amount</span>
            </div>
            <?php
            $item_count = 0;
            while ($item = $items->fetch_assoc()):
                $item_count++;
            ?>
            <div class="item-row">
                <span class="item-name"><?php echo htmlspecialchars(substr($item['product_name'], 0, 15)); ?> (<?php echo ucfirst($item['sale_type']); ?>)</span>
                <span class="item-qty"><?php echo $item['quantity']; ?></span>
                <span class="item-price">₦<?php echo number_format($item['line_total'], 2); ?></span>
            </div>
            <?php endwhile; ?>
        </div>

        <div class="summary">
            <div class="summary-row">
                <span>Items:</span>
                <span><?php echo $item_count; ?></span>
            </div>
            <div class="summary-row">
                <span>Subtotal:</span>
                <span>₦<?php echo number_format($invoice['subtotal'], 2); ?></span>
            </div>
            <?php if ($invoice['total_discount'] > 0): ?>
            <div class="summary-row">
                <span>Discount:</span>
                <span>-₦<?php echo number_format($invoice['total_discount'], 2); ?></span>
            </div>
            <?php endif; ?>
            <div class="summary-row">
                <span>VAT (7.5%):</span>
                <span>₦<?php echo number_format($invoice['vat'], 2); ?></span>
            </div>
            <div class="summary-row total">
                <span>TOTAL:</span>
                <span>₦<?php echo number_format($invoice['net_payable'], 2); ?></span>
            </div>
        </div>

        <div class="amount-words">
            Amount: <?php echo numberToWords(round($invoice['net_payable'])); ?> Naira Only
        </div>

        <div class="footer">
            <div>Thank you for your patronage!</div>
            <div>Goods sold are not returnable</div>
            <div>Visit us again soon!</div>
        </div>

        <div class="no-print" style="margin-top: 20px; text-align: center;">
            <button onclick="window.print();" style="padding: 10px 20px; margin: 5px;">Print Receipt</button>
            <button onclick="window.location='pos.php';" style="padding: 10px 20px; margin: 5px;">Back to POS</button>
        </div>
    </div>

    <script>
        // Auto-print and then redirect back to POS
        window.onload = function() {
            window.print();
            setTimeout(function(){
                window.location = 'pos.php?message=' + encodeURIComponent('Invoice completed and receipt printed successfully.');
            }, 1000);
        };
    </script>
</body>
</html>
