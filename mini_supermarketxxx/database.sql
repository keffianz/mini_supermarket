-- Mini Supermarket POS System Database
-- Database and tables for complete POS system

-- Create database
CREATE DATABASE IF NOT EXISTS mini_supermarket;
USE mini_supermarket;

-- Users table: stores admin and staff credentials
CREATE TABLE IF NOT EXISTS users (
    id INT PRIMARY KEY AUTO_INCREMENT,
    username VARCHAR(50) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    role ENUM('admin', 'staff') NOT NULL DEFAULT 'staff',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Products table: all products and their pricing/stock info
CREATE TABLE IF NOT EXISTS products (
    id INT PRIMARY KEY AUTO_INCREMENT,
    product_name VARCHAR(100) NOT NULL,
    stock_pieces INT NOT NULL DEFAULT 0,
    unit_price DECIMAL(10, 2) NOT NULL,
    roll_price DECIMAL(10, 2) NOT NULL,
    carton_price DECIMAL(10, 2) NOT NULL,
    units_per_roll INT NOT NULL,
    rolls_per_carton INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Sales table: records all sales transactions (legacy - kept for backward compatibility)
CREATE TABLE IF NOT EXISTS sales (
    id INT PRIMARY KEY AUTO_INCREMENT,
    product_id INT NOT NULL,
    staff_id INT NOT NULL,
    sale_type ENUM('piece', 'roll', 'carton') NOT NULL,
    quantity_entered INT NOT NULL,
    pieces_removed INT NOT NULL,
    total_price DECIMAL(10, 2) NOT NULL,
    sale_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (product_id) REFERENCES products(id),
    FOREIGN KEY (staff_id) REFERENCES users(id)
);

-- Invoices table: records invoice-based sales
CREATE TABLE IF NOT EXISTS invoices (
    id INT PRIMARY KEY AUTO_INCREMENT,
    invoice_number VARCHAR(20) UNIQUE NOT NULL,
    staff_id INT NOT NULL,
    customer_name VARCHAR(100),
    customer_phone VARCHAR(20),
    total_quantity INT NOT NULL DEFAULT 0,
    subtotal DECIMAL(10, 2) NOT NULL DEFAULT 0.00,
    total_discount DECIMAL(10, 2) NOT NULL DEFAULT 0.00,
    vat DECIMAL(10, 2) NOT NULL DEFAULT 0.00,
    net_payable DECIMAL(10, 2) NOT NULL DEFAULT 0.00,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (staff_id) REFERENCES users(id)
);

-- Invoice items table: records individual items in each invoice
CREATE TABLE IF NOT EXISTS invoice_items (
    id INT PRIMARY KEY AUTO_INCREMENT,
    invoice_id INT NOT NULL,
    product_id INT NOT NULL,
    sale_type ENUM('piece', 'roll', 'carton') NOT NULL,
    quantity INT NOT NULL,
    unit_price DECIMAL(10, 2) NOT NULL,
    discount DECIMAL(10, 2) NOT NULL DEFAULT 0.00,
    line_total DECIMAL(10, 2) NOT NULL,
    FOREIGN KEY (invoice_id) REFERENCES invoices(id) ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES products(id)
);

-- Discount settings table: controls discount limits per role
CREATE TABLE IF NOT EXISTS discount_settings (
    id INT PRIMARY KEY AUTO_INCREMENT,
    role ENUM('admin', 'staff') NOT NULL,
    max_discount_percentage DECIMAL(5, 2) NOT NULL DEFAULT 0.00,
    max_discount_amount DECIMAL(10, 2) NOT NULL DEFAULT 0.00,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY unique_role (role)
);

-- Sample data: Create admin user (password: admin1)
-- Hash generated with: password_hash('admin1', PASSWORD_BCRYPT)
INSERT INTO users (username, password, role) VALUES 
('admin', '$2y$10$dUVU0zJJbV1cVLkLhEHhQuu3M3yI1RjO1KJVLwcvvLEMrjDqfLJVW', 'admin');

-- Sample data: Create staff users (password: staff1 and staff2)
-- Hashes generated with: password_hash('staff1', PASSWORD_BCRYPT) and password_hash('staff2', PASSWORD_BCRYPT)
INSERT INTO users (username, password, role) VALUES 
('staff1', '$2y$10$rBo2J8E8MKk5VE5C3R7xq.5/oRD7R8cQqz6cRJ9U0pZQq5m8qQAqm', 'staff'),
('staff2', '$2y$10$VJ7Q2zR8k3p8K6mJ9L5nKuu0V4eU8vWqR3L7j0OlM5a2H8bJ4aFNe', 'staff');

-- Sample products
INSERT INTO products (product_name, stock_pieces, unit_price, roll_price, carton_price, units_per_roll, rolls_per_carton) VALUES
('Milo Sachet', 240, 5.00, 50.00, 500.00, 12, 10),
('Nescafe Sachet', 180, 3.50, 35.00, 350.00, 10, 10),
('Sugar Cube', 500, 1.50, 15.00, 150.00, 10, 10),
('Salt Pouch', 150, 2.00, 20.00, 200.00, 10, 10),
('Rice (1kg)', 100, 25.00, 250.00, 2500.00, 10, 10);

-- Sample discount settings
INSERT INTO discount_settings (role, max_discount_percentage, max_discount_amount) VALUES
('admin', 50.00, 10000.00),
('staff', 10.00, 1000.00);

-- Create indexes for faster queries
CREATE INDEX idx_product_id ON sales(product_id);
CREATE INDEX idx_staff_id ON sales(staff_id);
CREATE INDEX idx_sale_date ON sales(sale_date);
CREATE INDEX idx_username ON users(username);
CREATE INDEX idx_invoice_staff_id ON invoices(staff_id);
CREATE INDEX idx_invoice_created_at ON invoices(created_at);
CREATE INDEX idx_invoice_items_invoice_id ON invoice_items(invoice_id);
CREATE INDEX idx_invoice_items_product_id ON invoice_items(product_id);
