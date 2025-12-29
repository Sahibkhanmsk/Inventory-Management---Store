<?php
require_once 'config.php';

// disable exception for flow control on checks
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_SILENT);

// 1. Rename table
$check = $pdo->query("SHOW TABLES LIKE 'products'");
if ($check && $check->rowCount() > 0) {
    echo "Renaming products to tiles...<br>";
    $pdo->exec("RENAME TABLE products TO tiles");
}

// 2. Rename columns
$check = $pdo->query("SHOW COLUMNS FROM tiles LIKE 'sku'");
if ($check && $check->rowCount() > 0) {
    echo "Changing sku to tile_code...<br>";
    $pdo->exec("ALTER TABLE tiles CHANGE sku tile_code VARCHAR(50) NOT NULL UNIQUE");
}

$check = $pdo->query("SHOW COLUMNS FROM tiles LIKE 'name'");
if ($check && $check->rowCount() > 0) {
    echo "Changing name to tile_name...<br>";
    $pdo->exec("ALTER TABLE tiles CHANGE name tile_name VARCHAR(100) NOT NULL");
}

// 3. Add columns
$cols = $pdo->query("SHOW COLUMNS FROM tiles")->fetchAll(PDO::FETCH_COLUMN);

if (!in_array('size', $cols)) {
    echo "Adding size...<br>";
    $pdo->exec("ALTER TABLE tiles ADD COLUMN size VARCHAR(50) AFTER tile_name");
}

if (!in_array('finish', $cols)) {
    echo "Adding finish...<br>";
    $pdo->exec("ALTER TABLE tiles ADD COLUMN finish VARCHAR(50) AFTER size");
}

if (!in_array('color', $cols)) {
    echo "Adding color...<br>";
    $pdo->exec("ALTER TABLE tiles ADD COLUMN color VARCHAR(50) AFTER finish");
}

echo "Done.";
?>
