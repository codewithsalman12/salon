<?php
require_once '../config/auth.php';
require_once '../config/db.php';

// Write clean, commented PHP (OOP), reusable components, and follow MVC-like structure.
Auth::requireRole(['admin']);

$pdo = Database::getInstance();
$message = '';
$error = '';

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['add_service'])) {
        // Add new service
        $name = trim($_POST['name']);
        $description = trim($_POST['description']);
        $category = $_POST['category'];
        $duration = (int)$_POST['duration'];
        $price = (float)$_POST['price'];
        $is_active = isset($_POST['is_active']) ? 1 : 0;
        
        // Handle image upload
        $image_name = null;
        if (isset($_FILES['service_image']) && $_FILES['service_image']['error'] === 0) {
            $allowed_types = ['image/jpeg', 'image/png', 'image/jpg', 'image/gif', 'image/webp'];
            $max_size = 5 * 1024 * 1024; // 5MB
            
            if (in_array($_FILES['service_image']['type'], $allowed_types) && 
                $_FILES['service_image']['size'] <= $max_size) {
                
                $extension = pathinfo($_FILES['service_image']['name'], PATHINFO_EXTENSION);
                $image_name = 'service_' . time() . '_' . uniqid() . '.' . $extension;
                $upload_dir = __DIR__ . '/../assets/images/services/';
                $upload_path = $upload_dir . $image_name;
                
                // Create directory if it doesn't exist
                if (!is_dir($upload_dir)) {
                    mkdir($upload_dir, 0755, true);
                }
                
                if (move_uploaded_file($_FILES['service_image']['tmp_name'], $upload_path)) {
                    // Image uploaded successfully
                } else {
                    $error = 'Failed to upload image.';
                }
            } else {
                $error = 'Invalid image file. Please upload JPEG, PNG, GIF, or WebP images under 5MB.';
            }
        }
        
        if (!$error) {
            try {
                $stmt = $pdo->prepare("
                    INSERT INTO services (name, description, category, duration, price, image, is_active) 
                    VALUES (?, ?, ?, ?, ?, ?, ?)
                ");
                $stmt->execute([$name, $description, $category, $duration, $price, $image_name, $is_active]);
                $message = 'Service added successfully!';
            } catch (PDOException $e) {
                $error = 'Error adding service: ' . $e->getMessage();
            }
        }
    } elseif (isset($_POST['update_service'])) {
        // Update existing service
        $id = (int)$_POST['service_id'];
        $name = trim($_POST['name']);
        $description = trim($_POST['description']);
        $category = $_POST['category'];
        $duration = (int)$_POST['duration'];
        $price = (float)$_POST['price'];
        $is_active = isset($_POST['is_active']) ? 1 : 0;
        
        try {
            // Check if we need to update image
            if (isset($_FILES['service_image']) && $_FILES['service_image']['error'] === 0) {
                $allowed_types = ['image/jpeg', 'image/png', 'image/jpg', 'image/gif', 'image/webp'];
                $max_size = 5 * 1024 * 1024;
                
                if (in_array($_FILES['service_image']['type'], $allowed_types) && 
                    $_FILES['service_image']['size'] <= $max_size) {
                    
                    $extension = pathinfo($_FILES['service_image']['name'], PATHINFO_EXTENSION);
                    $image_name = 'service_' . time() . '_' . uniqid() . '.' . $extension;
                    $upload_dir = __DIR__ . '/../assets/images/services/';
                    $upload_path = $upload_dir . $image_name;
                    
                    // Create directory if it doesn't exist
                    if (!is_dir($upload_dir)) {
                        mkdir($upload_dir, 0755, true);
                    }
                    
                    if (move_uploaded_file($_FILES['service_image']['tmp_name'], $upload_path)) {
                        // Delete old image if exists
                        $stmt = $pdo->prepare("SELECT image FROM services WHERE id = ?");
                        $stmt->execute([$id]);
                        $old_image = $stmt->fetchColumn();
                        
                        if ($old_image && file_exists($upload_dir . $old_image)) {
                            unlink($upload_dir . $old_image);
                        }
                        
                        // Update with new image
                        $stmt = $pdo->prepare("
                            UPDATE services SET 
                            name = ?, description = ?, category = ?, duration = ?, 
                            price = ?, image = ?, is_active = ?, updated_at = CURRENT_TIMESTAMP 
                            WHERE id = ?
                        ");
                        $stmt->execute([$name, $description, $category, $duration, $price, $image_name, $is_active, $id]);
                        $message = 'Service updated successfully!';
                    }
                }
            } else {
                // Update without changing image
                $stmt = $pdo->prepare("
                    UPDATE services SET 
                    name = ?, description = ?, category = ?, duration = ?, 
                    price = ?, is_active = ?, updated_at = CURRENT_TIMESTAMP 
                    WHERE id = ?
                ");
                $stmt->execute([$name, $description, $category, $duration, $price, $is_active, $id]);
                $message = 'Service updated successfully!';
            }
        } catch (PDOException $e) {
            $error = 'Error updating service: ' . $e->getMessage();
        }
    } elseif (isset($_POST['delete_service'])) {
        // Delete service
        $id = (int)$_POST['service_id'];
        
        try {
            // Get image name before deletion
            $stmt = $pdo->prepare("SELECT image FROM services WHERE id = ?");
            $stmt->execute([$id]);
            $image_name = $stmt->fetchColumn();
            
            // Delete service
            $stmt = $pdo->prepare("DELETE FROM services WHERE id = ?");
            $stmt->execute([$id]);
            
            // Delete associated image file
            if ($image_name && file_exists('../assets/images/services/' . $image_name)) {
                unlink('../assets/images/services/' . $image_name);
            }
            
            $message = 'Service deleted successfully!';
        } catch (PDOException $e) {
            $error = 'Error deleting service: ' . $e->getMessage();
        }
    }
}

// Get filter parameters
$category_filter = $_GET['category'] ?? 'all';
$search_filter = $_GET['search'] ?? '';

// Fetch all services
try {
    $query = "SELECT * FROM services WHERE 1=1";
    $params = [];
    
    if ($category_filter !== 'all') {
        $query .= " AND category = ?";
        $params[] = $category_filter;
    }
    
    if (!empty($search_filter)) {
        $query .= " AND (name LIKE ? OR description LIKE ?)";
        $search_term = "%$search_filter%";
        $params[] = $search_term;
        $params[] = $search_term;
    }
    
    $query .= " ORDER BY created_at DESC";
    
    $stmt = $pdo->prepare($query);
    $stmt->execute($params);
    $services = $stmt->fetchAll();
} catch (PDOException $e) {
    $error = 'Error fetching services: ' . $e->getMessage();
    $services = [];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Services | Luxury Salon Admin</title>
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
        
        /* Include sidebar styles from dashboard */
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
            padding-bottom: 1rem;
            border-bottom: 2px solid #e9ecef;
        }
        
        .page-header h1 {
            color: var(--dark);
            font-size: 1.8rem;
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
            font-size: 0.875rem;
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
        
        /* Services Grid */
        .services-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
            gap: 1.5rem;
            margin-bottom: 3rem;
        }
        
        .service-card {
            background: white;
            border-radius: 12px;
            overflow: hidden;
            box-shadow: 0 5px 15px rgba(0,0,0,0.05);
            transition: transform 0.3s ease;
        }
        
        .service-card:hover {
            transform: translateY(-5px);
        }
        
        .service-image {
            height: 200px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            position: relative;
            overflow: hidden;
        }
        
        .service-image img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }
        
        .service-details {
            padding: 1.5rem;
        }
        
        .service-category {
            display: inline-block;
            padding: 0.3rem 0.8rem;
            background: #e9ecef;
            border-radius: 20px;
            font-size: 0.8rem;
            color: var(--gray);
            margin-bottom: 0.5rem;
        }
        
        .service-price {
            font-size: 1.5rem;
            font-weight: 700;
            color: var(--primary);
            margin: 0.5rem 0;
        }
        
        .service-actions {
            display: flex;
            gap: 0.5rem;
            margin-top: 1rem;
        }
        
        /* Modal Styles */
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
        
        .form-check {
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        
        .form-check input {
            width: auto;
        }
        
        /* Image preview */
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
            }
            
            .services-grid {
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
            <li><a href="users.php"><i class="fas fa-users"></i> <span>Users</span></a></li>
            <li><a href="services.php" class="active"><i class="fas fa-spa"></i> <span>Services</span></a></li>
            <li><a href="appointments.php"><i class="fas fa-calendar-check"></i> <span>Appointments</span></a></li>
            <li><a href="reports.php"><i class="fas fa-chart-bar"></i> <span>Reports</span></a></li>
            <li><a href="../logout.php"><i class="fas fa-sign-out-alt"></i> <span>Logout</span></a></li>
        </ul>
    </aside>
    
    <!-- Main Content -->
    <div class="main-content">
        <div class="page-header">
            <h1><i class="fas fa-spa"></i> Manage Services</h1>
            <button class="btn btn-primary" onclick="openAddModal()">
                <i class="fas fa-plus"></i> Add New Service
            </button>
        </div>
        
        <?php if ($message): ?>
            <div class="alert alert-success"><?php echo htmlspecialchars($message); ?></div>
        <?php endif; ?>
        
        <?php if ($error): ?>
            <div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>
        
        <!-- Filters Section -->
        <div style="display: flex; gap: 1rem; margin-bottom: 2rem; align-items: flex-end; flex-wrap: wrap;">
            <div style="flex: 1; min-width: 200px;">
                <label for="search" style="display: block; margin-bottom: 0.5rem; font-weight: 500;">Search Services</label>
                <input type="text" id="search" placeholder="Search by name or description..." style="width: 100%; padding: 0.8rem; border: 1px solid #dee2e6; border-radius: 8px;">
            </div>
            
            <div>
                <label for="categoryFilter" style="display: block; margin-bottom: 0.5rem; font-weight: 500;">Category</label>
                <select id="categoryFilter" style="padding: 0.8rem; border: 1px solid #dee2e6; border-radius: 8px;">
                    <option value="all">All Categories</option>
                    <option value="hair" <?php echo $category_filter === 'hair' ? 'selected' : ''; ?>>Hair Services</option>
                    <option value="spa" <?php echo $category_filter === 'spa' ? 'selected' : ''; ?>>Spa & Wellness</option>
                    <option value="nails" <?php echo $category_filter === 'nails' ? 'selected' : ''; ?>>Nail Services</option>
                    <option value="makeup" <?php echo $category_filter === 'makeup' ? 'selected' : ''; ?>>Makeup</option>
                    <option value="other" <?php echo $category_filter === 'other' ? 'selected' : ''; ?>>Other</option>
                </select>
            </div>
            
            <button class="btn btn-primary" onclick="applyFilters()">
                <i class="fas fa-filter"></i> Apply Filters
            </button>
            
            <button class="btn" onclick="clearFilters()" style="background: #6c757d; color: white;">
                <i class="fas fa-times"></i> Clear
            </button>
        </div>
        
        <!-- Services Grid -->
        <div class="services-grid">
            <?php foreach ($services as $service): ?>
                <div class="service-card">
                    <div class="service-image">
                        <?php if ($service['image']): ?>
                            <img src="../assets/images/services/<?php echo htmlspecialchars($service['image']); ?>" 
                                 alt="<?php echo htmlspecialchars($service['name']); ?>">
                        <?php else: ?>
                            <div style="display: flex; align-items: center; justify-content: center; height: 100%; color: white; font-size: 3rem;">
                                <i class="fas fa-spa"></i>
                            </div>
                        <?php endif; ?>
                        <div style="position: absolute; top: 1rem; right: 1rem; background: white; padding: 0.3rem 0.8rem; border-radius: 20px; font-size: 0.8rem; color: <?php echo $service['is_active'] ? '#28a745' : '#dc3545'; ?>;">
                            <?php echo $service['is_active'] ? 'Active' : 'Inactive'; ?>
                        </div>
                    </div>
                    
                    <div class="service-details">
                        <span class="service-category"><?php echo htmlspecialchars(ucfirst($service['category'])); ?></span>
                        <h3><?php echo htmlspecialchars($service['name']); ?></h3>
                        <p style="color: var(--gray); margin: 0.5rem 0; font-size: 0.9rem;">
                            <?php echo htmlspecialchars(substr($service['description'], 0, 100)); ?>...
                        </p>
                        
                        <div style="display: flex; justify-content: space-between; align-items: center; margin-top: 1rem;">
                            <div>
                                <div class="service-price">$<?php echo number_format($service['price'], 2); ?></div>
                                <small style="color: var(--gray);">
                                    <i class="fas fa-clock"></i> <?php echo $service['duration']; ?> mins
                                </small>
                            </div>
                            
                            <div class="service-actions">
                                <button class="btn btn-sm btn-danger" onclick="confirmDelete(<?php echo $service['id']; ?>)">
                                    <i class="fas fa-trash"></i>
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
    
    <!-- Add Service Modal -->
    <div id="addModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3><i class="fas fa-plus"></i> Add New Service</h3>
                <button class="modal-close" onclick="closeModal('addModal')">&times;</button>
            </div>
            <div class="modal-body">
                <form method="POST" action="" enctype="multipart/form-data" id="addServiceForm">
                    <div class="form-group">
                        <label for="name">Service Name *</label>
                        <input type="text" id="name" name="name" class="form-control" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="description">Description</label>
                        <textarea id="description" name="description" class="form-control" rows="3"></textarea>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label for="category">Category *</label>
                            <select id="category" name="category" class="form-control" required>
                                <option value="hair">Hair Services</option>
                                <option value="spa">Spa & Wellness</option>
                                <option value="nails">Nail Services</option>
                                <option value="makeup">Makeup</option>
                                <option value="other">Other</option>
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <label for="duration">Duration (minutes) *</label>
                            <input type="number" id="duration" name="duration" class="form-control" min="15" step="15" required>
                        </div>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label for="price">Price ($) *</label>
                            <input type="number" id="price" name="price" class="form-control" min="0" step="0.01" required>
                        </div>
                        
                        <div class="form-group">
                            <label for="service_image">Service Image</label>
                            <input type="file" id="service_image" name="service_image" class="form-control" 
                                   accept="image/jpeg,image/png,image/jpg,image/gif,image/webp">
                            <div class="image-preview" id="addImagePreview"></div>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <div class="form-check">
                            <input type="checkbox" id="is_active" name="is_active" checked>
                            <label for="is_active">Active Service</label>
                        </div>
                    </div>
                    
                    <div style="display: flex; justify-content: flex-end; gap: 1rem; margin-top: 2rem;">
                        <button type="button" class="btn" onclick="closeModal('addModal')">Cancel</button>
                        <button type="submit" name="add_service" class="btn btn-primary">Add Service</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <!-- Edit Service Modal -->
    <div id="editModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3><i class="fas fa-edit"></i> Edit Service</h3>
                <button class="modal-close" onclick="closeModal('editModal')">&times;</button>
            </div>
            <div class="modal-body">
                <form method="POST" action="" enctype="multipart/form-data" id="editServiceForm">
                    <input type="hidden" id="edit_service_id" name="service_id">
                    
                    <div class="form-group">
                        <label for="edit_name">Service Name *</label>
                        <input type="text" id="edit_name" name="name" class="form-control" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="edit_description">Description</label>
                        <textarea id="edit_description" name="description" class="form-control" rows="3"></textarea>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label for="edit_category">Category *</label>
                            <select id="edit_category" name="category" class="form-control" required>
                                <option value="hair">Hair Services</option>
                                <option value="spa">Spa & Wellness</option>
                                <option value="nails">Nail Services</option>
                                <option value="makeup">Makeup</option>
                                <option value="other">Other</option>
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <label for="edit_duration">Duration (minutes) *</label>
                            <input type="number" id="edit_duration" name="duration" class="form-control" min="15" step="15" required>
                        </div>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label for="edit_price">Price ($) *</label>
                            <input type="number" id="edit_price" name="price" class="form-control" min="0" step="0.01" required>
                        </div>
                        
                        <div class="form-group">
                            <label for="edit_service_image">Service Image</label>
                            <input type="file" id="edit_service_image" name="service_image" class="form-control" 
                                   accept="image/jpeg,image/png,image/jpg,image/gif,image/webp">
                            <div class="image-preview" id="editImagePreview"></div>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <div class="form-check">
                            <input type="checkbox" id="edit_is_active" name="is_active">
                            <label for="edit_is_active">Active Service</label>
                        </div>
                    </div>
                    
                    <div style="display: flex; justify-content: flex-end; gap: 1rem; margin-top: 2rem;">
                        <button type="button" class="btn" onclick="closeModal('editModal')">Cancel</button>
                        <button type="submit" name="update_service" class="btn btn-primary">Update Service</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <!-- Delete Confirmation Modal -->
    <div id="deleteModal" class="modal">
        <div class="modal-content" style="max-width: 400px;">
            <div class="modal-header">
                <h3><i class="fas fa-exclamation-triangle"></i> Confirm Delete</h3>
                <button class="modal-close" onclick="closeModal('deleteModal')">&times;</button>
            </div>
            <div class="modal-body">
                <p>Are you sure you want to delete this service? This action cannot be undone.</p>
                <form method="POST" action="" id="deleteForm">
                    <input type="hidden" id="delete_service_id" name="service_id">
                    
                    <div style="display: flex; justify-content: flex-end; gap: 1rem; margin-top: 2rem;">
                        <button type="button" class="btn" onclick="closeModal('deleteModal')">Cancel</button>
                        <button type="submit" name="delete_service" class="btn btn-danger">Delete Service</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <script>
        // Modal functions
        function openAddModal() {
            document.getElementById('addModal').style.display = 'flex';
        }
        
        function openEditModal(serviceId) {
            // Here you would typically fetch service data via AJAX
            // For simplicity, we'll use a form that reloads the page
            // In a production environment, use AJAX for better UX
            
            // Create a form to edit the service
            const form = document.createElement('form');
            form.method = 'GET';
            form.action = 'edit-service.php';
            form.innerHTML = `<input type="hidden" name="id" value="${serviceId}">`;
            document.body.appendChild(form);
            form.submit();
        }
        
        function closeModal(modalId) {
            document.getElementById(modalId).style.display = 'none';
        }
        
        function confirmDelete(serviceId) {
            document.getElementById('delete_service_id').value = serviceId;
            document.getElementById('deleteModal').style.display = 'flex';
        }
        
        // Image preview for add form
        document.getElementById('service_image').addEventListener('change', function(e) {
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
        
        // Close modal when clicking outside
        window.addEventListener('click', function(e) {
            const modals = document.querySelectorAll('.modal');
            modals.forEach(modal => {
                if (e.target === modal) {
                    modal.style.display = 'none';
                }
            });
        });
        
        // Filter functions
        function applyFilters() {
            const search = document.getElementById('search').value;
            const category = document.getElementById('categoryFilter').value;
            
            let url = 'services.php?';
            if (search) {
                url += 'search=' + encodeURIComponent(search) + '&';
            }
            if (category && category !== 'all') {
                url += 'category=' + encodeURIComponent(category);
            }
            
            window.location.href = url;
        }
        
        function clearFilters() {
            document.getElementById('search').value = '';
            document.getElementById('categoryFilter').value = 'all';
            window.location.href = 'services.php';
        }
        
        // Allow Enter key to apply filters
        document.getElementById('search').addEventListener('keypress', function(e) {
            if (e.key === 'Enter') {
                applyFilters();
            }
        });
        
        // Quick edit functionality (simplified version)
        // In production, implement AJAX for editing without page reload
    </script>
</body>
</html>