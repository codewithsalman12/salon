<?php
require_once 'config/db.php';

$pdo = Database::getInstance();

try {
    // Check if is_featured column exists
    $stmt = $pdo->query("SHOW COLUMNS FROM users LIKE 'is_featured'");
    $column_exists = $stmt->fetch();
    
    if ($column_exists) {
        echo "<h2 style='color: green;'>✓ Column 'is_featured' already exists!</h2>";
    } else {
        echo "<p>Adding 'is_featured' column to users table...</p>";
        
        // Add the column
        $pdo->exec("ALTER TABLE users ADD COLUMN is_featured BOOLEAN DEFAULT FALSE AFTER is_active");
        
        echo "<h2 style='color: green;'>✓ Successfully added 'is_featured' column!</h2>";
        echo "<p>You can now delete this file and use the admin panel normally.</p>";
    }
} catch (PDOException $e) {
    echo "<h2 style='color: red;'>✗ Error: " . htmlspecialchars($e->getMessage()) . "</h2>";
    echo "<p>Please contact your administrator.</p>";
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Setup - Luxury Salon</title>
    <style>
        body { font-family: Arial, sans-serif; padding: 2rem; background: #f5f5f5; }
        h2 { margin: 1rem 0; }
        p { margin: 0.5rem 0; color: #666; }
    </style>
</head>
<body>
    <h1>Luxury Salon Setup</h1>
</body>
</html>
