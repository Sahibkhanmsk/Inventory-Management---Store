<?php
require_once 'config.php';

$username = 'admin';
$password = 'admin123';
$hash = password_hash($password, PASSWORD_DEFAULT);

try {
    // Check if user exists first
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM users WHERE username = ?");
    $stmt->execute([$username]);
    if ($stmt->fetchColumn() > 0) {
        $update = $pdo->prepare("UPDATE users SET password = ? WHERE username = ?");
        $update->execute([$hash, $username]);
        echo "Password for '$username' reset successfully to '$password'.<br>";
    } else {
        $insert = $pdo->prepare("INSERT INTO users (username, password, role) VALUES (?, ?, 'admin')");
        $insert->execute([$username, $hash]);
        echo "User '$username' created with password '$password'.<br>";
    }
    echo "Hash used: " . $hash;
} catch (PDOException $e) {
    echo "Error: " . $e->getMessage();
}
?>
