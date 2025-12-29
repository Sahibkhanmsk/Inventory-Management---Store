<?php
require_once 'config.php';
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_SILENT);

// Create Stock Table
$sql = "CREATE TABLE IF NOT EXISTS stock (
    id INT AUTO_INCREMENT PRIMARY KEY,
    tile_id INT NOT NULL,
    total_boxes INT DEFAULT 0,
    sqft_per_box DECIMAL(10, 2) DEFAULT 0.00,
    total_sqft DECIMAL(10, 2) DEFAULT 0.00,
    last_updated TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (tile_id) REFERENCES tiles(id) ON DELETE CASCADE
)";

try {
    $pdo->exec($sql);
    echo "Table 'stock' created successfully.<br>";

    // Auto-populate stock table for existing tiles if missing
    $tiles = $pdo->query("SELECT id FROM tiles")->fetchAll(PDO::FETCH_COLUMN);
    $stmt = $pdo->prepare("INSERT INTO stock (tile_id, total_boxes, sqft_per_box, total_sqft) VALUES (?, 0, 0, 0)");
    
    foreach ($tiles as $tid) {
        $check = $pdo->query("SELECT count(*) FROM stock WHERE tile_id = $tid")->fetchColumn();
        if ($check == 0) {
            $stmt->execute([$tid]);
            echo "Initialized stock record for Tile ID: $tid<br>";
        }
    }

} catch (PDOException $e) {
    echo "Error: " . $e->getMessage();
}
?>
