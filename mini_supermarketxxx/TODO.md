# Invoice-Based POS Upgrade TODO List

## 1. Database Extension
- [x] Add `invoices` table (id, invoice_number, staff_id, customer_name, customer_phone, total_quantity, subtotal, total_discount, vat, net_payable, created_at)
- [x] Add `invoice_items` table (id, invoice_id, product_id, sale_type, quantity, unit_price, discount, line_total)
- [x] Add `discount_settings` table (id, role, max_discount_percentage, max_discount_amount)
- [x] Update database.sql with new tables and sample data

## 2. Update POS Page (pos.php)
- [x] Convert to multi-item invoice interface with table for products
- [x] Add customer name/phone fields
- [x] Dynamic adding/removing products, auto-calculations
- [x] Subtotal, discount, VAT, net payable sections
- [x] Update JavaScript for multi-item handling

## 3. Rewrite process_sale.php to process_invoice.php
- [x] Handle multiple items, validate all stocks
- [x] Server-side calculations, insert invoice and items
- [x] Update stock for all items
- [x] Generate invoice numbers (INV-2026-XXXXX)

## 4. Update sales_history.php
- [x] Display invoices instead of individual sales
- [x] Click invoice to view full details
- [x] Update queries to use invoices table

## 5. Update receipt.php
- [x] Print full invoice with all items, customer info
- [x] Thermal-style layout
- [x] Amount in words

## 6. Update admin_dashboard.php
- [x] Update statistics to use invoices table
- [x] Update queries for total sales, revenue

## 7. Add Discount Management in Admin
- [x] Add discount settings page for admin
- [x] Enforce discount limits in POS

## Testing & Verification
- [x] Test invoice creation, stock updates, calculations
- [x] Verify printable receipts
- [x] Ensure security (staff can't exceed discount limits)
