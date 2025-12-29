<?php
require_once 'config.php';
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_SILENT);

try {
    // 1. Update Customers Table
    $cols = $pdo->query("SHOW COLUMNS FROM customers")->fetchAll(PDO::FETCH_COLUMN);
    if (!in_array('project_name', $cols)) {
        $pdo->exec("ALTER TABLE customers ADD COLUMN project_name VARCHAR(150) AFTER address");
        echo "Added 'project_name' to customers.<br>";
    }

    // 2. Update Sales Table for Dues tracking
    $s_cols = $pdo->query("SHOW COLUMNS FROM sales")->fetchAll(PDO::FETCH_COLUMN);
    if (!in_array('due_amount', $s_cols)) {
        $pdo->exec("ALTER TABLE sales ADD COLUMN paid_amount DECIMAL(10, 2) DEFAULT 0.00 AFTER total_amount");
        $pdo->exec("ALTER TABLE sales ADD COLUMN due_amount DECIMAL(10, 2) DEFAULT 0.00 AFTER paid_amount");
        
        // Update existing sales (Assume Cash = Paid, others might be credit? For now assume all past are Paid)
        $pdo->exec("UPDATE sales SET paid_amount = total_amount, due_amount = 0");
        
        echo "Added payment tracking columns to sales.<br>";
    }

    // 3. Customer Payments Table (For settling dues)
    $pdo->exec("CREATE TABLE IF NOT EXISTS customer_payments (
        id INT AUTO_INCREMENT PRIMARY KEY,
        customer_id INT NOT NULL,
        sale_id INT DEFAULT NULL, -- Optional linking to specific invoice
        amount DECIMAL(10, 2) NOT NULL,
        payment_date DATE NOT NULL,
        method ENUM('Cash', 'Card', 'Transfer', 'Cheque') DEFAULT 'Cash',
        note TEXT,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (customer_id) REFERENCES customers(id),
        FOREIGN KEY (sale_id) REFERENCES sales(id)
    )");
    echo "Created 'customer_payments' table.<br>";

    echo "Customer Module Schema Updated.";

} catch (PDOException $e) {
    echo "Error: " . $e->getMessage();
}
?>
