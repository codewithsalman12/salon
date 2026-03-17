<?php
require_once '../config/auth.php';
require_once '../config/db.php';

// Only admin can access this
Auth::requireRole(['admin']);

$pdo = Database::getInstance();
$message = '';
$error = '';
$action = $_GET['action'] ?? '';

// Fetch all stylists
try {
    $stmt = $pdo->query("
        SELECT id, name, email, password, is_active 
        FROM users 
        WHERE role = 'stylist' 
        ORDER BY name ASC
    ");
    $stylists = $stmt->fetchAll();
} catch (PDOException $e) {
    $error = 'Error fetching stylists: ' . $e->getMessage();
    $stylists = [];
}

// Handle password setup
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $stylist_id = $_POST['stylist_id'] ?? '';
    $new_password = $_POST['new_password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';

    // Validate
    if (empty($stylist_id) || empty($new_password)) {
        $error = 'Stylist and password are required.';
    } elseif ($new_password !== $confirm_password) {
        $error = 'Passwords do not match.';
    } elseif (strlen($new_password) < 6) {
        $error = 'Password must be at least 6 characters long.';
    } else {
        try {
            // Verify stylist exists
            $stmt = $pdo->prepare("SELECT id, name FROM users WHERE id = ? AND role = 'stylist'");
            $stmt->execute([$stylist_id]);
            $stylist = $stmt->fetch();

            if (!$stylist) {
                $error = 'Stylist not found.';
            } else {
                // Update password
                $hashed_password = password_hash($new_password, PASSWORD_BCRYPT);
                $stmt = $pdo->prepare("UPDATE users SET password = ? WHERE id = ?");
                $stmt->execute([$hashed_password, $stylist_id]);

                $message = "Password set successfully for {$stylist['name']}!";
                $_POST = [];

                // Refresh stylist list
                $stmt = $pdo->query("
                    SELECT id, name, email, password, is_active 
                    FROM users 
                    WHERE role = 'stylist' 
                    ORDER BY name ASC
                ");
                $stylists = $stmt->fetchAll();
            }
        } catch (PDOException $e) {
            $error = 'Database error: ' . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Setup Stylist Passwords | Admin Panel</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: #f5f7fa;
        }

        .container {
            max-width: 1000px;
            margin: 0 auto;
            padding: 20px;
        }

        .header {
            background: white;
            padding: 20px;
            border-radius: 10px;
            margin-bottom: 25px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05);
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

        .back-link {
            display: inline-block;
            margin-bottom: 15px;
            color: #667eea;
            text-decoration: none;
            font-weight: 600;
            transition: color 0.3s;
        }

        .back-link:hover {
            color: #764ba2;
        }

        .alert {
            padding: 15px 20px;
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

        .section {
            background: white;
            border-radius: 10px;
            padding: 25px;
            margin-bottom: 25px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05);
        }

        .section-title {
            font-size: 18px;
            font-weight: 600;
            color: #333;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .section-title i {
            color: #667eea;
            font-size: 20px;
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

        select, input[type="password"] {
            width: 100%;
            padding: 12px;
            border: 2px solid #e0e0e0;
            border-radius: 6px;
            font-size: 14px;
            transition: border-color 0.3s;
        }

        select:focus, input[type="password"]:focus {
            outline: none;
            border-color: #667eea;
        }

        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
        }

        @media (max-width: 600px) {
            .form-row {
                grid-template-columns: 1fr;
            }
        }

        .button-group {
            display: flex;
            gap: 10px;
        }

        button, a.btn {
            padding: 12px 24px;
            border: none;
            border-radius: 6px;
            font-size: 14px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
            text-decoration: none;
            display: inline-block;
        }

        .btn-primary {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
        }

        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(102, 126, 234, 0.4);
        }

        .stats {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
            margin-bottom: 25px;
        }

        .stat-card {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 20px;
            border-radius: 8px;
            text-align: center;
        }

        .stat-number {
            font-size: 32px;
            font-weight: 700;
            margin-bottom: 5px;
        }

        .stat-label {
            font-size: 13px;
            opacity: 0.9;
        }

        .stylist-list {
            margin-top: 25px;
        }

        .stylist-item {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 15px;
            border: 1px solid #e0e0e0;
            border-radius: 6px;
            margin-bottom: 10px;
            background: #f8f9fa;
        }

        .stylist-info {
            flex: 1;
        }

        .stylist-name {
            font-weight: 600;
            color: #333;
            margin-bottom: 4px;
        }

        .stylist-email {
            color: #666;
            font-size: 13px;
        }

        .status-badge {
            display: inline-block;
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
            margin-right: 10px;
        }

        .status-active {
            background: #d4edda;
            color: #155724;
        }

        .status-has-password {
            background: #cce5ff;
            color: #004085;
        }

        .hint-box {
            background: #f0f4ff;
            border-left: 4px solid #667eea;
            padding: 15px;
            border-radius: 6px;
            margin-bottom: 20px;
            font-size: 13px;
            color: #555;
        }

        .hint-box strong {
            color: #333;
        }
    </style>
</head>
<body>
    <div class="container">
        <a href="dashboard.php" class="back-link"><i class="fas fa-arrow-left"></i> Back to Dashboard</a>

        <div class="header">
            <h1><i class="fas fa-key"></i> Setup/Reset Stylist Passwords</h1>
            <p>Set up or reset login credentials for stylists</p>
        </div>

        <?php if ($message): ?>
            <div class="alert alert-success">
                <i class="fas fa-check-circle"></i> <?php echo htmlspecialchars($message); ?>
            </div>
        <?php endif; ?>

        <?php if ($error): ?>
            <div class="alert alert-error">
                <i class="fas fa-exclamation-circle"></i> <?php echo htmlspecialchars($error); ?>
            </div>
        <?php endif; ?>

        <!-- Stats -->
        <div class="stats">
            <div class="stat-card">
                <div class="stat-number"><?php echo count($stylists); ?></div>
                <div class="stat-label">Total Stylists</div>
            </div>
        </div>

        <!-- Setup Form -->
        <div class="section">
            <div class="section-title">
                <i class="fas fa-lock"></i> Set/Reset Password
            </div>

            <div class="hint-box">
                <strong><i class="fas fa-info-circle"></i> How to use:</strong><br>
                Select a stylist and set a new password for them. They can use this password to log in to their stylist dashboard. You can also use this to reset a stylist's password if they forget it.
            </div>

            <form method="POST" action="">
                <div class="form-group">
                    <label for="stylist_id">Select Stylist *</label>
                    <select name="stylist_id" id="stylist_id" required>
                        <option value="">-- Choose a stylist --</option>
                        <?php foreach ($stylists as $stylist): ?>
                            <option value="<?php echo $stylist['id']; ?>">
                                <?php echo htmlspecialchars($stylist['name']); ?> (<?php echo htmlspecialchars($stylist['email']); ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="new_password">New Password *</label>
                        <input 
                            type="password" 
                            id="new_password" 
                            name="new_password" 
                            placeholder="Enter password (min 6 characters)"
                            minlength="6"
                            required
                        >
                    </div>

                    <div class="form-group">
                        <label for="confirm_password">Confirm Password *</label>
                        <input 
                            type="password" 
                            id="confirm_password" 
                            name="confirm_password" 
                            placeholder="Confirm password"
                            required
                        >
                    </div>
                </div>

                <div class="button-group">
                    <button type="submit" class="btn-primary">
                        <i class="fas fa-check"></i> Set Password
                    </button>
                </div>
            </form>
        </div>

        <!-- All Stylists -->
        <div class="section">
            <div class="section-title">
                <i class="fas fa-users"></i> All Stylists
            </div>

            <div class="stylist-list">
                <?php foreach ($stylists as $stylist): ?>
                <div class="stylist-item">
                    <div class="stylist-info">
                        <div class="stylist-name"><?php echo htmlspecialchars($stylist['name']); ?></div>
                        <div class="stylist-email"><?php echo htmlspecialchars($stylist['email']); ?></div>
                    </div>
                    <div>
                        <span class="status-badge status-has-password">
                            <i class="fas fa-lock"></i> Password: <?php echo !empty($stylist['password']) ? 'SET' : 'NOT SET'; ?>
                        </span>
                        <span class="status-badge status-active">
                            <?php echo $stylist['is_active'] ? 'Active' : 'Inactive'; ?>
                        </span>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
</body>
</html>
