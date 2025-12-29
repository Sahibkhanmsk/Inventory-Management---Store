<?php
require_once 'config.php';
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_SILENT);

try {
    // 1. Update Sales Table for New Billing Features
    $cols = $pdo->query("SHOW COLUMNS FROM sales")->fetchAll(PDO::FETCH_COLUMN);

    if (!in_array('type', $cols)) {
        $pdo->exec("ALTER TABLE sales ADD COLUMN type ENUM('invoice', 'quotation') DEFAULT 'invoice' AFTER id");
        echo "Added 'type' (Invoice/Quotation)<br>";
    }
    
    if (!in_array('warehouse_id', $cols)) {
        $pdo->exec("ALTER TABLE sales ADD COLUMN warehouse_id INT DEFAULT 1 AFTER customer_id");
        echo "Added 'warehouse_id'<br>";
    }

    if (!in_array('discount_percent', $cols)) {
        $pdo->exec("ALTER TABLE sales ADD COLUMN discount_percent DECIMAL(5,2) DEFAULT 0.00 AFTER total_amount");
        $pdo->exec("ALTER TABLE sales ADD COLUMN discount_amount DECIMAL(10,2) DEFAULT 0.00 AFTER discount_percent");
        echo "Added 'discount'<br>";
    }

    if (!in_array('tax_amount', $cols)) {
        $pdo->exec("ALTER TABLE sales ADD COLUMN tax_amount DECIMAL(10,2) DEFAULT 0.00 AFTER discount_amount");
        echo "Added 'tax_amount'<br>";
    }
    
    // Add Final Total (Total - Discount + Tax)
    if (!in_array('grand_total', $cols)) {
        $pdo->exec("ALTER TABLE sales ADD COLUMN grand_total DECIMAL(10,2) DEFAULT 0.00 AFTER tax_amount");
        // Update old records
        $pdo->exec("UPDATE sales SET grand_total = total_amount WHERE grand_total = 0");
    }

    echo "Billing Schema Updated Successfully.";

} catch (PDOException $e) {
    echo "Error: " . $e->getMessage();
}
?>
