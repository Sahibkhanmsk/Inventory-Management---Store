<?php
require_once 'config.php';
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_SILENT);

try {
    // 1. Suppliers Table
    $pdo->exec("CREATE TABLE IF NOT EXISTS suppliers (
        id INT AUTO_INCREMENT PRIMARY KEY,
        name VARCHAR(100) NOT NULL,
        contact_person VARCHAR(100),
        phone VARCHAR(20),
        email VARCHAR(100),
        address TEXT,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )");
    echo "Table 'suppliers' created.<br>";

    // 2. Purchases Table (GRN - Goods Received Note)
    $pdo->exec("CREATE TABLE IF NOT EXISTS purchases (
        id INT AUTO_INCREMENT PRIMARY KEY,
        supplier_id INT NOT NULL,
        reference_no VARCHAR(50), -- Invoice No from Supplier
        purchase_date DATE NOT NULL,
        total_amount DECIMAL(10, 2) NOT NULL DEFAULT 0.00,
        paid_amount DECIMAL(10, 2) NOT NULL DEFAULT 0.00,
        status ENUM('pending', 'received') DEFAULT 'received',
        created_by INT,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (supplier_id) REFERENCES suppliers(id),
        FOREIGN KEY (created_by) REFERENCES users(id)
    )");
    echo "Table 'purchases' created.<br>";

    // 3. Purchase Items
    $pdo->exec("CREATE TABLE IF NOT EXISTS purchase_items (
        id INT AUTO_INCREMENT PRIMARY KEY,
        purchase_id INT NOT NULL,
        tile_id INT NOT NULL,
        quantity_boxes INT NOT NULL,
        unit_cost DECIMAL(10, 2) NOT NULL,
        subtotal DECIMAL(10, 2) NOT NULL,
        FOREIGN KEY (purchase_id) REFERENCES purchases(id) ON DELETE CASCADE,
        FOREIGN KEY (tile_id) REFERENCES tiles(id)
    )");
    echo "Table 'purchase_items' created.<br>";

    // 4. Supplier Payments (For tracking outstanding)
    $pdo->exec("CREATE TABLE IF NOT EXISTS supplier_payments (
        id INT AUTO_INCREMENT PRIMARY KEY,
        supplier_id INT NOT NULL,
        purchase_id INT DEFAULT NULL,
        amount DECIMAL(10, 2) NOT NULL,
        payment_date DATE NOT NULL,
        payment_method ENUM('Cash', 'Bank Transfer', 'Cheque') DEFAULT 'Bank Transfer',
        notes TEXT,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (supplier_id) REFERENCES suppliers(id),
        FOREIGN KEY (purchase_id) REFERENCES purchases(id)
    )");
    echo "Table 'supplier_payments' created.<br>";

    // Insert Dummy Supplier
    $chk = $pdo->query("SELECT count(*) FROM suppliers")->fetchColumn();
    if ($chk == 0) {
        $pdo->exec("INSERT INTO suppliers (name, contact_person, phone) VALUES ('Rocell Manufactory', 'Mr. Perera', '011-2345678')");
        echo "Added Dummy Supplier.<br>";
    }

    echo "<h2 style='color:green'>Supplier Module Schema Ready!</h2>";

} catch (PDOException $e) {
    echo "Error: " . $e->getMessage();
}
?>
