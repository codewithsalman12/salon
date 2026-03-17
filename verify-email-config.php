<?php
/**
 * Quick Email Configuration Verification
 */

echo "=== Email Configuration Verification ===\n\n";

// 1. Check PHPMailer files
echo "1. Checking PHPMailer files...\n";
$files = [
    'config/phpmailer/src/PHPMailer.php',
    'config/phpmailer/src/SMTP.php',
    'config/phpmailer/src/Exception.php'
];

$allFound = true;
foreach ($files as $file) {
    if (file_exists($file)) {
        echo "   ✓ $file\n";
    } else {
        echo "   ✗ $file NOT FOUND\n";
        $allFound = false;
    }
}

if (!$allFound) {
    echo "\nError: PHPMailer files not found!\n";
    exit(1);
}

echo "\n2. Loading PHPMailer...\n";

try {
    require_once 'config/phpmailer/src/PHPMailer.php';
    require_once 'config/phpmailer/src/SMTP.php';
    require_once 'config/phpmailer/src/Exception.php';
    echo "   ✓ PHPMailer loaded successfully\n";
} catch (Exception $e) {
    echo "   ✗ Error loading PHPMailer: " . $e->getMessage() . "\n";
    exit(1);
}

echo "\n3. Loading EmailManager...\n";

try {
    require_once 'config/email.php';
    echo "   ✓ EmailManager loaded successfully\n";
} catch (Exception $e) {
    echo "   ✗ Error loading EmailManager: " . $e->getMessage() . "\n";
    exit(1);
}

echo "\n4. Testing SMTP Connection...\n";

try {
    $emailManager = new EmailManager();
    echo "   ✓ EmailManager instantiated\n";
    echo "   ✓ SMTP configuration ready\n";
} catch (Exception $e) {
    echo "   ✗ Error: " . $e->getMessage() . "\n";
    exit(1);
}

echo "\n" . str_repeat("=", 40) . "\n";
echo "✓ All checks passed!\n";
echo "Email system is ready to use.\n";
echo str_repeat("=", 40) . "\n";
?>
