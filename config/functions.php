<?php
// Common utility functions for the Luxury Salon Management System

/**
 * Sanitize input data
 */
function sanitize($data) {
    return htmlspecialchars(trim($data), ENT_QUOTES, 'UTF-8');
}

/**
 * Format price with currency symbol
 */
function formatPrice($price) {
    return '$' . number_format($price, 2);
}

/**
 * Format date for display
 */
function formatDate($date, $format = 'F j, Y') {
    return date($format, strtotime($date));
}

/**
 * Format time for display
 */
function formatTime($time) {
    return date('g:i A', strtotime($time));
}

/**
 * Generate a random string for file names
 */
function generateRandomString($length = 10) {
    $characters = '0123456789abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ';
    $randomString = '';
    for ($i = 0; $i < $length; $i++) {
        $randomString .= $characters[rand(0, strlen($characters) - 1)];
    }
    return $randomString;
}

/**
 * Upload image with validation
 */
function uploadImage($file, $targetDir, $allowedTypes = ['jpg', 'jpeg', 'png', 'gif', 'webp']) {
    if ($file['error'] !== UPLOAD_ERR_OK) {
        return ['success' => false, 'error' => 'File upload error'];
    }
    
    // Check file size (5MB max)
    $maxSize = 5 * 1024 * 1024;
    if ($file['size'] > $maxSize) {
        return ['success' => false, 'error' => 'File too large (max 5MB)'];
    }
    
    // Check file type
    $fileExt = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!in_array($fileExt, $allowedTypes)) {
        return ['success' => false, 'error' => 'Invalid file type'];
    }
    
    // Generate unique filename
    $filename = time() . '_' . generateRandomString(10) . '.' . $fileExt;
    $targetPath = $targetDir . '/' . $filename;
    
    // Create directory if it doesn't exist
    if (!file_exists($targetDir)) {
        mkdir($targetDir, 0755, true);
    }
    
    // Move uploaded file
    if (move_uploaded_file($file['tmp_name'], $targetPath)) {
        return ['success' => true, 'filename' => $filename, 'path' => $targetPath];
    }
    
    return ['success' => false, 'error' => 'Failed to upload file'];
}

/**
 * Delete image file
 */
function deleteImage($filename, $directory) {
    $path = $directory . '/' . $filename;
    if (file_exists($path) && is_file($path)) {
        return unlink($path);
    }
    return false;
}

/**
 * Send email notification
 */
function sendEmail($to, $subject, $message, $from = 'info@luxurysalon.com') {
    $headers = "From: $from\r\n";
    $headers .= "Reply-To: $from\r\n";
    $headers .= "Content-Type: text/html; charset=UTF-8\r\n";
    
    return mail($to, $subject, $message, $headers);
}

/**
 * Generate appointment confirmation email
 */
function generateAppointmentEmail($appointment, $customer) {
    $date = formatDate($appointment['date']);
    $time = formatTime($appointment['time']);
    
    return "
        <!DOCTYPE html>
        <html>
        <head>
            <style>
                body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
                .container { max-width: 600px; margin: 0 auto; padding: 20px; }
                .header { background: #8A6FDF; color: white; padding: 20px; text-align: center; }
                .content { background: #f9f9f9; padding: 20px; }
                .footer { background: #2D3047; color: white; padding: 20px; text-align: center; }
            </style>
        </head>
        <body>
            <div class='container'>
                <div class='header'>
                    <h1>Luxury Salon Appointment Confirmation</h1>
                </div>
                <div class='content'>
                    <h2>Hello {$customer['name']},</h2>
                    <p>Your appointment has been confirmed with Luxury Salon.</p>
                    
                    <h3>Appointment Details:</h3>
                    <ul>
                        <li><strong>Date:</strong> $date</li>
                        <li><strong>Time:</strong> $time</li>
                        <li><strong>Service:</strong> {$appointment['service_name']}</li>
                        <li><strong>Price:</strong> $" . number_format($appointment['price'], 2) . "</li>
                    </ul>
                    
                    <p>Please arrive 10 minutes before your scheduled appointment time.</p>
                    <p>To reschedule or cancel, please call us at (555) 123-4567.</p>
                </div>
                <div class='footer'>
                    <p>Thank you for choosing Luxury Salon!</p>
                    <p>123 Luxury Street, Beverly Hills</p>
                    <p>(555) 123-4567 | info@luxurysalon.com</p>
                </div>
            </div>
        </body>
        </html>
    ";
}

/**
 * Check if user has permission for action
 */
function hasPermission($requiredRole, $userRole) {
    $permissions = [
        'admin' => ['admin', 'receptionist', 'stylist'],
        'receptionist' => ['receptionist', 'stylist'],
        'stylist' => ['stylist']
    ];
    
    return in_array($userRole, $permissions[$requiredRole] ?? []);
}

/**
 * Generate pagination links
 */
function generatePagination($currentPage, $totalPages, $baseUrl) {
    $pagination = '<div class="pagination">';
    
    if ($currentPage > 1) {
        $pagination .= '<a href="' . $baseUrl . 'page=' . ($currentPage - 1) . '">&laquo; Previous</a>';
    }
    
    for ($i = 1; $i <= $totalPages; $i++) {
        if ($i == $currentPage) {
            $pagination .= '<span class="current">' . $i . '</span>';
        } else {
            $pagination .= '<a href="' . $baseUrl . 'page=' . $i . '">' . $i . '</a>';
        }
    }
    
    if ($currentPage < $totalPages) {
        $pagination .= '<a href="' . $baseUrl . 'page=' . ($currentPage + 1) . '">Next &raquo;</a>';
    }
    
    $pagination .= '</div>';
    
    return $pagination;
}
?>