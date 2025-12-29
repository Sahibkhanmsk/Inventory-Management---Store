<?php
require_once 'config.php';
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_SILENT);

// Update Role Enum
try {
    // Modify column to support new roles
    $sql = "ALTER TABLE users MODIFY COLUMN role ENUM('admin', 'store_manager', 'sales_executive', 'accountant') DEFAULT 'sales_executive'";
    $pdo->exec($sql);
    echo "Updated 'role' column in 'users' table.<br>";

    // Create dummy users for testing if they don't exist
    $users = [
        ['manager', 'manager123', 'store_manager'],
        ['sales', 'sales123', 'sales_executive'],
        ['accountant', 'acc123', 'accountant']
    ];

    foreach ($users as $u) {
        $stmt = $pdo->prepare("SELECT count(*) FROM users WHERE username = ?");
        $stmt->execute([$u[0]]);
        if ($stmt->fetchColumn() == 0) {
            $hash = password_hash($u[1], PASSWORD_DEFAULT);
            $ins = $pdo->prepare("INSERT INTO users (username, password, role) VALUES (?, ?, ?)");
            $ins->execute([$u[0], $hash, $u[2]]);
            echo "Created user: {$u[0]} ({$u[2]})<br>";
        }
    }

} catch (PDOException $e) {
    echo "Error: " . $e->getMessage();
}
?>
