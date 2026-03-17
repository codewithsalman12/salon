<?php
require_once '../config/auth.php';
require_once '../config/db.php';
require_once '../config/functions.php';

// Write clean, commented PHP (OOP), reusable components, and follow MVC-like structure.
Auth::requireRole(['admin']);

$pdo = Database::getInstance();
$message = '';
$error = '';

// Handle user actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['add_user'])) {
        $name = sanitize($_POST['name']);
        $email = sanitize($_POST['email']);
        $password = $_POST['password'];
        $role = $_POST['role'];
        $phone = sanitize($_POST['phone']);
        $specialization = sanitize($_POST['specialization']);
        $bio = sanitize($_POST['bio']);
        $is_active = isset($_POST['is_active']) ? 1 : 0;
        $is_featured = (isset($_POST['is_featured']) && $role === 'stylist') ? 1 : 0;
        
        // Validate
        if (empty($name) || empty($email) || empty($password) || empty($role)) {
            $error = 'Please fill in all required fields.';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = 'Please enter a valid email address.';
        } elseif (strlen($password) < 6) {
            $error = 'Password must be at least 6 characters long.';
        } else {
            try {
                // Check if email already exists
                $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
                $stmt->execute([$email]);
                
                if ($stmt->fetch()) {
                    $error = 'A user with this email already exists.';
                } else {
                    // Hash password
                    $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                    
                    // Handle profile image upload
                    $profile_image = null;
                    if (isset($_FILES['profile_image']) && $_FILES['profile_image']['error'] === 0) {
                        $upload = uploadImage($_FILES['profile_image'], '../assets/images/stylists');
                        if ($upload['success']) {
                            $profile_image = $upload['filename'];
                        } else {
                            $error = $upload['error'];
                        }
                    }
                    
                    if (!$error) {
                        // Insert user
                        $stmt = $pdo->prepare("
                            INSERT INTO users (name, email, password, role, phone, specialization, bio, profile_image, is_active, is_featured) 
                            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
                        ");
                        $stmt->execute([$name, $email, $hashed_password, $role, $phone, $specialization, $bio, $profile_image, $is_active, $is_featured]);
                        $message = 'User added successfully!';
                    }
                }
            } catch (PDOException $e) {
                $error = 'Error adding user: ' . $e->getMessage();
            }
        }
    } elseif (isset($_POST['update_user'])) {
        $user_id = (int)$_POST['user_id'];
        $name = sanitize($_POST['name']);
        $email = sanitize($_POST['email']);
        $role = $_POST['role'];
        $phone = sanitize($_POST['phone']);
        $specialization = sanitize($_POST['specialization']);
        $bio = sanitize($_POST['bio']);
        $is_active = isset($_POST['is_active']) ? 1 : 0;
        $is_featured = (isset($_POST['is_featured']) && $role === 'stylist') ? 1 : 0;
        $update_password = isset($_POST['update_password']) && !empty($_POST['new_password']);
        
        // Validate
        if (empty($name) || empty($email) || empty($role)) {
            $error = 'Please fill in all required fields.';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = 'Please enter a valid email address.';
        } elseif ($update_password && strlen($_POST['new_password']) < 6) {
            $error = 'Password must be at least 6 characters long.';
        } else {
            try {
                // Check if email already exists for another user
                $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ? AND id != ?");
                $stmt->execute([$email, $user_id]);
                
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
                            $stmt = $pdo->prepare("SELECT profile_image FROM users WHERE id = ?");
                            $stmt->execute([$user_id]);
                            $old_image = $stmt->fetchColumn();
                            
                            if ($old_image) {
                                deleteImage($old_image, '../assets/images/stylists');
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
                                name = ?, email = ?, password = ?, role = ?, phone = ?, 
                                specialization = ?, bio = ?, profile_image = COALESCE(?, profile_image), is_active = ?, is_featured = ? 
                                WHERE id = ?
                            ");
                            $stmt->execute([$name, $email, $hashed_password, $role, $phone, $specialization, $bio, $profile_image, $is_active, $is_featured, $user_id]);
                        } else {
                            // Update without password
                            $stmt = $pdo->prepare("
                                UPDATE users SET 
                                name = ?, email = ?, role = ?, phone = ?, 
                                specialization = ?, bio = ?, profile_image = COALESCE(?, profile_image), is_active = ?, is_featured = ? 
                                WHERE id = ?
                            ");
                            $stmt->execute([$name, $email, $role, $phone, $specialization, $bio, $profile_image, $is_active, $is_featured, $user_id]);
                        }
                        $message = 'User updated successfully!';
                    }
                }
            } catch (PDOException $e) {
                $error = 'Error updating user: ' . $e->getMessage();
            }
        }
    }
}

// Handle user deletion
if (isset($_GET['delete'])) {
    $user_id = (int)$_GET['delete'];
    
    // Don't allow deleting yourself
    if ($user_id == $_SESSION['user_id']) {
        $error = 'You cannot delete your own account.';
    } else {
        try {
            // Get profile image before deletion
            $stmt = $pdo->prepare("SELECT profile_image FROM users WHERE id = ?");
            $stmt->execute([$user_id]);
            $profile_image = $stmt->fetchColumn();
            
            // Delete user
            $stmt = $pdo->prepare("DELETE FROM users WHERE id = ?");
            $stmt->execute([$user_id]);
            
            // Delete profile image
            if ($profile_image) {
                deleteImage($profile_image, '../assets/images/stylists');
            }
            
            $message = 'User deleted successfully!';
        } catch (PDOException $e) {
            $error = 'Error deleting user: ' . $e->getMessage();
        }
    }
}

// Toggle user active status
if (isset($_GET['toggle'])) {
    $user_id = (int)$_GET['toggle'];
    
    try {
        $stmt = $pdo->prepare("UPDATE users SET is_active = NOT is_active WHERE id = ?");
        $stmt->execute([$user_id]);
        $message = 'User status updated!';
    } catch (PDOException $e) {
        $error = 'Error updating user status: ' . $e->getMessage();
    }
}

// Get all users with filters
$role_filter = $_GET['role'] ?? 'all';
$status_filter = $_GET['status'] ?? 'all';
$search = $_GET['search'] ?? '';

// Build query
$query = "SELECT * FROM users WHERE 1=1";
$params = [];

if ($role_filter !== 'all') {
    $query .= " AND role = ?";
    $params[] = $role_filter;
}

if ($status_filter !== 'all') {
    $query .= " AND is_active = ?";
    $params[] = ($status_filter === 'active') ? 1 : 0;
}

if (!empty($search)) {
    $query .= " AND (name LIKE ? OR email LIKE ? OR phone LIKE ?)";
    $search_term = "%$search%";
    $params[] = $search_term;
    $params[] = $search_term;
    $params[] = $search_term;
}

$query .= " ORDER BY role, name";

$stmt = $pdo->prepare($query);
$stmt->execute($params);
$users = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Users | Luxury Salon Admin</title>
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
        
        /* Sidebar - same as before */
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
        
        .main-content {
            flex: 1;
            margin-left: 250px;
            padding: 2rem;
        }
        
        .page-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 2rem;
        }
        
        .page-header h1 {
            color: var(--dark);
            font-size: 1.8rem;
        }
        
        /* Filter Section */
        .filter-section {
            background: white;
            border-radius: 12px;
            padding: 1.5rem;
            margin-bottom: 1.5rem;
            box-shadow: 0 5px 15px rgba(0,0,0,0.05);
        }
        
        .filter-form {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1rem;
            align-items: end;
        }
        
        .form-group {
            margin-bottom: 0;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 0.5rem;
            color: var(--dark);
            font-weight: 500;
            font-size: 0.9rem;
        }
        
        .form-control {
            width: 100%;
            padding: 0.6rem 0.8rem;
            border: 1px solid #dee2e6;
            border-radius: 8px;
            font-size: 0.9rem;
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
        
        .btn-success {
            background: #28a745;
            color: white;
        }
        
        .btn-danger {
            background: #dc3545;
            color: white;
        }
        
        .btn-sm {
            padding: 0.4rem 0.8rem;
            font-size: 0.8rem;
        }
        
        /* Users Grid */
        .users-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
            gap: 1.5rem;
            margin-bottom: 2rem;
        }
        
        .user-card {
            background: white;
            border-radius: 15px;
            padding: 1.5rem;
            box-shadow: 0 5px 15px rgba(0,0,0,0.05);
            transition: transform 0.3s ease;
            position: relative;
        }
        
        .user-card:hover {
            transform: translateY(-5px);
        }
        
        .user-header {
            display: flex;
            align-items: center;
            gap: 1rem;
            margin-bottom: 1rem;
        }
        
        .user-avatar {
            width: 70px;
            height: 70px;
            border-radius: 50%;
            overflow: hidden;
            background: linear-gradient(135deg, var(--primary), #7B5DC9);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 1.5rem;
            font-weight: 700;
        }
        
        .user-avatar img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }
        
        .user-info h3 {
            margin-bottom: 0.3rem;
            color: var(--dark);
        }
        
        .user-role {
            display: inline-block;
            padding: 0.3rem 0.8rem;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 600;
            margin-bottom: 0.5rem;
        }
        
        .role-admin {
            background: #8A6FDF;
            color: white;
        }
        
        .role-stylist {
            background: #FF8A8C;
            color: white;
        }
        
        .role-receptionist {
            background: #FFD166;
            color: var(--dark);
        }
        
        .user-status {
            position: absolute;
            top: 1rem;
            right: 1rem;
        }
        
        .status-badge {
            padding: 0.3rem 0.8rem;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 600;
        }
        
        .status-active {
            background: #d4edda;
            color: #155724;
        }
        
        .status-inactive {
            background: #f8d7da;
            color: #721c24;
        }
        
        .user-details {
            color: var(--gray);
            font-size: 0.9rem;
            margin-bottom: 1rem;
        }
        
        .user-details p {
            margin-bottom: 0.5rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        
        .user-actions {
            display: flex;
            gap: 0.5rem;
            margin-top: 1rem;
        }
        
        /* Modal */
        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0,0,0,0.5);
            z-index: 1000;
            align-items: center;
            justify-content: center;
        }
        
        .modal-content {
            background: white;
            border-radius: 12px;
            width: 90%;
            max-width: 600px;
            max-height: 90vh;
            overflow-y: auto;
        }
        
        .modal-header {
            padding: 1.5rem;
            border-bottom: 1px solid #e9ecef;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .modal-header h3 {
            color: var(--dark);
            margin: 0;
        }
        
        .modal-close {
            background: none;
            border: none;
            font-size: 1.5rem;
            cursor: pointer;
            color: var(--gray);
        }
        
        .modal-body {
            padding: 1.5rem;
        }
        
        /* Form Styles */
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
            
            .page-header {
                flex-direction: column;
                align-items: flex-start;
                gap: 1rem;
            }
            
            .users-grid {
                grid-template-columns: 1fr;
            }
            
            .filter-form {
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
            <small style="font-size: 0.8rem; opacity: 0.7;">Admin Panel</small>
        </div>
        
        <ul class="sidebar-nav">
            <li><a href="dashboard.php"><i class="fas fa-home"></i> <span>Dashboard</span></a></li>
            <li><a href="users.php" class="active"><i class="fas fa-users"></i> <span>Users</span></a></li>
            <li><a href="services.php"><i class="fas fa-spa"></i> <span>Services</span></a></li>
            <li><a href="appointments.php"><i class="fas fa-calendar-check"></i> <span>Appointments</span></a></li>
            <li><a href="reports.php"><i class="fas fa-chart-bar"></i> <span>Reports</span></a></li>
            <li><a href="../logout.php"><i class="fas fa-sign-out-alt"></i> <span>Logout</span></a></li>
        </ul>
    </aside>
    
    <!-- Main Content -->
    <div class="main-content">
        <div class="page-header">
            <h1><i class="fas fa-users"></i> User Management</h1>
            <button class="btn btn-primary" onclick="openAddModal()">
                <i class="fas fa-user-plus"></i> Add New User
            </button>
        </div>
        
        <?php if ($message): ?>
            <div class="alert alert-success"><?php echo htmlspecialchars($message); ?></div>
        <?php endif; ?>
        
        <?php if ($error): ?>
            <div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>
        
        <!-- Filter Section -->
        <div class="filter-section">
            <form method="GET" action="" class="filter-form">
                <div class="form-group">
                    <label for="role">Role</label>
                    <select id="role" name="role" class="form-control">
                        <option value="all" <?php echo $role_filter === 'all' ? 'selected' : ''; ?>>All Roles</option>
                        <option value="admin" <?php echo $role_filter === 'admin' ? 'selected' : ''; ?>>Admin</option>
                        <option value="stylist" <?php echo $role_filter === 'stylist' ? 'selected' : ''; ?>>Stylist</option>
                        <option value="receptionist" <?php echo $role_filter === 'receptionist' ? 'selected' : ''; ?>>Receptionist</option>
                    </select>
                </div>
                
                <div class="form-group">
                    <label for="status">Status</label>
                    <select id="status" name="status" class="form-control">
                        <option value="all" <?php echo $status_filter === 'all' ? 'selected' : ''; ?>>All Status</option>
                        <option value="active" <?php echo $status_filter === 'active' ? 'selected' : ''; ?>>Active</option>
                        <option value="inactive" <?php echo $status_filter === 'inactive' ? 'selected' : ''; ?>>Inactive</option>
                    </select>
                </div>
                
                <div class="form-group">
                    <label for="search">Search</label>
                    <input type="text" id="search" name="search" class="form-control" placeholder="Name, email, or phone" value="<?php echo htmlspecialchars($search); ?>">
                </div>
                
                <div class="form-group">
                    <button type="submit" class="btn btn-primary" style="width: 100%;">
                        <i class="fas fa-filter"></i> Filter
                    </button>
                </div>
            </form>
        </div>
        
        <!-- Users Grid -->
        <?php if (empty($users)): ?>
            <div style="text-align: center; padding: 4rem; background: white; border-radius: 15px; color: var(--gray);">
                <i class="fas fa-users" style="font-size: 3rem; margin-bottom: 1rem; opacity: 0.5;"></i><br>
                No users found
                <?php if (!empty($search) || $role_filter !== 'all' || $status_filter !== 'all'): ?>
                    <p style="margin-top: 1rem;">Try adjusting your filters</p>
                <?php endif; ?>
            </div>
        <?php else: ?>
            <div class="users-grid">
                <?php foreach ($users as $user): ?>
                    <div class="user-card">
                        <div class="user-header">
                            <div class="user-avatar">
                                <?php if ($user['profile_image']): ?>
                                    <img src="../assets/images/stylists/<?php echo htmlspecialchars($user['profile_image']); ?>" alt="<?php echo htmlspecialchars($user['name']); ?>">
                                <?php else: ?>
                                    <?php echo strtoupper(substr($user['name'], 0, 1)); ?>
                                <?php endif; ?>
                            </div>
                            <div class="user-info">
                                <h3><?php echo htmlspecialchars($user['name']); ?></h3>
                                <span class="user-role role-<?php echo $user['role']; ?>">
                                    <?php echo ucfirst($user['role']); ?>
                                </span>
                            </div>
                        </div>
                        
                        <div class="user-status">
                            <span class="status-badge <?php echo $user['is_active'] ? 'status-active' : 'status-inactive'; ?>">
                                <?php echo $user['is_active'] ? 'Active' : 'Inactive'; ?>
                            </span>
                        </div>
                        
                        <div class="user-details">
                            <p><i class="fas fa-envelope"></i> <?php echo htmlspecialchars($user['email']); ?></p>
                            <?php if ($user['phone']): ?>
                                <p><i class="fas fa-phone"></i> <?php echo htmlspecialchars($user['phone']); ?></p>
                            <?php endif; ?>
                            <?php if ($user['specialization'] && $user['role'] === 'stylist'): ?>
                                <p><i class="fas fa-certificate"></i> <?php echo htmlspecialchars($user['specialization']); ?></p>
                            <?php endif; ?>
                            <?php if ($user['bio']): ?>
                                <p><i class="fas fa-info-circle"></i> <?php echo htmlspecialchars(substr($user['bio'], 0, 80)); ?>...</p>
                            <?php endif; ?>
                        </div>
                        
                        <div class="user-actions">
                            <button class="btn btn-primary btn-sm" onclick="openEditModal(<?php echo $user['id']; ?>)">
                                <i class="fas fa-edit"></i> Edit
                            </button>
                            <a href="?toggle=<?php echo $user['id']; ?>" class="btn btn-sm <?php echo $user['is_active'] ? 'btn-danger' : 'btn-success'; ?>">
                                <i class="fas fa-power-off"></i> <?php echo $user['is_active'] ? 'Deactivate' : 'Activate'; ?>
                            </a>
                            <?php if ($user['id'] != $_SESSION['user_id']): ?>
                                <a href="?delete=<?php echo $user['id']; ?>" 
                                   class="btn btn-danger btn-sm"
                                   onclick="return confirm('Are you sure you want to delete this user? This action cannot be undone.');">
                                    <i class="fas fa-trash"></i> Delete
                                </a>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
    
    <!-- Add User Modal -->
    <div id="addModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3><i class="fas fa-user-plus"></i> Add New User</h3>
                <button class="modal-close" onclick="closeModal('addModal')">&times;</button>
            </div>
            <div class="modal-body">
                <form method="POST" action="" enctype="multipart/form-data" id="addUserForm">
                    <div class="form-group">
                        <label for="name">Full Name *</label>
                        <input type="text" id="name" name="name" class="form-control" required>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label for="email">Email Address *</label>
                            <input type="email" id="email" name="email" class="form-control" required>
                        </div>
                        
                        <div class="form-group">
                            <label for="password">Password *</label>
                            <input type="password" id="password" name="password" class="form-control" required minlength="6">
                        </div>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label for="role">Role *</label>
                            <select id="role" name="role" class="form-control" required>
                                <option value="">Select Role</option>
                                <option value="admin">Administrator</option>
                                <option value="stylist">Stylist</option>
                                <option value="receptionist">Receptionist</option>
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <label for="phone">Phone Number</label>
                            <input type="tel" id="phone" name="phone" class="form-control">
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label for="specialization">Specialization (for stylists)</label>
                        <input type="text" id="specialization" name="specialization" class="form-control" placeholder="e.g., Hair Coloring, Makeup, etc.">
                    </div>
                    
                    <div class="form-group">
                        <label for="bio">Bio / Description</label>
                        <textarea id="bio" name="bio" class="form-control" rows="3"></textarea>
                    </div>
                    
                    <div class="form-group">
                        <label for="profile_image">Profile Image</label>
                        <input type="file" id="profile_image" name="profile_image" class="form-control" 
                               accept="image/jpeg,image/png,image/jpg,image/gif,image/webp">
                        <div class="image-preview" id="addImagePreview"></div>
                    </div>
                    
                    <div class="form-group">
                        <div style="display: flex; align-items: center; gap: 0.5rem;">
                            <input type="checkbox" id="is_active" name="is_active" checked>
                            <label for="is_active">Active User</label>
                        </
                    
                    <div class="form-group" id="featuredGroup" style="display: none;">
                        <div style="display: flex; align-items: center; gap: 0.5rem;">
                            <input type="checkbox" id="is_featured" name="is_featured">
                            <label for="is_featured">Featured on Homepage (Stylists only)</label>
                        </div>
                        <small style="color: var(--gray); display: block; margin-top: 0.5rem;">Only 3 featured stylists will appear on the homepage</small>
                    </div>div>
                    </div>
                    
                    <div style="display: flex; justify-content: flex-end; gap: 1rem; margin-top: 2rem;">
                        <button type="button" class="btn" onclick="closeModal('addModal')">Cancel</button>
                        <button type="submit" name="add_user" class="btn btn-primary">Add User</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <!-- Edit User Modal (will be loaded via AJAX) -->
    <div id="editModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3><i class="fas fa-edit"></i> Edit User</h3>
                <button class="modal-close" onclick="closeModal('editModal')">&times;</button>
            </div>
            <div class="modal-body" id="editModalBody">
                <!-- Content loaded via AJAX -->
            </div>
        </div>
    </div>
    
    <script>
        // Modal functions
        function openAddModal() {
            document.getElementById('addModal').style.display = 'flex';
        }
        
        function openEditModal(userId) {
            // Load user data via AJAX
            fetch('get-user.php?id=' + userId)
                .then(response => response.text())
                .then(data => {
                    document.getElementById('editModalBody').innerHTML = data;
                    document.getElementById('editModal').style.display = 'flex';
                })
                .catch(error => {
                    alert('Error loading user data');
                    console.error(error);
                });
        }
        
        function closeModal(modalId) {
            document.getElementById(modalId).style.display = 'none';
        }
        
        // Image preview for add form
        document.getElementById('profile_image').addEventListener('change', function(e) {
            const preview = document.getElementById('addImagePreview');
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
        
        // Show/hide featured checkbox based on role
        const roleSelect = document.getElementById('role');
        const featuredGroup = document.getElementById('featuredGroup');
        
        if (roleSelect) {
            roleSelect.addEventListener('change', function() {
                if (this.value === 'stylist') {
                    featuredGroup.style.display = 'block';
                } else {
                    featuredGroup.style.display = 'none';
                    document.getElementById('is_featured').checked = false;
                }
            });
            
            // Check initial state
            if (roleSelect.value === 'stylist') {
                featuredGroup.style.display = 'block';
            }
        }
        
        // Close modal when clicking outside
        window.addEventListener('click', function(e) {
            if (e.target.classList.contains('modal')) {
                e.target.style.display = 'none';
            }
        });
        
        // Form validation
        document.getElementById('addUserForm').addEventListener('submit', function(e) {
            const password = document.getElementById('password').value;
            const email = document.getElementById('email').value;
            
            if (password.length < 6) {
                e.preventDefault();
                alert('Password must be at least 6 characters long.');
                return;
            }
            
            if (!email.includes('@') || !email.includes('.')) {
                e.preventDefault();
                alert('Please enter a valid email address.');
                return;
            }
        });
        
        // Auto-submit filters on change
        document.getElementById('role').addEventListener('change', function() {
            this.form.submit();
        });
        
        document.getElementById('status').addEventListener('change', function() {
            this.form.submit();
        });
    </script>
</body>
</html>