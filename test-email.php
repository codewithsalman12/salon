<?php
/**
 * PHPMailer Test Script
 * Use this to verify PHPMailer is installed and SMTP is configured correctly
 * Access via: http://localhost/luxury_salon/test-email.php
 * 
 * IMPORTANT: Delete this file before going to production!
 */

// Check if user wants to run test
$test_email = $_POST['test_email'] ?? '';
$test_name = $_POST['test_name'] ?? '';
$run_test = !empty($test_email) && $_SERVER['REQUEST_METHOD'] === 'POST';
$test_result = null;

// Run test if requested
if ($run_test) {
    try {
        require_once 'config/db.php';
        require_once 'config/email.php';
        
        // Create sample appointment data
        $appointmentData = [
            'id' => 12345,
            'date' => date('Y-m-d', strtotime('+1 day')),
            'time' => '10:00 AM',
            'price' => 79.99,
            'service_name' => 'Hair Cut & Style',
            'stylist_name' => 'Sarah Johnson',
            'status' => 'pending'
        ];
        
        // Send test email
        $emailManager = new EmailManager();
        $result = $emailManager->sendAppointmentConfirmation($appointmentData, $test_email, $test_name);
        
        $test_result = [
            'success' => $result['success'],
            'message' => $result['message'],
            'email' => $test_email
        ];
        
    } catch (Exception $e) {
        $test_result = [
            'success' => false,
            'message' => 'Exception: ' . $e->getMessage()
        ];
    }
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>PHPMailer Test | Luxury Salon</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }

        .container {
            background: white;
            border-radius: 15px;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
            max-width: 600px;
            width: 100%;
            padding: 40px;
        }

        .header {
            text-align: center;
            margin-bottom: 30px;
        }

        .header h1 {
            color: #333;
            font-size: 28px;
            margin-bottom: 10px;
        }

        .header p {
            color: #666;
            font-size: 14px;
        }

        .alert {
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
            border-left: 4px solid;
            font-size: 14px;
        }

        .alert-success {
            background-color: #d4edda;
            color: #155724;
            border-left-color: #28a745;
        }

        .alert-error {
            background-color: #f8d7da;
            color: #721c24;
            border-left-color: #dc3545;
        }

        .alert-info {
            background-color: #d1ecf1;
            color: #0c5460;
            border-left-color: #17a2b8;
        }

        .section {
            margin-bottom: 30px;
        }

        .section-title {
            font-size: 16px;
            font-weight: 600;
            color: #333;
            margin-bottom: 15px;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .form-group {
            margin-bottom: 20px;
        }

        label {
            display: block;
            margin-bottom: 8px;
            color: #333;
            font-weight: 600;
            font-size: 14px;
        }

        input[type="email"], input[type="text"] {
            width: 100%;
            padding: 12px;
            border: 2px solid #e0e0e0;
            border-radius: 6px;
            font-size: 14px;
            transition: border-color 0.3s;
        }

        input:focus {
            outline: none;
            border-color: #667eea;
        }

        button {
            width: 100%;
            padding: 12px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border: none;
            border-radius: 6px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
        }

        button:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(102, 126, 234, 0.4);
        }

        .checklist {
            background: #f8f9fa;
            padding: 15px;
            border-radius: 8px;
            border-left: 4px solid #667eea;
        }

        .checklist-item {
            display: flex;
            align-items: center;
            margin-bottom: 10px;
            font-size: 14px;
            color: #555;
        }

        .checklist-item:last-child {
            margin-bottom: 0;
        }

        .checklist-icon {
            width: 24px;
            height: 24px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-right: 10px;
            font-size: 12px;
            font-weight: bold;
        }

        .checklist-icon.done {
            background: #28a745;
            color: white;
        }

        .checklist-icon.pending {
            background: #ffc107;
            color: white;
        }

        .warning {
            background: #fff3cd;
            color: #856404;
            padding: 12px;
            border-radius: 6px;
            margin-bottom: 20px;
            border-left: 4px solid #ffc107;
            font-size: 13px;
        }

        .success-icon {
            font-size: 48px;
            color: #28a745;
            margin-bottom: 15px;
        }

        .error-icon {
            font-size: 48px;
            color: #dc3545;
            margin-bottom: 15px;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1><i class="fas fa-envelope"></i> PHPMailer Test</h1>
            <p>Test your email configuration</p>
        </div>

        <?php if ($test_result): ?>
            <div class="alert alert-<?php echo $test_result['success'] ? 'success' : 'error'; ?>">
                <div style="text-align: center; margin-bottom: 15px;">
                    <?php if ($test_result['success']): ?>
                        <div class="success-icon">✓</div>
                        <strong>Test Email Sent Successfully!</strong>
                    <?php else: ?>
                        <div class="error-icon">✕</div>
                        <strong>Test Email Failed</strong>
                    <?php endif; ?>
                </div>
                <p><?php echo htmlspecialchars($test_result['message']); ?></p>
                <?php if ($test_result['success'] && isset($test_result['email'])): ?>
                    <p style="margin-top: 10px;">Check your email: <strong><?php echo htmlspecialchars($test_result['email']); ?></strong></p>
                <?php endif; ?>
            </div>
        <?php endif; ?>

        <div class="warning">
            <strong>⚠️ Important:</strong> This file is for testing only. Delete it before deploying to production!
        </div>

        <div class="section">
            <div class="section-title">
                <i class="fas fa-clipboard-check"></i> Pre-Test Checklist
            </div>
            <div class="checklist">
                <div class="checklist-item">
                    <span class="checklist-icon <?php echo is_dir('config/phpmailer') ? 'done' : 'pending'; ?>">
                        <?php echo is_dir('config/phpmailer') ? '✓' : '!'; ?>
                    </span>
                    <span><?php echo is_dir('config/phpmailer') ? '✓ PHPMailer folder exists' : '✗ PHPMailer folder not found'; ?></span>
                </div>
                <div class="checklist-item">
                    <span class="checklist-icon <?php echo file_exists('config/phpmailer/PHPMailer.php') ? 'done' : 'pending'; ?>">
                        <?php echo file_exists('config/phpmailer/PHPMailer.php') ? '✓' : '!'; ?>
                    </span>
                    <span><?php echo file_exists('config/phpmailer/PHPMailer.php') ? '✓ PHPMailer.php exists' : '✗ PHPMailer.php not found'; ?></span>
                </div>
                <div class="checklist-item">
                    <span class="checklist-icon <?php echo file_exists('config/phpmailer/SMTP.php') ? 'done' : 'pending'; ?>">
                        <?php echo file_exists('config/phpmailer/SMTP.php') ? '✓' : '!'; ?>
                    </span>
                    <span><?php echo file_exists('config/phpmailer/SMTP.php') ? '✓ SMTP.php exists' : '✗ SMTP.php not found'; ?></span>
                </div>
                <div class="checklist-item">
                    <span class="checklist-icon <?php echo file_exists('config/phpmailer/Exception.php') ? 'done' : 'pending'; ?>">
                        <?php echo file_exists('config/phpmailer/Exception.php') ? '✓' : '!'; ?>
                    </span>
                    <span><?php echo file_exists('config/phpmailer/Exception.php') ? '✓ Exception.php exists' : '✗ Exception.php not found'; ?></span>
                </div>
                <div class="checklist-item">
                    <span class="checklist-icon <?php echo file_exists('config/email.php') ? 'done' : 'pending'; ?>">
                        <?php echo file_exists('config/email.php') ? '✓' : '!'; ?>
                    </span>
                    <span><?php echo file_exists('config/email.php') ? '✓ Email configuration exists' : '✗ Email config not found'; ?></span>
                </div>
            </div>
        </div>

        <?php if (is_dir('config/phpmailer') && file_exists('config/phpmailer/PHPMailer.php')): ?>
            <div class="section">
                <div class="section-title">
                    <i class="fas fa-paper-plane"></i> Send Test Email
                </div>
                <form method="POST" action="">
                    <div class="form-group">
                        <label for="test_name">Your Name *</label>
                        <input type="text" id="test_name" name="test_name" placeholder="Enter your name" required 
                               value="<?php echo isset($_POST['test_name']) ? htmlspecialchars($_POST['test_name']) : ''; ?>">
                    </div>

                    <div class="form-group">
                        <label for="test_email">Email Address *</label>
                        <input type="email" id="test_email" name="test_email" placeholder="Enter your email" required 
                               value="<?php echo isset($_POST['test_email']) ? htmlspecialchars($_POST['test_email']) : ''; ?>">
                    </div>

                    <button type="submit">
                        <i class="fas fa-paper-plane"></i> Send Test Email
                    </button>
                </form>
            </div>
        <?php else: ?>
            <div class="alert alert-error">
                <strong>⚠️ PHPMailer Not Installed</strong><br>
                PHPMailer files are missing. Please:
                <ol style="margin-top: 10px; margin-left: 20px;">
                    <li>Download PHPMailer from: https://github.com/PHPMailer/PHPMailer/releases</li>
                    <li>Extract and copy src/ files to config/phpmailer/</li>
                    <li>Read EMAIL_SETUP_GUIDE.md for detailed instructions</li>
                </ol>
            </div>
        <?php endif; ?>

        <div class="section">
            <div class="section-title">
                <i class="fas fa-info-circle"></i> Next Steps
            </div>
            <div class="checklist">
                <div class="checklist-item">
                    <span class="checklist-icon pending">1</span>
                    <span>Ensure PHPMailer is installed correctly</span>
                </div>
                <div class="checklist-item">
                    <span class="checklist-icon pending">2</span>
                    <span>Configure SMTP settings in config/email.php</span>
                </div>
                <div class="checklist-item">
                    <span class="checklist-icon pending">3</span>
                    <span>Send a test email to verify configuration</span>
                </div>
                <div class="checklist-item">
                    <span class="checklist-icon pending">4</span>
                    <span>Test booking to verify email integration</span>
                </div>
                <div class="checklist-item">
                    <span class="checklist-icon pending">5</span>
                    <span><strong>Delete this file before production!</strong></span>
                </div>
            </div>
        </div>

        <div style="margin-top: 20px; padding-top: 20px; border-top: 1px solid #ddd;">
            <a href="booking.php" style="color: #667eea; text-decoration: none;">← Back to Booking</a>
        </div>
    </div>
</body>
</html>
