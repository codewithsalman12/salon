<?php
require_once 'config/db.php';

$pdo = Database::getInstance();

try {
    // Create gallery table if it doesn't exist
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS gallery (
            id INT PRIMARY KEY AUTO_INCREMENT,
            page VARCHAR(50) NOT NULL,
            title VARCHAR(255),
            image_path VARCHAR(255) NOT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        )
    ");
    
    // Create gallery image directory if it doesn't exist
    $gallery_dir = __DIR__ . '/assets/images/gallery';
    if (!is_dir($gallery_dir)) {
        mkdir($gallery_dir, 0755, true);
    }
    
    echo "<h2 style='color: green;'>✓ Gallery table created successfully!</h2>";
    echo "<p>You can now access the gallery manager at: <a href='admin/gallery.php'>/admin/gallery.php</a></p>";
    echo "<p>Go to <a href='admin/'>admin panel</a> to manage your gallery.</p>";
    
} catch (PDOException $e) {
    echo "<h2 style='color: red;'>✗ Error: " . htmlspecialchars($e->getMessage()) . "</h2>";
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Gallery Setup - Luxury Salon</title>
    <style>
        body { font-family: Arial, sans-serif; padding: 2rem; background: #f5f5f5; }
        h2 { margin: 1rem 0; }
        p { margin: 0.5rem 0; color: #666; }
        a { color: #8A6FDF; text-decoration: none; }
        a:hover { text-decoration: underline; }
    </style>
</head>
<body>
    <h1>Luxury Salon - Gallery Setup</h1>
</body>
</html>
