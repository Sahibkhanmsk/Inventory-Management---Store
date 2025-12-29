<?php
require_once 'config.php';
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_SILENT);

try {
    // 1. Create Warehouses Table
    $pdo->exec("CREATE TABLE IF NOT EXISTS warehouses (
        id INT AUTO_INCREMENT PRIMARY KEY,
        name VARCHAR(50) NOT NULL,
        location VARCHAR(100),
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )");
    
    // Insert defaults if empty
    $chk = $pdo->query("SELECT count(*) FROM warehouses")->fetchColumn();
    if ($chk == 0) {
        $pdo->exec("INSERT INTO warehouses (name, location) VALUES ('Showroom', 'Main Floor'), ('Godown', 'Back Storage')");
        echo "Added warehouses: Showroom, Godown.<br>";
    }

    // 2. Update Stock Table for Warehouse Support
    // We need to drop existing index/primary key if it was just tile_id unique?
    // Previously we just had a unique stock entry per tile. Now we need one per tile per warehouse.
    
    // First, add warehouse_id
    $cols = $pdo->query("SHOW COLUMNS FROM stock")->fetchAll(PDO::FETCH_COLUMN);
    if (!in_array('warehouse_id', $cols)) {
        $pdo->exec("ALTER TABLE stock ADD COLUMN warehouse_id INT DEFAULT 1 AFTER id");
        $pdo->exec("ALTER TABLE stock ADD FOREIGN KEY (warehouse_id) REFERENCES warehouses(id)");
        echo "Added warehouse_id to stock.<br>";
    }

    // 3. Add Min Stock Alert to Tiles (Global alert level)
    $tile_cols = $pdo->query("SHOW COLUMNS FROM tiles")->fetchAll(PDO::FETCH_COLUMN);
    if (!in_array('min_stock_alert', $tile_cols)) {
        $pdo->exec("ALTER TABLE tiles ADD COLUMN min_stock_alert INT DEFAULT 50 AFTER stock_quantity");
        echo "Added min_stock_alert to tiles.<br>";
    }

    // 4. Create Adjustments Table (For Damaged / Corrections)
    $pdo->exec("CREATE TABLE IF NOT EXISTS inventory_adjustments (
        id INT AUTO_INCREMENT PRIMARY KEY,
        tile_id INT NOT NULL,
        warehouse_id INT NOT NULL,
        type ENUM('damage', 'loss', 'correction', 'transfer') NOT NULL,
        quantity_boxes INT NOT NULL,
        reason TEXT,
        adjusted_by INT,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (tile_id) REFERENCES tiles(id),
        FOREIGN KEY (warehouse_id) REFERENCES warehouses(id),
        FOREIGN KEY (adjusted_by) REFERENCES users(id)
    )");
    echo "Created inventory_adjustments table.<br>";

    echo "<h2 style='color:green'>Stock Management Module Upgraded!</h2>";

} catch (PDOException $e) {
    echo "Error: " . $e->getMessage();
}
?>
