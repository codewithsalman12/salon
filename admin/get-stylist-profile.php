<?php
header('Content-Type: application/json');

require_once '../config/db.php';

if (!isset($_GET['id'])) {
    echo json_encode(['success' => false, 'message' => 'Stylist ID required']);
    exit;
}

$stylist_id = (int)$_GET['id'];

try {
    $pdo = Database::getInstance();
    
    $stmt = $pdo->prepare("
        SELECT id, name, email, phone, specialization, bio, profile_image, is_active
        FROM users 
        WHERE id = ? AND role = 'stylist'
    ");
    $stmt->execute([$stylist_id]);
    $stylist = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$stylist) {
        echo json_encode(['success' => false, 'message' => 'Stylist not found']);
        exit;
    }
    
    echo json_encode(['success' => true, 'user' => $stylist]);
    
} catch (Exception $e) {
    error_log($e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Error fetching stylist data']);
}
?>
