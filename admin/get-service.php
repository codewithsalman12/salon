<?php
header('Content-Type: application/json');

require_once '../config/db.php';

if (!isset($_GET['id'])) {
    echo json_encode(['success' => false, 'message' => 'Service ID required']);
    exit;
}

$service_id = (int)$_GET['id'];

try {
    $pdo = Database::getInstance();
    
    $stmt = $pdo->prepare("
        SELECT id, name, description, price, duration, category, image, is_active
        FROM services 
        WHERE id = ? AND is_active = 1
    ");
    $stmt->execute([$service_id]);
    $service = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$service) {
        echo json_encode(['success' => false, 'message' => 'Service not found']);
        exit;
    }
    
    echo json_encode(['success' => true, 'service' => $service]);
    
} catch (Exception $e) {
    error_log($e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Error fetching service data']);
}
?>
