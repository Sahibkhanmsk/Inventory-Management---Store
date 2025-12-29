<?php
require_once 'config.php';
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_SILENT);

try {
    // Add warehouse_id to purchases if missing
    $cols = $pdo->query("SHOW COLUMNS FROM purchases")->fetchAll(PDO::FETCH_COLUMN);

    if (!in_array('warehouse_id', $cols)) {
        $pdo->exec("ALTER TABLE purchases ADD COLUMN warehouse_id INT DEFAULT 1 AFTER supplier_id");
        $pdo->exec("ALTER TABLE purchases ADD FOREIGN KEY (warehouse_id) REFERENCES warehouses(id)");
        echo "Added 'warehouse_id' to purchases.<br>";
    }
    
    // Check if 'received_by' or similar is needed? created_by is there.

    echo "Purchase Schema Updated.";

} catch (PDOException $e) {
    echo "Error: " . $e->getMessage();
}
?>
