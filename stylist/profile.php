<?php
require_once '../config/auth.php';
require_once '../config/db.php';
require_once '../config/functions.php';

// Write clean, commented PHP (OOP), reusable components, and follow MVC-like structure.
Auth::requireRole(['stylist']);

$pdo = Database::getInstance();
$user = Auth::getUser();
$message = '';
$error = '';

// Get current user data
try {
    $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
    $stmt->execute([$user['id']]);
    $stylist_data = $stmt->fetch();
} catch (PDOException $e) {
    $error = 'Error loading profile data: ' . $e->getMessage();
    $stylist_data = [];
}

// Handle profile update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_profile'])) {
    $name = sanitize($_POST['name']);
    $email = sanitize($_POST['email']);
    $phone = sanitize($_POST['phone']);
    $specialization = sanitize($_POST['specialization']);
    $bio = sanitize($_POST['bio']);
    $update_password = isset($_POST['update_password']) && !empty($_POST['new_password']);
    
    // Validate
    if (empty($name) || empty($email)) {
        $error = 'Please fill in all required fields.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid email address.';
    } elseif ($update_password && strlen($_POST['new_password']) < 6) {
        $error = 'Password must be at least 6 characters long.';
    } else {
        try {
            // Check if email already exists for another user
            $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ? AND id != ?");
            $stmt->execute([$email, $user['id']]);
            
            if ($stmt->fetch()) {
                $error = 'A user with this email already exists.';
            } else {
                // Handle profile image upload
                $profile_image = null;
                if (isset($_FILES['profile_image']) && $_FILES['profile_image']['error'] === 0) {
                    $upload = uploadImage($_FILES['profile_image'], '../assets/images/stylists');
                    if ($upload['success']) {
                        $profile_image = $upload['filename'];
                        
                        // Delete old image if exists
                        if ($stylist_data['profile_image']) {
                            deleteImage($stylist_data['profile_image'], '../assets/images/stylists');
                        }
                    } else {
                        $error = $upload['error'];
                    }
                }
                
                if (!$error) {
                    if ($update_password) {
                        // Update with password
                        $hashed_password = password_hash($_POST['new_password'], PASSWORD_DEFAULT);
                        $stmt = $pdo->prepare("
                            UPDATE users SET 
                            name = ?, email = ?, password = ?, phone = ?, 
                            specialization = ?, bio = ?, profile_image = COALESCE(?, profile_image) 
                            WHERE id = ?
                        ");
                        $stmt->execute([$name, $email, $hashed_password, $phone, $specialization, $bio, $profile_image, $user['id']]);
                    } else {
                        // Update without password
                        $stmt = $pdo->prepare("
                            UPDATE users SET 
                            name = ?, email = ?, phone = ?, 
                            specialization = ?, bio = ?, profile_image = COALESCE(?, profile_image) 
                            WHERE id = ?
                        ");
                        $stmt->execute([$name, $email, $phone, $specialization, $bio, $profile_image, $user['id']]);
                    }
                    
                    // Update session
                    $_SESSION['user_name'] = $name;
                    $message = 'Profile updated successfully!';
                    
                    // Refresh user data
                    $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
                    $stmt->execute([$user['id']]);
                    $stylist_data = $stmt->fetch();
                }
            }
        } catch (PDOException $e) {
            $error = 'Error updating profile: ' . $e->getMessage();
        }
    }
}

// Get stylist statistics
try {
    // Today's appointments
    $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM appointments WHERE stylist_id = ? AND date = CURDATE()");
    $stmt->execute([$user['id']]);
    $today_appointments = $stmt->fetch()['count'];
    
    // This week's appointments
    $stmt = $pdo->prepare("
        SELECT COUNT(*) as count FROM appointments 
        WHERE stylist_id = ? AND date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 7 DAY)
    ");
    $stmt->execute([$user['id']]);
    $week_appointments = $stmt->fetch()['count'];
    
    // Monthly revenue
    $stmt = $pdo->prepare("
        SELECT SUM(price) as total FROM appointments 
        WHERE stylist_id = ? AND status = 'completed' AND MONTH(date) = MONTH(CURDATE())
    ");
    $stmt->execute([$user['id']]);
    $monthly_revenue = $stmt->fetch()['total'] ?? 0;
    
    // Average rating (in production, this would come from reviews table)
    $average_rating = 4.8;
    
} catch (PDOException $e) {
    // Handle error
    $today_appointments = 0;
    $week_appointments = 0;
    $monthly_revenue = 0;
    $average_rating = 0;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Profile | Luxury Salon Stylist</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --primary: #8A6FDF;
            --secondary: #FF8A8C;
            --accent: #FFD166;
            --dark: #2D3047;
            --light: #F8F9FA;
            --gray: #6C757D;
        }
        
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Segoe UI', system-ui, -apple-system, sans-serif;
            background: #f5f7fa;
            display: flex;
            min-height: 100vh;
        }
        
        /* Sidebar */
        .sidebar {
            width: 250px;
            background: var(--dark);
            color: white;
            position: fixed;
            height: 100vh;
            padding: 1.5rem 0;
        }
        
        .logo {
            padding: 0 1.5rem 2rem;
            border-bottom: 1px solid rgba(255,255,255,0.1);
            margin-bottom: 1.5rem;
        }
        
        .logo h2 {
            font-size: 1.5rem;
        }
        
        .logo span {
            color: var(--accent);
        }
        
        .sidebar-nav {
            list-style: none;
        }
        
        .sidebar-nav li {
            margin-bottom: 0.5rem;
        }
        
        .sidebar-nav a {
            display: flex;
            align-items: center;
            padding: 0.8rem 1.5rem;
            color: rgba(255,255,255,0.8);
            text-decoration: none;
            transition: all 0.3s ease;
        }
        
        .sidebar-nav a:hover,
        .sidebar-nav a.active {
            background: rgba(255,255,255,0.1);
            color: white;
            border-left: 4px solid var(--accent);
        }
        
        .sidebar-nav i {
            margin-right: 1rem;
            width: 20px;
            text-align: center;
        }
        
        /* Main Content */
        .main-content {
            flex: 1;
            margin-left: 250px;
            padding: 2rem;
        }
        
        .page-header {
            margin-bottom: 2rem;
        }
        
        .page-header h1 {
            color: var(--dark);
            font-size: 1.8rem;
        }
        
        /* Profile Container */
        .profile-container {
            display: grid;
            grid-template-columns: 300px 1fr;
            gap: 2rem;
        }
        
        /* Profile Sidebar */
        .profile-sidebar {
            background: white;
            border-radius: 15px;
            padding: 2rem;
            box-shadow: 0 5px 15px rgba(0,0,0,0.05);
            text-align: center;
        }
        
        .profile-avatar {
            width: 150px;
            height: 150px;
            border-radius: 50%;
            margin: 0 auto 1.5rem;
            overflow: hidden;
            border: 5px solid var(--light);
            background: linear-gradient(135deg, var(--primary), #7B5DC9);
        }
        
        .profile-avatar img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }
        
        .profile-avatar-text {
            width: 100%;
            height: 100%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 3rem;
            font-weight: 700;
        }
        
        .profile-name {
            font-size: 1.5rem;
            margin-bottom: 0.5rem;
            color: var(--dark);
        }
        
        .profile-role {
            background: var(--primary);
            color: white;
            padding: 0.3rem 1rem;
            border-radius: 20px;
            font-size: 0.9rem;
            font-weight: 600;
            display: inline-block;
            margin-bottom: 1rem;
        }
        
        .profile-stats {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 1rem;
            margin: 1.5rem 0;
            padding: 1.5rem 0;
            border-top: 1px solid #e9ecef;
            border-bottom: 1px solid #e9ecef;
        }
        
        .stat-item {
            text-align: center;
        }
        
        .stat-number {
            font-size: 1.5rem;
            font-weight: 700;
            color: var(--primary);
            margin-bottom: 0.3rem;
        }
        
        .stat-label {
            font-size: 0.8rem;
            color: var(--gray);
        }
        
        /* Profile Content */
        .profile-content {
            background: white;
            border-radius: 15px;
            padding: 2rem;
            box-shadow: 0 5px 15px rgba(0,0,0,0.05);
        }
        
        .section-title {
            font-size: 1.3rem;
            margin-bottom: 1.5rem;
            color: var(--dark);
            padding-bottom: 0.8rem;
            border-bottom: 2px solid var(--light);
        }
        
        /* Form Styles */
        .form-group {
            margin-bottom: 1.5rem;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 0.5rem;
            color: var(--dark);
            font-weight: 500;
        }
        
        .form-control {
            width: 100%;
            padding: 0.8rem;
            border: 1px solid #dee2e6;
            border-radius: 8px;
            font-size: 1rem;
            transition: border-color 0.3s ease;
        }
        
        .form-control:focus {
            outline: none;
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(138, 111, 223, 0.1);
        }
        
        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 1rem;
        }
        
        .image-preview {
            width: 100px;
            height: 100px;
            border: 2px dashed #dee2e6;
            border-radius: 8px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-top: 0.5rem;
            overflow: hidden;
        }
        
        .image-preview img {
            max-width: 100%;
            max-height: 100%;
            object-fit: cover;
        }
        
        .btn {
            padding: 0.8rem 1.5rem;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-weight: 600;
            transition: all 0.3s ease;
            text-decoration: none;
            display: inline-block;
        }
        
        .btn-primary {
            background: var(--primary);
            color: white;
        }
        
        .btn-primary:hover {
            background: #7B5DC9;
            transform: translateY(-2px);
        }
        
        /* Messages */
        .alert {
            padding: 1rem;
            border-radius: 8px;
            margin-bottom: 1.5rem;
        }
        
        .alert-success {
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }
        
        .alert-error {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }
        
        /* Responsive */
        @media (max-width: 768px) {
            .sidebar {
                width: 70px;
            }
            
            .sidebar .logo h2,
            .sidebar-nav span {
                display: none;
            }
            
            .main-content {
                margin-left: 70px;
                padding: 1rem;
            }
            
            .profile-container {
                grid-template-columns: 1fr;
            }
            
            .form-row {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <!-- Sidebar -->
    <aside class="sidebar">
        <div class="logo">
            <h2>LUXURY<span>SALON</span></h2>
            <small style="font-size: 0.8rem; opacity: 0.7;">Stylist Panel</small>
        </div>
        
        <ul class="sidebar-nav">
            <li><a href="dashboard.php"><i class="fas fa-home"></i> <span>Dashboard</span></a></li>
            <li><a href="appointments.php"><i class="fas fa-calendar-check"></i> <span>Appointments</span></a></li>
            <li><a href="profile.php" class="active"><i class="fas fa-user"></i> <span>Profile</span></a></li>
            <li><a href="../logout.php"><i class="fas fa-sign-out-alt"></i> <span>Logout</span></a></li>
        </ul>
    </aside>
    
    <!-- Main Content -->
    <div class="main-content">
        <div class="page-header">
            <h1><i class="fas fa-user"></i> My Profile</h1>
            <p style="color: var(--gray);">Manage your personal information and settings</p>
        </div>
        
        <?php if ($message): ?>
            <div class="alert alert-success"><?php echo htmlspecialchars($message); ?></div>
        <?php endif; ?>
        
        <?php if ($error): ?>
            <div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>
        
        <div class="profile-container">
            <!-- Profile Sidebar -->
            <div class="profile-sidebar">
                <div class="profile-avatar">
                    <?php if (!empty($stylist_data['profile_image'])): ?>
                        <img src="../assets/images/stylists/<?php echo htmlspecialchars($stylist_data['profile_image']); ?>" 
                             alt="<?php echo htmlspecialchars($stylist_data['name']); ?>">
                    <?php else: ?>
                        <div class="profile-avatar-text">
                            <?php echo strtoupper(substr($stylist_data['name'], 0, 1)); ?>
                        </div>
                    <?php endif; ?>
                </div>
                
                <div class="profile-name"><?php echo htmlspecialchars($stylist_data['name']); ?></div>
                <div class="profile-role"><?php echo ucfirst($stylist_data['role']); ?></div>
                
                <?php if ($stylist_data['specialization']): ?>
                    <p style="color: var(--gray); margin-bottom: 1rem;">
                        <i class="fas fa-certificate"></i> <?php echo htmlspecialchars($stylist_data['specialization']); ?>
                    </p>
                <?php endif; ?>
                
                <?php if ($stylist_data['phone']): ?>
                    <p style="color: var(--gray); margin-bottom: 1rem;">
                        <i class="fas fa-phone"></i> <?php echo htmlspecialchars($stylist_data['phone']); ?>
                    </p>
                <?php endif; ?>
                
                <p style="color: var(--gray); margin-bottom: 1.5rem;">
                    <i class="fas fa-envelope"></i> <?php echo htmlspecialchars($stylist_data['email']); ?>
                </p>
                
                <div class="profile-stats">
                    <div class="stat-item">
                        <div class="stat-number"><?php echo $today_appointments; ?></div>
                        <div class="stat-label">Today</div>
                    </div>
                    <div class="stat-item">
                        <div class="stat-number"><?php echo $week_appointments; ?></div>
                        <div class="stat-label">This Week</div>
                    </div>
                    <div class="stat-item">
                        <div class="stat-number">$<?php echo number_format($monthly_revenue, 0); ?></div>
                        <div class="stat-label">Monthly</div>
                    </div>
                    <div class="stat-item">
                        <div class="stat-number"><?php echo $average_rating; ?></div>
                        <div class="stat-label">Rating</div>
                    </div>
                </div>
                
                <div style="color: var(--gray); font-size: 0.9rem;">
                    Member since <?php echo date('M Y', strtotime($stylist_data['created_at'])); ?>
                </div>
            </div>
            
            <!-- Profile Content -->
            <div class="profile-content">
                <h2 class="section-title">Profile Information</h2>
                
                <form method="POST" action="" enctype="multipart/form-data" id="profileForm">
                    <div class="form-row">
                        <div class="form-group">
                            <label for="name">Full Name *</label>
                            <input type="text" id="name" name="name" class="form-control" required 
                                   value="<?php echo htmlspecialchars($stylist_data['name']); ?>">
                        </div>
                        
                        <div class="form-group">
                            <label for="email">Email Address *</label>
                            <input type="email" id="email" name="email" class="form-control" required 
                                   value="<?php echo htmlspecialchars($stylist_data['email']); ?>">
                        </div>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label for="phone">Phone Number</label>
                            <input type="tel" id="phone" name="phone" class="form-control" 
                                   value="<?php echo htmlspecialchars($stylist_data['phone']); ?>">
                        </div>
                        
                        <div class="form-group">
                            <label for="specialization">Specialization</label>
                            <input type="text" id="specialization" name="specialization" class="form-control" 
                                   value="<?php echo htmlspecialchars($stylist_data['specialization']); ?>" 
                                   placeholder="e.g., Hair Coloring, Makeup, etc.">
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label for="bio">Professional Bio</label>
                        <textarea id="bio" name="bio" class="form-control" rows="4"><?php echo htmlspecialchars($stylist_data['bio']); ?></textarea>
                        <small style="color: var(--gray);">Tell clients about your experience and specialties</small>
                    </div>
                    
                    <div class="form-group">
                        <label for="profile_image">Profile Image</label>
                        <input type="file" id="profile_image" name="profile_image" class="form-control" 
                               accept="image/jpeg,image/png,image/jpg,image/gif,image/webp">
                        <?php if ($stylist_data['profile_image']): ?>
                            <div style="margin-top: 0.5rem;">
                                <strong>Current Image:</strong><br>
                                <img src="../assets/images/stylists/<?php echo htmlspecialchars($stylist_data['profile_image']); ?>" 
                                     alt="Current profile image" style="width: 80px; height: 80px; object-fit: cover; border-radius: 8px; margin-top: 0.5rem;">
                            </div>
                        <?php endif; ?>
                        <div class="image-preview" id="imagePreview"></div>
                    </div>
                    
                    <div class="form-group">
                        <div style="display: flex; align-items: center; gap: 0.5rem; margin-bottom: 1rem;">
                            <input type="checkbox" id="update_password" name="update_password" 
                                   onchange="togglePasswordField(this.checked)">
                            <label for="update_password">Change Password</label>
                        </div>
                        
                        <div id="passwordFields" style="display: none;">
                            <div class="form-row">
                                <div class="form-group">
                                    <label for="new_password">New Password</label>
                                    <input type="password" id="new_password" name="new_password" class="form-control" minlength="6">
                                </div>
                                
                                <div class="form-group">
                                    <label for="confirm_password">Confirm Password</label>
                                    <input type="password" id="confirm_password" name="confirm_password" class="form-control" minlength="6">
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div style="display: flex; justify-content: flex-end; gap: 1rem; margin-top: 2rem;">
                        <button type="submit" name="update_profile" class="btn btn-primary">
                            <i class="fas fa-save"></i> Save Changes
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <script>
        // Toggle password fields
        function togglePasswordField(show) {
            document.getElementById('passwordFields').style.display = show ? 'block' : 'none';
        }
        
        // Image preview
        document.getElementById('profile_image').addEventListener('change', function(e) {
            const preview = document.getElementById('imagePreview');
            preview.innerHTML = '';
            
            if (this.files && this.files[0]) {
                const reader = new FileReader();
                reader.onload = function(e) {
                    const img = document.createElement('img');
                    img.src = e.target.result;
                    preview.appendChild(img);
                }
                reader.readAsDataURL(this.files[0]);
            }
        });
        
        // Form validation
        document.getElementById('profileForm').addEventListener('submit', function(e) {
            const updatePassword = document.getElementById('update_password').checked;
            const newPassword = document.getElementById('new_password').value;
            const confirmPassword = document.getElementById('confirm_password').value;
            const email = document.getElementById('email').value;
            
            // Email validation
            if (!email.includes('@') || !email.includes('.')) {
                e.preventDefault();
                alert('Please enter a valid email address.');
                return;
            }
            
            // Password validation if changing password
            if (updatePassword) {
                if (newPassword.length < 6) {
                    e.preventDefault();
                    alert('Password must be at least 6 characters long.');
                    return;
                }
                
                if (newPassword !== confirmPassword) {
                    e.preventDefault();
                    alert('Passwords do not match.');
                    return;
                }
            }
        });
    </script>
</body>
</html>