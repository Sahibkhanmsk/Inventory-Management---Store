<?php
$host = 'localhost';
$username = 'root';
$password = '';

try {
    // Connect without database
    $pdo = new PDO("mysql:host=$host", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    echo "Connected to MySQL server successfully.<br>";

    // Create Database
    $pdo->exec("CREATE DATABASE IF NOT EXISTS rocell_inventory");
    echo "Database 'rocell_inventory' checked/created successfully.<br>";

    // Select Database
    $pdo->exec("USE rocell_inventory");

    // Read SQL file
    $sqlFile = 'database.sql';
    if (file_exists($sqlFile)) {
        $sql = file_get_contents($sqlFile);
        
        // Execute SQL commands
        // Note: generic PDO::exec might fail on multiple statements depending on driver settings, 
        // but typically standard MySQL drivers support it if emulated prepares are on or just exec.
        // A safer way for multiple statements in a raw dump is to split them or use mysqli::multi_query.
        // Let's try PDO exec first, or split by ';' if needed.
        
        $pdo->exec($sql);
        echo "Database tables imported successfully from database.sql.<br>";
        echo "<h2 style='color:green'>Setup Complete! You can now <a href='index.php'>Login here</a></h2>";
    } else {
        echo "Error: database.sql file not found!";
    }

} catch (PDOException $e) {
    die("DB Error: " . $e->getMessage());
}
?>
