<?php
require_once 'config.php';

try {
    $pdo->beginTransaction();

    // 1. Rename table products to tiles
    // We check if 'products' exists first to avoid errors on re-run
    $stmt = $pdo->query("SHOW TABLES LIKE 'products'");
    if ($stmt->rowCount() > 0) {
        $pdo->exec("RENAME TABLE products TO tiles");
        echo "Renamed 'products' table to 'tiles'.<br>";
    }

    // 2. Alter columns to match requests
    // Check if column 'sku' exists to rename it
    $stmt = $pdo->query("SHOW COLUMNS FROM tiles LIKE 'sku'");
    if ($stmt->rowCount() > 0) {
        $pdo->exec("ALTER TABLE tiles CHANGE sku tile_code VARCHAR(50) NOT NULL UNIQUE");
        echo "Changed 'sku' to 'tile_code'.<br>";
    }

    $stmt = $pdo->query("SHOW COLUMNS FROM tiles LIKE 'name'");
    if ($stmt->rowCount() > 0) {
        $pdo->exec("ALTER TABLE tiles CHANGE name tile_name VARCHAR(100) NOT NULL");
        echo "Changed 'name' to 'tile_name'.<br>";
    }

    // 3. Add new columns if not exist
    $cols = $pdo->query("SHOW COLUMNS FROM tiles")->fetchAll(PDO::FETCH_COLUMN);

    if (!in_array('size', $cols)) {
        $pdo->exec("ALTER TABLE tiles ADD COLUMN size VARCHAR(50) AFTER tile_name");
        echo "Added 'size' column.<br>";
    }
    if (!in_array('finish', $cols)) {
        $pdo->exec("ALTER TABLE tiles ADD COLUMN finish VARCHAR(50) AFTER size");
        echo "Added 'finish' column.<br>";
    }
    if (!in_array('color', $cols)) {
        $pdo->exec("ALTER TABLE tiles ADD COLUMN color VARCHAR(50) AFTER finish");
        echo "Added 'color' column.<br>";
    }

    // Update transactions table to reference 'tiles' (foreign key mostly just works on ID, but let's be safe technically the FK constraint name might persist but that's fine for now)
    
    $pdo->commit();
    echo "<h2 style='color:green'>Database Updated Successfully to 'tiles' Schema!</h2>";

} catch (PDOException $e) {
    $pdo->rollBack();
    die("Error updating database: " . $e->getMessage());
}
?>
