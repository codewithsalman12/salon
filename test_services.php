<?php
require_once 'config/db.php';

$pdo = Database::getInstance();

try {
    $stmt = $pdo->query("SELECT * FROM services WHERE is_active = 1 ORDER BY category");
    $services = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "<h2>Total Services: " . count($services) . "</h2>";
    echo "<pre>";
    print_r($services);
    echo "</pre>";
    
    echo "<h2>By Category:</h2>";
    $by_cat = [];
    foreach ($services as $s) {
        if (!isset($by_cat[$s['category']])) {
            $by_cat[$s['category']] = 0;
        }
        $by_cat[$s['category']]++;
    }
    print_r($by_cat);
    
} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}
?>
