<?php
require_once '../config/auth.php';
require_once '../config/db.php';

// Write clean, commented PHP (OOP), reusable components, and follow MVC-like structure.
Auth::requireRole(['receptionist', 'admin']);

$pdo = Database::getInstance();
$message = '';
$error = '';

// Handle customer creation/update
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['add_customer']) || isset($_POST['update_customer'])) {
        $name = trim($_POST['name']);
        $email = trim($_POST['email']);
        $phone = trim($_POST['phone']);
        $address = trim($_POST['address']);
        $date_of_birth = $_POST['date_of_birth'] ?: null;
        $preferences = trim($_POST['preferences']);
        $customer_id = isset($_POST['customer_id']) ? (int)$_POST['customer_id'] : null;
        
        // Validate
        if (empty($name) || empty($email) || empty($phone)) {
            $error = 'Please fill in all required fields.';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = 'Please enter a valid email address.';
        } else {
            try {
                if (isset($_POST['add_customer'])) {
                    // Check if email already exists
                    $stmt = $pdo->prepare("SELECT id FROM customers WHERE email = ?");
                    $stmt->execute([$email]);
                    
                    if ($stmt->fetch()) {
                        $error = 'A customer with this email already exists.';
                    } else {
                        // Create new customer
                        $stmt = $pdo->prepare("
                            INSERT INTO customers (name, email, phone, address, date_of_birth, preferences) 
                            VALUES (?, ?, ?, ?, ?, ?)
                        ");
                        $stmt->execute([$name, $email, $phone, $address, $date_of_birth, $preferences]);
                        $message = 'Customer added successfully!';
                    }
                } else {
                    // Update existing customer
                    $stmt = $pdo->prepare("
                        UPDATE customers SET 
                        name = ?, email = ?, phone = ?, address = ?, 
                        date_of_birth = ?, preferences = ?
                        WHERE id = ?
                    ");
                    $stmt->execute([$name, $email, $phone, $address, $date_of_birth, $preferences, $customer_id]);
                    $message = 'Customer updated successfully!';
                }
            } catch (PDOException $e) {
                $error = 'Error saving customer: ' . $e->getMessage();
            }
        }
    }
}

// Handle customer deletion
if (isset($_GET['delete'])) {
    $customer_id = (int)$_GET['delete'];
    
    try {
        $stmt = $pdo->prepare("DELETE FROM customers WHERE id = ?");
        $stmt->execute([$customer_id]);
        $message = 'Customer deleted successfully!';
    } catch (PDOException $e) {
        $error = 'Error deleting customer: ' . $e->getMessage();
    }
}

// Search and filter
$search = $_GET['search'] ?? '';
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$per_page = 15;
$offset = ($page - 1) * $per_page;

// Build query
$query = "SELECT * FROM customers WHERE 1=1";
$params = [];

if (!empty($search)) {
    $query .= " AND (name LIKE ? OR email LIKE ? OR phone LIKE ?)";
    $search_term = "%$search%";
    $params[] = $search_term;
    $params[] = $search_term;
    $params[] = $search_term;
}

// Get total count
$count_query = str_replace("SELECT *", "SELECT COUNT(*) as total", $query);
$stmt = $pdo->prepare($count_query);
$stmt->execute($params);
$total_customers = $stmt->fetch()['total'];
$total_pages = ceil($total_customers / $per_page);

// Get customers with pagination
$query .= " ORDER BY created_at DESC LIMIT ? OFFSET ?";
$params[] = $per_page;
$params[] = $offset;

$stmt = $pdo->prepare($query);
$stmt->execute($params);
$customers = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Customers | Luxury Salon</title>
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
        
        .main-content {
            flex: 1;
            margin-left: 250px;
            padding: 2rem;
        }
        
        /* Header */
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
        
        /* Buttons */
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
        
        .btn-sm {
            padding: 0.4rem 0.8rem;
            font-size: 0.8rem;
        }
        
        /* Search Bar */
        .search-bar {
            background: white;
            border-radius: 12px;
            padding: 1.5rem;
            margin-bottom: 1.5rem;
            box-shadow: 0 5px 15px rgba(0,0,0,0.05);
        }
        
        .search-form {
            display: flex;
            gap: 1rem;
        }
        
        .search-form input {
            flex: 1;
            padding: 0.8rem 1rem;
            border: 1px solid #dee2e6;
            border-radius: 8px;
            font-size: 1rem;
        }
        
        /* Customers Grid */
        .customers-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
            gap: 1.5rem;
            margin-bottom: 2rem;
        }
        
        .customer-card {
            background: white;
            border-radius: 12px;
            padding: 1.5rem;
            box-shadow: 0 5px 15px rgba(0,0,0,0.05);
            transition: transform 0.3s ease;
        }
        
        .customer-card:hover {
            transform: translateY(-5px);
        }
        
        .customer-avatar {
            width: 60px;
            height: 60px;
            background: linear-gradient(135deg, var(--primary), #7B5DC9);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 1.5rem;
            font-weight: 700;
            margin-bottom: 1rem;
        }
        
        .customer-info h3 {
            margin-bottom: 0.5rem;
            color: var(--dark);
        }
        
        .customer-contact {
            color: var(--gray);
            margin-bottom: 0.5rem;
            font-size: 0.9rem;
        }
        
        .customer-contact i {
            width: 20px;
            color: var(--primary);
        }
        
        .customer-stats {
            display: flex;
            gap: 1rem;
            margin-top: 1rem;
            padding-top: 1rem;
            border-top: 1px solid #e9ecef;
            font-size: 0.9rem;
        }
        
        .stat-item {
            text-align: center;
        }
        
        .stat-number {
            font-weight: 700;
            color: var(--primary);
            display: block;
        }
        
        .stat-label {
            color: var(--gray);
            font-size: 0.8rem;
        }
        
        .customer-actions {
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
            max-width: 500px;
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
        }
        
        /* Pagination */
        .pagination {
            display: flex;
            justify-content: center;
            gap: 0.5rem;
            margin-top: 2rem;
        }
        
        .page-link {
            padding: 0.5rem 1rem;
            background: white;
            border: 1px solid #dee2e6;
            border-radius: 8px;
            color: var(--dark);
            text-decoration: none;
            transition: all 0.3s ease;
        }
        
        .page-link:hover {
            background: var(--primary);
            color: white;
            border-color: var(--primary);
        }
        
        .active .page-link {
            background: var(--primary);
            color: white;
            border-color: var(--primary);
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
            
            .search-form {
                flex-direction: column;
            }
            
            .customers-grid {
                grid-template-columns: 1fr;
            }
            
            .page-header {
                flex-direction: column;
                align-items: flex-start;
                gap: 1rem;
            }
        }
    </style>
</head>
<body>
    <!-- Sidebar -->
    <aside class="sidebar">
        <div class="logo">
            <h2>LUXURY<span>SALON</span></h2>
            <small style="font-size: 0.8rem; opacity: 0.7;">Reception Panel</small>
        </div>
        
        <ul class="sidebar-nav">
            <li><a href="dashboard.php"><i class="fas fa-home"></i> <span>Dashboard</span></a></li>
            <li><a href="appointments.php"><i class="fas fa-calendar-plus"></i> <span>Appointments</span></a></li>
            <li><a href="customers.php" class="active"><i class="fas fa-users"></i> <span>Customers</span></a></li>
            <li><a href="../logout.php"><i class="fas fa-sign-out-alt"></i> <span>Logout</span></a></li>
        </ul>
    </aside>
    
    <!-- Main Content -->
    <div class="main-content">
        <div class="page-header">
            <h1><i class="fas fa-users"></i> Customer Management</h1>
            <button class="btn btn-primary" onclick="openAddModal()">
                <i class="fas fa-user-plus"></i> Add New Customer
            </button>
        </div>
        
        <?php if ($message): ?>
            <div class="alert alert-success"><?php echo htmlspecialchars($message); ?></div>
        <?php endif; ?>
        
        <?php if ($error): ?>
            <div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>
        
        <!-- Search Bar -->
        <div class="search-bar">
            <form method="GET" action="" class="search-form">
                <input type="text" name="search" placeholder="Search customers by name, email, or phone..." 
                       value="<?php echo htmlspecialchars($search); ?>">
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-search"></i> Search
                </button>
                <?php if (!empty($search)): ?>
                    <a href="customers.php" class="btn">
                        <i class="fas fa-times"></i> Clear
                    </a>
                <?php endif; ?>
            </form>
        </div>
        
        <!-- Customers Grid -->
        <?php if (empty($customers)): ?>
            <div style="text-align: center; padding: 4rem; background: white; border-radius: 12px; color: var(--gray);">
                <i class="fas fa-users" style="font-size: 3rem; margin-bottom: 1rem; opacity: 0.5;"></i><br>
                No customers found
                <?php if (!empty($search)): ?>
                    <p style="margin-top: 1rem;">Try a different search term</p>
                <?php endif; ?>
            </div>
        <?php else: ?>
            <div class="customers-grid">
                <?php foreach ($customers as $customer): ?>
                    <?php
                    // Get customer appointment stats
                    $stmt = $pdo->prepare("
                        SELECT 
                            COUNT(*) as total_appointments,
                            SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) as completed_appointments
                        FROM appointments 
                        WHERE customer_id = ?
                    ");
                    $stmt->execute([$customer['id']]);
                    $stats = $stmt->fetch();
                    ?>
                    <div class="customer-card">
                        <div class="customer-avatar">
                            <?php echo strtoupper(substr($customer['name'], 0, 1)); ?>
                        </div>
                        
                        <div class="customer-info">
                            <h3><?php echo htmlspecialchars($customer['name']); ?></h3>
                            
                            <div class="customer-contact">
                                <p><i class="fas fa-envelope"></i> <?php echo htmlspecialchars($customer['email']); ?></p>
                                <p><i class="fas fa-phone"></i> <?php echo htmlspecialchars($customer['phone']); ?></p>
                                <?php if ($customer['address']): ?>
                                    <p><i class="fas fa-map-marker-alt"></i> <?php echo htmlspecialchars(substr($customer['address'], 0, 50)); ?>...</p>
                                <?php endif; ?>
                            </div>
                            
                            <?php if ($customer['preferences']): ?>
                                <p style="font-size: 0.9rem; color: var(--gray); margin-top: 0.5rem;">
                                    <strong>Preferences:</strong> <?php echo htmlspecialchars(substr($customer['preferences'], 0, 80)); ?>...
                                </p>
                            <?php endif; ?>
                            
                            <div class="customer-stats">
                                <div class="stat-item">
                                    <span class="stat-number"><?php echo $stats['total_appointments']; ?></span>
                                    <span class="stat-label">Total Appointments</span>
                                </div>
                                <div class="stat-item">
                                    <span class="stat-number"><?php echo $stats['completed_appointments']; ?></span>
                                    <span class="stat-label">Completed</span>
                                </div>
                                <div class="stat-item">
                                    <span class="stat-number">
                                        <?php 
                                        if ($customer['date_of_birth']) {
                                            $birthday = new DateTime($customer['date_of_birth']);
                                            $today = new DateTime();
                                            $age = $today->diff($birthday)->y;
                                            echo $age;
                                        } else {
                                            echo 'N/A';
                                        }
                                        ?>
                                    </span>
                                    <span class="stat-label">Years Old</span>
                                </div>
                            </div>
                            
                            <div class="customer-actions">
                                <button class="btn btn-primary btn-sm" onclick="openEditModal(<?php echo $customer['id']; ?>)">
                                    <i class="fas fa-edit"></i> Edit
                                </button>
                                <a href="customers.php?delete=<?php echo $customer['id']; ?>" 
                                   class="btn btn-danger btn-sm"
                                   onclick="return confirm('Are you sure you want to delete this customer?');">
                                    <i class="fas fa-trash"></i> Delete
                                </a>
                                <a href="appointments.php?action=create&customer_id=<?php echo $customer['id']; ?>" 
                                   class="btn btn-success btn-sm">
                                    <i class="fas fa-calendar-plus"></i> Book
                                </a>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
            
            <!-- Pagination -->
            <?php if ($total_pages > 1): ?>
                <div class="pagination">
                    <?php if ($page > 1): ?>
                        <a class="page-link" href="?page=<?php echo $page - 1; ?>&search=<?php echo urlencode($search); ?>">
                            <i class="fas fa-chevron-left"></i>
                        </a>
                    <?php endif; ?>
                    
                    <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                        <?php if ($i == 1 || $i == $total_pages || ($i >= $page - 2 && $i <= $page + 2)): ?>
                            <a class="page-link <?php echo $i == $page ? 'active' : ''; ?>" 
                               href="?page=<?php echo $i; ?>&search=<?php echo urlencode($search); ?>">
                                <?php echo $i; ?>
                            </a>
                        <?php elseif ($i == 2 && $page > 4): ?>
                            <span class="page-link">...</span>
                        <?php elseif ($i == $total_pages - 1 && $page < $total_pages - 3): ?>
                            <span class="page-link">...</span>
                        <?php endif; ?>
                    <?php endfor; ?>
                    
                    <?php if ($page < $total_pages): ?>
                        <a class="page-link" href="?page=<?php echo $page + 1; ?>&search=<?php echo urlencode($search); ?>">
                            <i class="fas fa-chevron-right"></i>
                        </a>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        <?php endif; ?>
        
        <div style="text-align: center; margin-top: 2rem; color: var(--gray); font-size: 0.9rem;">
            Total Customers: <?php echo $total_customers; ?>
            <?php if (!empty($search)): ?>
                (Filtered)
            <?php endif; ?>
        </div>
    </div>
    
    <!-- Add Customer Modal -->
    <div id="addModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3><i class="fas fa-user-plus"></i> Add New Customer</h3>
                <button class="modal-close" onclick="closeModal('addModal')">&times;</button>
            </div>
            <div class="modal-body">
                <form method="POST" action="" id="addCustomerForm">
                    <div class="form-group">
                        <label for="name">Full Name *</label>
                        <input type="text" id="name" name="name" class="form-control" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="email">Email Address *</label>
                        <input type="email" id="email" name="email" class="form-control" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="phone">Phone Number *</label>
                        <input type="tel" id="phone" name="phone" class="form-control" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="address">Address</label>
                        <textarea id="address" name="address" class="form-control" rows="2"></textarea>
                    </div>
                    
                    <div class="form-group">
                        <label for="date_of_birth">Date of Birth</label>
                        <input type="date" id="date_of_birth" name="date_of_birth" class="form-control">
                    </div>
                    
                    <div class="form-group">
                        <label for="preferences">Preferences & Notes</label>
                        <textarea id="preferences" name="preferences" class="form-control" rows="3" 
                                  placeholder="Any allergies, preferences, or special requirements..."></textarea>
                    </div>
                    
                    <div style="display: flex; justify-content: flex-end; gap: 1rem; margin-top: 2rem;">
                        <button type="button" class="btn" onclick="closeModal('addModal')">Cancel</button>
                        <button type="submit" name="add_customer" class="btn btn-primary">Add Customer</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <!-- Edit Customer Modal (Will be populated via AJAX) -->
    <div id="editModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3><i class="fas fa-edit"></i> Edit Customer</h3>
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
        
        function openEditModal(customerId) {
            // Load customer data via AJAX
            fetch('get-customer.php?id=' + customerId)
                .then(response => response.text())
                .then(data => {
                    document.getElementById('editModalBody').innerHTML = data;
                    document.getElementById('editModal').style.display = 'flex';
                })
                .catch(error => {
                    alert('Error loading customer data');
                    console.error(error);
                });
        }
        
        function closeModal(modalId) {
            document.getElementById(modalId).style.display = 'none';
        }
        
        // Close modal when clicking outside
        window.addEventListener('click', function(e) {
            if (e.target.classList.contains('modal')) {
                e.target.style.display = 'none';
            }
        });
        
        // Form validation
        document.getElementById('addCustomerForm').addEventListener('submit', function(e) {
            const email = document.getElementById('email').value;
            const phone = document.getElementById('phone').value;
            
            // Basic email validation
            if (!email.includes('@') || !email.includes('.')) {
                e.preventDefault();
                alert('Please enter a valid email address.');
                return;
            }
            
            // Basic phone validation (at least 10 digits)
            const phoneDigits = phone.replace(/\D/g, '');
            if (phoneDigits.length < 10) {
                e.preventDefault();
                alert('Please enter a valid phone number (at least 10 digits).');
                return;
            }
        });
    </script>
</body>
</html>