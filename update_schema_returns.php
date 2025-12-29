<?php
require_once 'config.php';
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_SILENT);

try {
    // 1. Returns Table (Common for Sales & Purchase returns?)
    // Better to keep separate or type column.
    
    // Sales Return Table
    $pdo->exec("CREATE TABLE IF NOT EXISTS sales_returns (
        id INT AUTO_INCREMENT PRIMARY KEY,
        return_no VARCHAR(20) NOT NULL,
        sale_id INT NOT NULL,
        return_date DATE NOT NULL,
        total_refund DECIMAL(10, 2) NOT NULL DEFAULT 0.00,
        reason TEXT,
        created_by INT,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (sale_id) REFERENCES sales(id),
        FOREIGN KEY (created_by) REFERENCES users(id)
    )");
    
    // Sales Return Items
    $pdo->exec("CREATE TABLE IF NOT EXISTS sales_return_items (
        id INT AUTO_INCREMENT PRIMARY KEY,
        return_id INT NOT NULL,
        tile_id INT NOT NULL,
        quantity_boxes INT NOT NULL,
        refund_amount DECIMAL(10, 2) NOT NULL,
        condition_status ENUM('good', 'damaged') DEFAULT 'good', -- if good, add to stock. if damaged, discard.
        FOREIGN KEY (return_id) REFERENCES sales_returns(id),
        FOREIGN KEY (tile_id) REFERENCES tiles(id)
    )");

    echo "Returns Schema Created.";

} catch (PDOException $e) {
    echo "Error: " . $e->getMessage();
}
?>
