<?php
require_once 'config.php';
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_SILENT);

// Add columns to 'tiles' table
try {
    $cols = $pdo->query("SHOW COLUMNS FROM tiles")->fetchAll(PDO::FETCH_COLUMN);

    if (!in_array('brand', $cols)) {
        $pdo->exec("ALTER TABLE tiles ADD COLUMN brand VARCHAR(50) DEFAULT 'Rocell' AFTER id");
        echo "Added 'brand'<br>";
    }

    if (!in_array('cost_price', $cols)) {
        $pdo->exec("ALTER TABLE tiles ADD COLUMN cost_price DECIMAL(10, 2) DEFAULT 0.00 AFTER price");
        echo "Added 'cost_price'<br>";
    }

    if (!in_array('tax_rate', $cols)) {
        $pdo->exec("ALTER TABLE tiles ADD COLUMN tax_rate DECIMAL(5, 2) DEFAULT 0.00 AFTER cost_price");
        echo "Added 'tax_rate'<br>";
    }

    if (!in_array('sqft_per_box', $cols)) {
        $pdo->exec("ALTER TABLE tiles ADD COLUMN sqft_per_box DECIMAL(10, 2) DEFAULT 0.00 AFTER color");
        echo "Added 'sqft_per_box' to Master<br>";
    }
    
    if (!in_array('image', $cols)) {
        $pdo->exec("ALTER TABLE tiles ADD COLUMN image VARCHAR(255) AFTER tile_name");
        echo "Added 'image'<br>";
    }

    echo "Tile Master Schema Updated.";

} catch (PDOException $e) {
    echo "Error: " . $e->getMessage();
}
?>
