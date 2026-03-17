<?php
// Test password verification
$password = 'admin123';
$hash = '$2y$10$msHV5gkJfvMPNYq.T/bDEeBRbvI8.3cj1gz/1I5VVbNVHxEnPiTNO';

echo "Testing admin123 against stored hash:\n";
echo "Hash: " . $hash . "\n";
echo "Password Verify Result: " . (password_verify($password, $hash) ? 'YES ✓' : 'NO ✗') . "\n";

// Also test the other passwords
$admin_hash = '$2y$10$msHV5gkJfvMPNYq.T/bDEeBRbvI8.3cj1gz/1I5VVbNVHxEnPiTNO';
$stylist_hash = '$2y$10$.WzjY4x4AUu28RGwD7766..Wf/3CfcnJvRF9Jzx0kJy6e0VKoUHx2';
$reception_hash = '$2y$10$tN2RhHqwNJVy2Y2igXyK0OEyruDhdn830TnSzpoqaAV3mu/zuE2ym';

echo "\nAll credentials test:\n";
echo "admin@salon.com / admin123: " . (password_verify('admin123', $admin_hash) ? 'OK ✓' : 'FAIL ✗') . "\n";
echo "stylist@salon.com / stylist123: " . (password_verify('stylist123', $stylist_hash) ? 'OK ✓' : 'FAIL ✗') . "\n";
echo "reception@salon.com / reception123: " . (password_verify('reception123', $reception_hash) ? 'OK ✓' : 'FAIL ✗') . "\n";
?>
