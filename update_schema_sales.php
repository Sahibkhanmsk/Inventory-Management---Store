<?php
require_once 'config.php';
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_SILENT);

// 1. Create Customers Table
$sql = "CREATE TABLE IF NOT EXISTS customers (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    phone VARCHAR(20),
    address TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)";
$pdo->exec($sql);
echo "Table 'customers' created.<br>";

// 2. Create Sales Table
$sql = "CREATE TABLE IF NOT EXISTS sales (
    id INT AUTO_INCREMENT PRIMARY KEY,
    invoice_no VARCHAR(20) NOT NULL UNIQUE,
    customer_id INT,
    sale_date DATE NOT NULL,
    total_amount DECIMAL(10, 2) NOT NULL,
    payment_mode ENUM('Cash', 'Card', 'Transfer', 'Cheque') DEFAULT 'Cash',
    created_by INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (created_by) REFERENCES users(id),
    FOREIGN KEY (customer_id) REFERENCES customers(id)
)";
$pdo->exec($sql);
echo "Table 'sales' created.<br>";

// 3. Create Sale Items Table (To link Sale -> Tiles)
$sql = "CREATE TABLE IF NOT EXISTS sale_items (
    id INT AUTO_INCREMENT PRIMARY KEY,
    sale_id INT NOT NULL,
    tile_id INT NOT NULL,
    quantity_boxes INT NOT NULL,
    subtotal DECIMAL(10, 2) NOT NULL,
    FOREIGN KEY (sale_id) REFERENCES sales(id) ON DELETE CASCADE,
    FOREIGN KEY (tile_id) REFERENCES tiles(id)
)";
$pdo->exec($sql);
echo "Table 'sale_items' created.<br>";

// Insert a default Walk-in Customer
$check = $pdo->query("SELECT count(*) FROM customers WHERE name='Walk-in Customer'")->fetchColumn();
if ($check == 0) {
    $pdo->exec("INSERT INTO customers (name, phone) VALUES ('Walk-in Customer', '-')");
    echo "Added default 'Walk-in Customer'.<br>";
}

echo "<h2 style='color:green'>Sales & Billing Schema Setup Complete!</h2>";
?>
