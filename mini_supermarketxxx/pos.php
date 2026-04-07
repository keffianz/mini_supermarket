<?php
/**
 * Point of Sale (POS) Page - Invoice Based
 * Staff page for creating invoices with multiple products
 * Stock and prices are protected from manipulation
 */

require 'includes/db_connect.php';
require 'includes/session.php';

requireStaff();

$message = "";
$error = "";

// Get all products for dropdown
$products = $conn->query("SELECT id, product_name, stock_pieces, unit_price, roll_price, carton_price, units_per_roll, rolls_per_carton FROM products ORDER BY product_name");

// Get discount settings for current user role
$role = $_SESSION['role'];
$discount_sql = "SELECT max_discount_percentage, max_discount_amount FROM discount_settings WHERE role = ?";
$discount_stmt = $conn->prepare($discount_sql);
$discount_stmt->bind_param("s", $role);
$discount_stmt->execute();
$discount_result = $discount_stmt->get_result();
$discount_settings = $discount_result->fetch_assoc();
$discount_stmt->close();

$max_discount_percentage = $discount_settings['max_discount_percentage'] ?? 0;
$max_discount_amount = $discount_settings['max_discount_amount'] ?? 0;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>POS - Mini Supermarket</title>
    <link rel="stylesheet" href="css/styles.css">
</head>
<body>
    <!-- Navigation Bar -->
    <nav class="navbar">
        <div class="nav-container">
            <h1>Mini Supermarket - POS</h1>
            <div class="nav-links">
                <span>Welcome, <?php echo htmlspecialchars($_SESSION['username']); ?></span>
                <a href="sales_history.php" class="btn btn-secondary">My Sales</a>
                <a href="logout.php" class="btn btn-danger">Logout</a>
            </div>
        </div>
    </nav>

    <div class="container pos-container">
        <div class="pos-main">
            <!-- Sales Form -->
            <div class="sales-form-section">
                <h2>Process Sale</h2>

                <?php if (!empty($message)): ?>
                    <div class="alert alert-success"><?php echo htmlspecialchars($message); ?></div>
                <?php endif; ?>
                <?php if (!empty($error)): ?>
                    <div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div>
                <?php endif; ?>

                <form method="POST" action="api/process_invoice.php" id="invoiceForm">
                    <!-- Customer Information -->
                    <div class="customer-info-section">
                        <h3>Customer Information (Optional)</h3>
                        <div class="form-row">
                            <div class="form-group">
                                <label for="customerName">Customer Name</label>
                                <input type="text" id="customerName" name="customer_name" placeholder="Enter customer name">
                            </div>
                            <div class="form-group">
                                <label for="customerPhone">Phone Number</label>
                                <input type="tel" id="customerPhone" name="customer_phone" placeholder="Enter phone number">
                            </div>
                        </div>
                    </div>

                    <!-- Add Product Section -->
                    <div class="add-product-section">
                        <h3>Add Product to Invoice</h3>
                        <div class="form-row">
                            <div class="form-group">
                                <label for="product">Select Product</label>
                                <select id="product" onchange="updateProductInfo()">
                                    <option value="">-- Choose Product --</option>
                                    <?php
                                    $products->data_seek(0);
                                    while ($product = $products->fetch_assoc()):
                                    ?>
                                        <option value="<?php echo $product['id']; ?>"
                                            data-name="<?php echo htmlspecialchars($product['product_name']); ?>"
                                            data-unit-price="<?php echo $product['unit_price']; ?>"
                                            data-roll-price="<?php echo $product['roll_price']; ?>"
                                            data-carton-price="<?php echo $product['carton_price']; ?>"
                                            data-stock="<?php echo $product['stock_pieces']; ?>"
                                            data-units-per-roll="<?php echo $product['units_per_roll']; ?>"
                                            data-rolls-per-carton="<?php echo $product['rolls_per_carton']; ?>">
                                            <?php echo htmlspecialchars($product['product_name']); ?> (Stock: <?php echo $product['stock_pieces']; ?> pcs)
                                        </option>
                                    <?php endwhile; ?>
                                </select>
                            </div>
                            <div class="form-group">
                                <label for="saleType">Sale Type</label>
                                <select id="saleType" onchange="updatePrice()">
                                    <option value="">-- Select --</option>
                                    <option value="piece">Piece</option>
                                    <option value="roll">Roll</option>
                                    <option value="carton">Carton</option>
                                </select>
                            </div>
                            <div class="form-group">
                                <label for="quantity">Quantity</label>
                                <input type="number" id="quantity" min="1" onchange="updatePrice()" oninput="updatePrice()">
                            </div>
                            <div class="form-group">
                                <label for="discount">Discount (₦)</label>
                                <input type="number" id="discount" min="0" step="0.01" onchange="updatePrice()" oninput="updatePrice()">
                            </div>
                        </div>

                        <!-- Product Information Display -->
                        <div id="productInfo" class="product-info" style="display:none;">
                            <h4>Product Details</h4>
                            <div class="info-grid">
                                <div><label>Unit Price:</label><p id="unitPrice">₦0.00</p></div>
                                <div><label>Roll Price:</label><p id="rollPrice">₦0.00</p></div>
                                <div><label>Carton Price:</label><p id="cartonPrice">₦0.00</p></div>
                                <div><label>Available Stock:</label><p id="availableStock">0 pcs</p></div>
                            </div>
                        </div>

                        <div class="form-group">
                            <label for="lineTotal">Line Total (Auto-Calculated)</label>
                            <input type="text" id="lineTotal" readonly value="₦0.00" class="readonly-field">
                        </div>

                        <button type="button" class="btn btn-secondary" onclick="addToInvoice()">Add to Invoice</button>
                    </div>

                    <!-- Invoice Items Table -->
                    <div class="invoice-items-section">
                        <h3>Invoice Items</h3>
                        <div class="table-responsive">
                            <table id="invoiceTable" class="table">
                                <thead>
                                    <tr>
                                        <th>Product</th>
                                        <th>Sale Type</th>
                                        <th>Unit Price</th>
                                        <th>Quantity</th>
                                        <th>Discount</th>
                                        <th>Line Total</th>
                                        <th>Action</th>
                                    </tr>
                                </thead>
                                <tbody id="invoiceItems">
                                    <!-- Items will be added here -->
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <!-- Invoice Summary -->
                    <div class="invoice-summary">
                        <h3>Invoice Summary</h3>
                        <div class="summary-grid">
                            <div class="summary-item">
                                <label>Total Quantity:</label>
                                <span id="totalQuantity">0</span>
                            </div>
                            <div class="summary-item">
                                <label>Subtotal:</label>
                                <span id="subtotal">₦0.00</span>
                            </div>
                            <div class="summary-item">
                                <label>Total Discount:</label>
                                <span id="totalDiscount">₦0.00</span>
                            </div>
                            <div class="summary-item">
                                <label>VAT (7.5%):</label>
                                <span id="vat">₦0.00</span>
                            </div>
                            <div class="summary-item total">
                                <label>Net Payable:</label>
                                <span id="netPayable">₦0.00</span>
                            </div>
                        </div>
                    </div>

                    <!-- Hidden inputs for form submission -->
                    <input type="hidden" id="invoiceItemsData" name="invoice_items" value="">
                    <input type="hidden" id="totalQuantityData" name="total_quantity" value="0">
                    <input type="hidden" id="subtotalData" name="subtotal" value="0">
                    <input type="hidden" id="totalDiscountData" name="total_discount" value="0">
                    <input type="hidden" id="vatData" name="vat" value="0">
                    <input type="hidden" id="netPayableData" name="net_payable" value="0">

                    <button type="submit" class="btn btn-primary btn-block" id="completeSaleBtn" disabled>Complete Sale & Print Receipt</button>
                </form>
            </div>
        </div>

        <!-- Calculator Section -->
        <div class="calculator-section">
            <h3>📱 Calculator</h3>
            <p class="small-text">For calculating customer change</p>
            
            <input type="text" id="calcDisplay" class="calc-display" readonly value="0">
            
            <div class="calc-grid">
                <button class="calc-btn" onclick="calcAppend('7')">7</button>
                <button class="calc-btn" onclick="calcAppend('8')">8</button>
                <button class="calc-btn" onclick="calcAppend('9')">9</button>
                <button class="calc-btn calc-operator" onclick="calcAppend('/')">÷</button>

                <button class="calc-btn" onclick="calcAppend('4')">4</button>
                <button class="calc-btn" onclick="calcAppend('5')">5</button>
                <button class="calc-btn" onclick="calcAppend('6')">6</button>
                <button class="calc-btn calc-operator" onclick="calcAppend('*')">×</button>

                <button class="calc-btn" onclick="calcAppend('1')">1</button>
                <button class="calc-btn" onclick="calcAppend('2')">2</button>
                <button class="calc-btn" onclick="calcAppend('3')">3</button>
                <button class="calc-btn calc-operator" onclick="calcAppend('-')">−</button>

                <button class="calc-btn" onclick="calcAppend('0')">0</button>
                <button class="calc-btn" onclick="calcAppend('.')">.</button>
                <button class="calc-btn calc-operator" onclick="calcAppend('+')">+</button>
                <button class="calc-btn calc-operator" onclick="calcEquals()">=</button>

                <button class="calc-btn btn-danger" style="grid-column: 1/-1;" onclick="calcClear()">Clear</button>
            </div>
        </div>
    </div>

    <footer class="footer">
        <p>&copy; 2026 Mini Supermarket POS System. All rights reserved.</p>
    </footer>

    <script>
        // Global variables for invoice management
        let invoiceItems = [];
        const maxDiscountPercentage = <?php echo $max_discount_percentage; ?>;
        const maxDiscountAmount = <?php echo $max_discount_amount; ?>;

        // Calculator functions
        let calcExpression = '';

        function calcAppend(value) {
            calcExpression += value;
            document.getElementById('calcDisplay').value = calcExpression;
        }

        function calcEquals() {
            try {
                calcExpression = eval(calcExpression);
                document.getElementById('calcDisplay').value = calcExpression;
            } catch (e) {
                document.getElementById('calcDisplay').value = 'Error';
            }
        }

        function calcClear() {
            calcExpression = '';
            document.getElementById('calcDisplay').value = '0';
        }

        // Product info functions
        function updateProductInfo() {
            const select = document.getElementById('product');
            const selectedOption = select.options[select.selectedIndex];
            const productInfo = document.getElementById('productInfo');

            if (select.value) {
                document.getElementById('unitPrice').textContent = '₦' + parseFloat(selectedOption.dataset.unitPrice).toFixed(2);
                document.getElementById('rollPrice').textContent = '₦' + parseFloat(selectedOption.dataset.rollPrice).toFixed(2);
                document.getElementById('cartonPrice').textContent = '₦' + parseFloat(selectedOption.dataset.cartonPrice).toFixed(2);
                document.getElementById('availableStock').textContent = selectedOption.dataset.stock + ' pcs';
                productInfo.style.display = 'block';
                updatePrice();
            } else {
                productInfo.style.display = 'none';
            }
        }

        function updatePrice() {
            const select = document.getElementById('product');
            const selectedOption = select.options[select.selectedIndex];
            const quantity = parseInt(document.getElementById('quantity').value) || 0;
            const saleType = document.getElementById('saleType').value;
            const discount = parseFloat(document.getElementById('discount').value) || 0;

            if (!select.value || !saleType || quantity <= 0) {
                document.getElementById('lineTotal').value = '₦0.00';
                return;
            }

            let unitPrice = 0;
            if (saleType === 'piece') {
                unitPrice = parseFloat(selectedOption.dataset.unitPrice);
            } else if (saleType === 'roll') {
                unitPrice = parseFloat(selectedOption.dataset.rollPrice);
            } else if (saleType === 'carton') {
                unitPrice = parseFloat(selectedOption.dataset.cartonPrice);
            }

            const lineTotal = (quantity * unitPrice) - discount;
            document.getElementById('lineTotal').value = '₦' + lineTotal.toFixed(2);
        }

        function addToInvoice() {
            const select = document.getElementById('product');
            const selectedOption = select.options[select.selectedIndex];
            const saleType = document.getElementById('saleType').value;
            const quantity = parseInt(document.getElementById('quantity').value) || 0;
            const discount = parseFloat(document.getElementById('discount').value) || 0;

            if (!select.value || !saleType || quantity <= 0) {
                alert('Please select a product, sale type, and enter quantity.');
                return;
            }

            // Check if product already exists in invoice
            const existingIndex = invoiceItems.findIndex(item => item.product_id == select.value && item.sale_type === saleType);
            if (existingIndex !== -1) {
                alert('This product with the same sale type is already in the invoice. Please remove it first or change the sale type.');
                return;
            }

            // Validate discount limits
            if (discount > maxDiscountAmount) {
                alert(`Discount cannot exceed ₦${maxDiscountAmount.toFixed(2)} for your role.`);
                return;
            }

            let unitPrice = 0;
            if (saleType === 'piece') {
                unitPrice = parseFloat(selectedOption.dataset.unitPrice);
            } else if (saleType === 'roll') {
                unitPrice = parseFloat(selectedOption.dataset.rollPrice);
            } else if (saleType === 'carton') {
                unitPrice = parseFloat(selectedOption.dataset.cartonPrice);
            }

            const lineTotal = (quantity * unitPrice) - discount;

            const item = {
                product_id: select.value,
                product_name: selectedOption.dataset.name,
                sale_type: saleType,
                unit_price: unitPrice,
                quantity: quantity,
                discount: discount,
                line_total: lineTotal
            };

            invoiceItems.push(item);
            updateInvoiceTable();
            updateInvoiceSummary();

            // Clear form
            document.getElementById('product').value = '';
            document.getElementById('saleType').value = '';
            document.getElementById('quantity').value = '';
            document.getElementById('discount').value = '';
            document.getElementById('lineTotal').value = '₦0.00';
            document.getElementById('productInfo').style.display = 'none';
        }

        function removeFromInvoice(index) {
            invoiceItems.splice(index, 1);
            updateInvoiceTable();
            updateInvoiceSummary();
        }

        function updateInvoiceTable() {
            const tbody = document.getElementById('invoiceItems');
            tbody.innerHTML = '';

            invoiceItems.forEach((item, index) => {
                const row = document.createElement('tr');
                row.innerHTML = `
                    <td>${item.product_name}</td>
                    <td>${item.sale_type.charAt(0).toUpperCase() + item.sale_type.slice(1)}</td>
                    <td>₦${item.unit_price.toFixed(2)}</td>
                    <td>${item.quantity}</td>
                    <td>₦${item.discount.toFixed(2)}</td>
                    <td>₦${item.line_total.toFixed(2)}</td>
                    <td><button type="button" class="btn btn-danger btn-sm" onclick="removeFromInvoice(${index})">Remove</button></td>
                `;
                tbody.appendChild(row);
            });
        }

        function updateInvoiceSummary() {
            let totalQuantity = 0;
            let subtotal = 0;
            let totalDiscount = 0;

            invoiceItems.forEach(item => {
                totalQuantity += item.quantity;
                subtotal += item.unit_price * item.quantity;
                totalDiscount += item.discount;
            });

            const vat = (subtotal - totalDiscount) * 0.075;
            const netPayable = subtotal - totalDiscount + vat;

            document.getElementById('totalQuantity').textContent = totalQuantity;
            document.getElementById('subtotal').textContent = '₦' + subtotal.toFixed(2);
            document.getElementById('totalDiscount').textContent = '₦' + totalDiscount.toFixed(2);
            document.getElementById('vat').textContent = '₦' + vat.toFixed(2);
            document.getElementById('netPayable').textContent = '₦' + netPayable.toFixed(2);

            // Update hidden inputs
            document.getElementById('invoiceItemsData').value = JSON.stringify(invoiceItems);
            document.getElementById('totalQuantityData').value = totalQuantity;
            document.getElementById('subtotalData').value = subtotal.toFixed(2);
            document.getElementById('totalDiscountData').value = totalDiscount.toFixed(2);
            document.getElementById('vatData').value = vat.toFixed(2);
            document.getElementById('netPayableData').value = netPayable.toFixed(2);

            // Enable/disable complete sale button
            document.getElementById('completeSaleBtn').disabled = invoiceItems.length === 0;
        }
    </script>
</body>
</html>
