<?php
require_once '../config/auth.php';
require_once '../config/db.php';
require_once '../config/functions.php';
require_once '../config/email.php';

// Write clean, commented PHP (OOP), reusable components, and follow MVC-like structure.
Auth::requireRole(['receptionist', 'admin']);

$pdo = Database::getInstance();
$user = Auth::getUser();
$message = '';
$error = '';

// Handle appointment actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['create_appointment'])) {
        $customer_id = (int)$_POST['customer_id'];
        $service_id = (int)$_POST['service_id'];
        $stylist_id = !empty($_POST['stylist_id']) ? (int)$_POST['stylist_id'] : null;
        $date = $_POST['date'];
        $time = $_POST['time'];
        $notes = sanitize($_POST['notes']);
        
        // Validate
        if (empty($customer_id) || empty($service_id) || empty($date) || empty($time)) {
            $error = 'Please fill in all required fields.';
        } else {
            try {
                // Get service details
                $stmt = $pdo->prepare("SELECT price, duration FROM services WHERE id = ?");
                $stmt->execute([$service_id]);
                $service = $stmt->fetch();
                
                if (!$service) {
                    $error = 'Selected service not found.';
                } else {
                    // Check for time slot availability
                    $stmt = $pdo->prepare("
                        SELECT COUNT(*) FROM appointments 
                        WHERE date = ? AND time = ? AND stylist_id = ? AND status NOT IN ('cancelled')
                    ");
                    $stmt->execute([$date, $time, $stylist_id]);
                    $existing = $stmt->fetchColumn();
                    
                    if ($existing > 0) {
                        $error = 'The selected time slot is already booked.';
                    } else {
                        // Create appointment
                        $stmt = $pdo->prepare("
                            INSERT INTO appointments 
                            (customer_id, service_id, stylist_id, date, time, duration, price, notes, status) 
                            VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'pending')
                        ");
                        $stmt->execute([
                            $customer_id, 
                            $service_id, 
                            $stylist_id, 
                            $date, 
                            $time, 
                            $service['duration'], 
                            $service['price'], 
                            $notes
                        ]);
                        
                        $appointment_id = $pdo->lastInsertId();
                        
                        // Send confirmation emails
                        try {
                            // Get customer info
                            $stmt = $pdo->prepare("SELECT name, email FROM customers WHERE id = ?");
                            $stmt->execute([$customer_id]);
                            $customer = $stmt->fetch();
                            
                            // Get service name
                            $stmt = $pdo->prepare("SELECT name FROM services WHERE id = ?");
                            $stmt->execute([$service_id]);
                            $service_info = $stmt->fetch();
                            
                            // Get stylist name if assigned
                            $stylist_name = 'Assigned Stylist (TBD)';
                            if ($stylist_id) {
                                $stmt = $pdo->prepare("SELECT name FROM users WHERE id = ?");
                                $stmt->execute([$stylist_id]);
                                $stylist_info = $stmt->fetch();
                                $stylist_name = $stylist_info['name'] ?? 'Assigned Stylist';
                            }
                            
                            // Prepare appointment data
                            $appointmentData = [
                                'id' => $appointment_id,
                                'date' => $date,
                                'time' => $time,
                                'price' => $service['price'],
                                'service_name' => $service_info['name'] ?? 'N/A',
                                'stylist_name' => $stylist_name,
                                'status' => 'pending'
                            ];
                            
                            // Send emails
                            $emailManager = new EmailManager();
                            $customerEmailResult = $emailManager->sendAppointmentConfirmation($appointmentData, $customer['email'], $customer['name']);
                            $adminEmailResult = $emailManager->sendAdminNotification($appointmentData, $customer['name'], $customer['email']);
                            
                            // Set message based on email results
                            if ($customerEmailResult['success'] && $adminEmailResult['success']) {
                                $message = 'Appointment created successfully! Confirmation email sent to ' . htmlspecialchars($customer['email']) . '. Appointment ID: #' . $appointment_id;
                            } else {
                                $message = 'Appointment created successfully! (Appointment ID: #' . $appointment_id . ', but email notification may not have been sent)';
                                error_log("Email sending failed - Customer: {$customer['email']}, Appointment ID: $appointment_id");
                            }
                        } catch (Exception $e) {
                            // Email failed but appointment was created
                            $message = 'Appointment created successfully! Appointment ID: #' . $appointment_id . ' (Email notification could not be sent)';
                            error_log("Email exception in reception appointments: " . $e->getMessage());
                        }
                    }
                }
            } catch (PDOException $e) {
                $error = 'Error creating appointment: ' . $e->getMessage();
            }
        }
    } elseif (isset($_POST['update_status'])) {
        $appointment_id = (int)$_POST['appointment_id'];
        $status = $_POST['status'];
        
        try {
            $stmt = $pdo->prepare("UPDATE appointments SET status = ? WHERE id = ?");
            $stmt->execute([$status, $appointment_id]);
            $message = 'Appointment status updated successfully!';
        } catch (PDOException $e) {
            $error = 'Error updating appointment: ' . $e->getMessage();
        }
    }
}

// Get filter parameters
$action = $_GET['action'] ?? 'list';
$appointment_id = $_GET['id'] ?? 0;
$customer_id = $_GET['customer_id'] ?? 0;

// For list view
$status_filter = $_GET['status'] ?? 'all';
$date_filter = $_GET['date'] ?? '';
$search = $_GET['search'] ?? '';

if ($action === 'list' || $action === 'edit') {
    // Build query for appointments list
    $query = "
        SELECT a.*, c.name as customer_name, c.email as customer_email, c.phone as customer_phone,
               s.name as service_name, s.price as service_price, u.name as stylist_name
        FROM appointments a
        LEFT JOIN customers c ON a.customer_id = c.id
        LEFT JOIN services s ON a.service_id = s.id
        LEFT JOIN users u ON a.stylist_id = u.id
        WHERE 1=1
    ";
    
    $params = [];
    
    if ($status_filter !== 'all') {
        $query .= " AND a.status = ?";
        $params[] = $status_filter;
    }
    
    if (!empty($date_filter)) {
        $query .= " AND a.date = ?";
        $params[] = $date_filter;
    }
    
    if (!empty($search)) {
        $query .= " AND (c.name LIKE ? OR c.email LIKE ? OR c.phone LIKE ?)";
        $search_term = "%$search%";
        $params[] = $search_term;
        $params[] = $search_term;
        $params[] = $search_term;
    }
    
    $query .= " ORDER BY a.date DESC, a.time DESC";
    
    // Pagination
    $page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
    $per_page = 20;
    $offset = ($page - 1) * $per_page;
    
    // Get total count
    $count_query = "SELECT COUNT(*) as total FROM appointments a
        LEFT JOIN customers c ON a.customer_id = c.id
        LEFT JOIN services s ON a.service_id = s.id
        LEFT JOIN users u ON a.stylist_id = u.id
        WHERE 1=1";
    
    // Add same filters
    if ($status_filter !== 'all') {
        $count_query .= " AND a.status = ?";
    }
    if (!empty($date_filter)) {
        $count_query .= " AND a.date = ?";
    }
    if (!empty($search)) {
        $count_query .= " AND (c.name LIKE ? OR c.email LIKE ? OR c.phone LIKE ?)";
    }
    
    $stmt = $pdo->prepare($count_query);
    $stmt->execute($params);
    $total_appointments = $stmt->fetch()['total'];
    $total_pages = ceil($total_appointments / $per_page);
    
    // Get appointments with limit
    $query .= " LIMIT ? OFFSET ?";
    $params[] = $per_page;
    $params[] = $offset;
    
    $stmt = $pdo->prepare($query);
    $stmt->execute($params);
    $appointments = $stmt->fetchAll();
}

// For create/edit forms, fetch needed data
if ($action === 'create' || $action === 'edit') {
    // Fetch customers for dropdown
    $stmt = $pdo->query("SELECT id, name, email, phone FROM customers ORDER BY name");
    $customers = $stmt->fetchAll();
    
    // Fetch services
    $stmt = $pdo->query("SELECT id, name, price, duration FROM services WHERE is_active = 1 ORDER BY name");
    $services = $stmt->fetchAll();
    
    // Fetch stylists
    $stmt = $pdo->query("SELECT id, name FROM users WHERE role = 'stylist' AND is_active = 1 ORDER BY name");
    $stylists = $stmt->fetchAll();
    
    // If editing, fetch appointment data
    $appointment_data = null;
    if ($action === 'edit' && $appointment_id) {
        $stmt = $pdo->prepare("
            SELECT a.*, c.name as customer_name 
            FROM appointments a
            LEFT JOIN customers c ON a.customer_id = c.id
            WHERE a.id = ?
        ");
        $stmt->execute([$appointment_id]);
        $appointment_data = $stmt->fetch();
    }
    
    // If creating with customer_id, fetch that customer
    $selected_customer = null;
    if ($action === 'create' && $customer_id) {
        $stmt = $pdo->prepare("SELECT id, name, email, phone FROM customers WHERE id = ?");
        $stmt->execute([$customer_id]);
        $selected_customer = $stmt->fetch();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Appointments | Luxury Salon Reception</title>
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
        
        /* Filter Section for list view */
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
        
        /* Appointments Table */
        .table-container {
            background: white;
            border-radius: 12px;
            overflow: hidden;
            box-shadow: 0 5px 15px rgba(0,0,0,0.05);
        }
        
        .table {
            width: 100%;
            border-collapse: collapse;
        }
        
        .table th {
            text-align: left;
            padding: 1rem;
            background: var(--light);
            color: var(--dark);
            font-weight: 600;
            border-bottom: 2px solid #e9ecef;
            font-size: 0.9rem;
        }
        
        .table td {
            padding: 1rem;
            border-bottom: 1px solid #e9ecef;
            font-size: 0.9rem;
        }
        
        .appointment-info {
            display: flex;
            align-items: center;
            gap: 1rem;
        }
        
        .appointment-date {
            background: var(--light);
            padding: 0.5rem;
            border-radius: 8px;
            text-align: center;
            min-width: 70px;
        }
        
        .date-day {
            font-size: 1.2rem;
            font-weight: 700;
            color: var(--primary);
        }
        
        .date-month {
            font-size: 0.8rem;
            color: var(--gray);
        }
        
        .customer-info h4 {
            margin-bottom: 0.2rem;
            color: var(--dark);
        }
        
        .customer-info small {
            color: var(--gray);
        }
        
        .status-badge {
            padding: 0.3rem 0.8rem;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 600;
            display: inline-block;
        }
        
        .status-pending { background: #fff3cd; color: #856404; }
        .status-confirmed { background: #d4edda; color: #155724; }
        .status-completed { background: #cce5ff; color: #004085; }
        .status-cancelled { background: #f8d7da; color: #721c24; }
        
        .price-tag {
            font-weight: 700;
            color: var(--primary);
        }
        
        .action-buttons {
            display: flex;
            gap: 0.3rem;
        }
        
        /* Form Container for create/edit */
        .form-container {
            background: white;
            border-radius: 15px;
            padding: 2rem;
            box-shadow: 0 5px 15px rgba(0,0,0,0.05);
            max-width: 800px;
            margin: 0 auto;
        }
        
        .form-title {
            font-size: 1.5rem;
            margin-bottom: 2rem;
            color: var(--dark);
            padding-bottom: 1rem;
            border-bottom: 2px solid var(--light);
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
            
            .page-header {
                flex-direction: column;
                align-items: flex-start;
                gap: 1rem;
            }
            
            .filter-form {
                grid-template-columns: 1fr;
            }
            
            .table {
                display: block;
                overflow-x: auto;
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
            <li><a href="appointments.php" class="<?php echo $action === 'list' ? 'active' : ''; ?>">
                <i class="fas fa-calendar-check"></i> <span>Appointments</span>
            </a></li>
            <li><a href="customers.php"><i class="fas fa-users"></i> <span>Customers</span></a></li>
            <li><a href="../logout.php"><i class="fas fa-sign-out-alt"></i> <span>Logout</span></a></li>
        </ul>
    </aside>
    
    <!-- Main Content -->
    <div class="main-content">
        <?php if ($action === 'list'): ?>
            <!-- List View -->
            <div class="page-header">
                <h1><i class="fas fa-calendar-check"></i> Manage Appointments</h1>
                <a href="?action=create" class="btn btn-primary">
                    <i class="fas fa-plus"></i> New Appointment
                </a>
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
                    <input type="hidden" name="action" value="list">
                    
                    <div class="form-group">
                        <label for="status">Status</label>
                        <select id="status" name="status" class="form-control">
                            <option value="all" <?php echo $status_filter === 'all' ? 'selected' : ''; ?>>All Statuses</option>
                            <option value="pending" <?php echo $status_filter === 'pending' ? 'selected' : ''; ?>>Pending</option>
                            <option value="confirmed" <?php echo $status_filter === 'confirmed' ? 'selected' : ''; ?>>Confirmed</option>
                            <option value="completed" <?php echo $status_filter === 'completed' ? 'selected' : ''; ?>>Completed</option>
                            <option value="cancelled" <?php echo $status_filter === 'cancelled' ? 'selected' : ''; ?>>Cancelled</option>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label for="date">Date</label>
                        <input type="date" id="date" name="date" class="form-control" value="<?php echo htmlspecialchars($date_filter); ?>">
                    </div>
                    
                    <div class="form-group">
                        <label for="search">Search Customer</label>
                        <input type="text" id="search" name="search" class="form-control" placeholder="Name, email, or phone" value="<?php echo htmlspecialchars($search); ?>">
                    </div>
                    
                    <div class="form-group">
                        <button type="submit" class="btn btn-primary" style="width: 100%;">
                            <i class="fas fa-filter"></i> Filter
                        </button>
                    </div>
                </form>
            </div>
            
            <!-- Appointments Table -->
            <div class="table-container">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Date & Time</th>
                            <th>Customer</th>
                            <th>Service</th>
                            <th>Stylist</th>
                            <th>Status</th>
                            <th>Price</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($appointments)): ?>
                            <tr>
                                <td colspan="7" style="text-align: center; padding: 3rem; color: var(--gray);">
                                    <i class="fas fa-calendar-times" style="font-size: 2rem; margin-bottom: 1rem; opacity: 0.5;"></i><br>
                                    No appointments found
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($appointments as $appointment): ?>
                                <?php
                                $date = new DateTime($appointment['date']);
                                $time = new DateTime($appointment['time']);
                                $statusClass = 'status-' . $appointment['status'];
                                ?>
                                <tr>
                                    <td>
                                        <div class="appointment-info">
                                            <div class="appointment-date">
                                                <div class="date-day"><?php echo $date->format('d'); ?></div>
                                                <div class="date-month"><?php echo $date->format('M'); ?></div>
                                            </div>
                                            <div>
                                                <strong><?php echo $time->format('g:i A'); ?></strong><br>
                                                <small style="color: var(--gray);"><?php echo $date->format('D, M j'); ?></small>
                                            </div>
                                        </div>
                                    </td>
                                    <td>
                                        <div class="customer-info">
                                            <h4><?php echo htmlspecialchars($appointment['customer_name']); ?></h4>
                                            <small><?php echo htmlspecialchars($appointment['customer_phone']); ?></small>
                                        </div>
                                    </td>
                                    <td><?php echo htmlspecialchars($appointment['service_name']); ?></td>
                                    <td><?php echo htmlspecialchars($appointment['stylist_name'] ?? 'Not Assigned'); ?></td>
                                    <td>
                                        <span class="status-badge <?php echo $statusClass; ?>">
                                            <?php echo ucfirst($appointment['status']); ?>
                                        </span>
                                    </td>
                                    <td class="price-tag">$<?php echo number_format($appointment['service_price'], 2); ?></td>
                                    <td>
                                        <div class="action-buttons">
                                            <a href="?action=edit&id=<?php echo $appointment['id']; ?>" class="btn btn-primary btn-sm">
                                                <i class="fas fa-edit"></i>
                                            </a>
                                            
                                            <?php if ($appointment['status'] === 'pending'): ?>
                                                <form method="POST" action="" style="display: inline;">
                                                    <input type="hidden" name="appointment_id" value="<?php echo $appointment['id']; ?>">
                                                    <input type="hidden" name="status" value="confirmed">
                                                    <button type="submit" name="update_status" class="btn btn-success btn-sm">
                                                        <i class="fas fa-check"></i>
                                                    </button>
                                                </form>
                                            <?php endif; ?>
                                            
                                            <?php if ($appointment['status'] !== 'cancelled'): ?>
                                                <form method="POST" action="" style="display: inline;">
                                                    <input type="hidden" name="appointment_id" value="<?php echo $appointment['id']; ?>">
                                                    <input type="hidden" name="status" value="cancelled">
                                                    <button type="submit" name="update_status" class="btn btn-danger btn-sm">
                                                        <i class="fas fa-times"></i>
                                                    </button>
                                                </form>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
            
            <!-- Pagination -->
            <?php if ($total_pages > 1): ?>
                <ul class="pagination">
                    <?php if ($page > 1): ?>
                        <li>
                            <a class="page-link" href="?action=list&page=<?php echo $page - 1; ?>&status=<?php echo $status_filter; ?>&date=<?php echo $date_filter; ?>&search=<?php echo urlencode($search); ?>">
                                <i class="fas fa-chevron-left"></i>
                            </a>
                        </li>
                    <?php endif; ?>
                    
                    <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                        <?php if ($i == 1 || $i == $total_pages || ($i >= $page - 2 && $i <= $page + 2)): ?>
                            <li class="<?php echo $i == $page ? 'active' : ''; ?>">
                                <a class="page-link" href="?action=list&page=<?php echo $i; ?>&status=<?php echo $status_filter; ?>&date=<?php echo $date_filter; ?>&search=<?php echo urlencode($search); ?>">
                                    <?php echo $i; ?>
                                </a>
                            </li>
                        <?php endif; ?>
                    <?php endfor; ?>
                    
                    <?php if ($page < $total_pages): ?>
                        <li>
                            <a class="page-link" href="?action=list&page=<?php echo $page + 1; ?>&status=<?php echo $status_filter; ?>&date=<?php echo $date_filter; ?>&search=<?php echo urlencode($search); ?>">
                                <i class="fas fa-chevron-right"></i>
                            </a>
                        </li>
                    <?php endif; ?>
                </ul>
            <?php endif; ?>
            
            <!-- Summary -->
            <div style="margin-top: 2rem; padding: 1rem; background: var(--light); border-radius: 8px; color: var(--gray); font-size: 0.9rem;">
                Showing <?php echo count($appointments); ?> of <?php echo $total_appointments; ?> appointments
                <?php if ($status_filter !== 'all'): ?>
                    with status "<?php echo $status_filter; ?>"
                <?php endif; ?>
            </div>
            
        <?php elseif ($action === 'create' || $action === 'edit'): ?>
            <!-- Create/Edit Form -->
            <div class="page-header">
                <h1>
                    <i class="fas fa-<?php echo $action === 'create' ? 'plus' : 'edit'; ?>"></i>
                    <?php echo $action === 'create' ? 'Create New Appointment' : 'Edit Appointment'; ?>
                </h1>
                <a href="?action=list" class="btn">
                    <i class="fas fa-arrow-left"></i> Back to List
                </a>
            </div>
            
            <?php if ($message): ?>
                <div class="alert alert-success"><?php echo htmlspecialchars($message); ?></div>
            <?php endif; ?>
            
            <?php if ($error): ?>
                <div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>
            
            <div class="form-container">
                <h2 class="form-title">
                    <?php echo $action === 'create' ? 'New Appointment Details' : 'Edit Appointment #' . $appointment_data['id']; ?>
                </h2>
                
                <form method="POST" action="" id="appointmentForm">
                    <?php if ($action === 'edit'): ?>
                        <input type="hidden" name="appointment_id" value="<?php echo $appointment_data['id']; ?>">
                    <?php endif; ?>
                    
                    <div class="form-group">
                        <label for="customer_id">Customer *</label>
                        <select id="customer_id" name="customer_id" class="form-control" required 
                                onchange="loadCustomerInfo(this.value)">
                            <option value="">Select Customer</option>
                            <?php foreach ($customers as $customer): ?>
                                <option value="<?php echo $customer['id']; ?>"
                                    <?php 
                                    if (($action === 'edit' && $appointment_data['customer_id'] == $customer['id']) || 
                                        ($action === 'create' && $selected_customer && $selected_customer['id'] == $customer['id'])) {
                                        echo 'selected';
                                    }
                                    ?>>
                                    <?php echo htmlspecialchars($customer['name']); ?> - <?php echo htmlspecialchars($customer['email']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <div id="customerInfo" style="margin-top: 0.5rem; padding: 1rem; background: var(--light); border-radius: 8px; display: none;">
                            <strong>Customer Details:</strong>
                            <div id="customerDetails"></div>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label for="service_id">Service *</label>
                        <select id="service_id" name="service_id" class="form-control" required 
                                onchange="updateServiceInfo(this.value)">
                            <option value="">Select Service</option>
                            <?php foreach ($services as $service): ?>
                                <option value="<?php echo $service['id']; ?>"
                                    data-price="<?php echo $service['price']; ?>"
                                    data-duration="<?php echo $service['duration']; ?>"
                                    <?php echo ($action === 'edit' && $appointment_data['service_id'] == $service['id']) ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($service['name']); ?> - $<?php echo number_format($service['price'], 2); ?> (<?php echo $service['duration']; ?> mins)
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <div id="serviceInfo" style="margin-top: 0.5rem; padding: 1rem; background: var(--light); border-radius: 8px; display: none;">
                            <strong>Service Details:</strong>
                            <div id="serviceDetails"></div>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label for="stylist_id">Stylist (Optional)</label>
                        <select id="stylist_id" name="stylist_id" class="form-control">
                            <option value="">Any Available Stylist</option>
                            <?php foreach ($stylists as $stylist): ?>
                                <option value="<?php echo $stylist['id']; ?>"
                                    <?php echo ($action === 'edit' && $appointment_data['stylist_id'] == $stylist['id']) ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($stylist['name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem; margin: 1.5rem 0;">
                        <div class="form-group">
                            <label for="date">Date *</label>
                            <input type="date" id="date" name="date" class="form-control" required 
                                   min="<?php echo date('Y-m-d'); ?>"
                                   value="<?php echo $action === 'edit' ? $appointment_data['date'] : (isset($_POST['date']) ? $_POST['date'] : ''); ?>">
                        </div>
                        
                        <div class="form-group">
                            <label for="time">Time *</label>
                            <select id="time" name="time" class="form-control" required>
                                <option value="">Select Time</option>
                                <?php
                                // Generate time slots (9:00 AM to 8:00 PM, 30-minute intervals)
                                for ($hour = 9; $hour < 20; $hour++) {
                                    for ($minute = 0; $minute < 60; $minute += 30) {
                                        $time_value = sprintf('%02d:%02d:00', $hour, $minute);
                                        $display_time = date('g:i A', strtotime($time_value));
                                        $selected = ($action === 'edit' && $appointment_data['time'] == $time_value) ? 'selected' : '';
                                        echo "<option value=\"$time_value\" $selected>$display_time</option>";
                                    }
                                }
                                ?>
                            </select>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label for="notes">Notes (Optional)</label>
                        <textarea id="notes" name="notes" class="form-control" rows="3" 
                                  placeholder="Any special requests or notes..."><?php echo $action === 'edit' ? htmlspecialchars($appointment_data['notes']) : ''; ?></textarea>
                    </div>
                    
                    <div style="background: var(--light); padding: 1.5rem; border-radius: 8px; margin: 1.5rem 0;">
                        <h3 style="margin-bottom: 1rem; color: var(--dark);">Appointment Summary</h3>
                        <div id="appointmentSummary">
                            <p>Select a service and time to see appointment details.</p>
                        </div>
                    </div>
                    
                    <div style="display: flex; justify-content: flex-end; gap: 1rem; margin-top: 2rem;">
                        <a href="?action=list" class="btn">Cancel</a>
                        <button type="submit" name="<?php echo $action === 'create' ? 'create_appointment' : 'update_appointment'; ?>" class="btn btn-primary">
                            <i class="fas fa-<?php echo $action === 'create' ? 'plus' : 'save'; ?>"></i>
                            <?php echo $action === 'create' ? 'Create Appointment' : 'Update Appointment'; ?>
                        </button>
                    </div>
                </form>
            </div>
        <?php endif; ?>
    </div>
    
    <script>
        <?php if ($action === 'create' || $action === 'edit'): ?>
            // Load customer info when selected
            function loadCustomerInfo(customerId) {
                const customerInfo = document.getElementById('customerInfo');
                const customerDetails = document.getElementById('customerDetails');
                
                if (!customerId) {
                    customerInfo.style.display = 'none';
                    return;
                }
                
                // In production, this would be an AJAX call
                // For now, we'll simulate with available data
                const customers = <?php echo json_encode($customers); ?>;
                const customer = customers.find(c => c.id == customerId);
                
                if (customer) {
                    customerDetails.innerHTML = `
                        <p><strong>Name:</strong> ${customer.name}</p>
                        <p><strong>Email:</strong> ${customer.email}</p>
                        <p><strong>Phone:</strong> ${customer.phone}</p>
                    `;
                    customerInfo.style.display = 'block';
                } else {
                    customerInfo.style.display = 'none';
                }
                
                updateAppointmentSummary();
            }
            
            // Update service info when selected
            function updateServiceInfo(serviceId) {
                const serviceInfo = document.getElementById('serviceInfo');
                const serviceDetails = document.getElementById('serviceDetails');
                
                if (!serviceId) {
                    serviceInfo.style.display = 'none';
                    updateAppointmentSummary();
                    return;
                }
                
                const services = <?php echo json_encode($services); ?>;
                const service = services.find(s => s.id == serviceId);
                
                if (service) {
                    serviceDetails.innerHTML = `
                        <p><strong>Service:</strong> ${service.name}</p>
                        <p><strong>Price:</strong> $${parseFloat(service.price).toFixed(2)}</p>
                        <p><strong>Duration:</strong> ${service.duration} minutes</p>
                    `;
                    serviceInfo.style.display = 'block';
                } else {
                    serviceInfo.style.display = 'none';
                }
                
                updateAppointmentSummary();
            }
            
            // Update appointment summary
            function updateAppointmentSummary() {
                const summary = document.getElementById('appointmentSummary');
                const serviceSelect = document.getElementById('service_id');
                const customerSelect = document.getElementById('customer_id');
                const dateInput = document.getElementById('date');
                const timeSelect = document.getElementById('time');
                const stylistSelect = document.getElementById('stylist_id');
                
                const selectedService = serviceSelect.options[serviceSelect.selectedIndex];
                const selectedCustomer = customerSelect.options[customerSelect.selectedIndex];
                
                let html = '';
                
                if (selectedService.value && selectedCustomer.value && dateInput.value && timeSelect.value) {
                    const servicePrice = selectedService.dataset.price || '0.00';
                    const serviceDuration = selectedService.dataset.duration || '0';
                    const stylistName = stylistSelect.options[stylistSelect.selectedIndex].text || 'Any Available Stylist';
                    
                    html = `
                        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem;">
                            <div>
                                <p><strong>Customer:</strong> ${selectedCustomer.text.split(' - ')[0]}</p>
                                <p><strong>Service:</strong> ${selectedService.text.split(' - ')[0]}</p>
                                <p><strong>Stylist:</strong> ${stylistName}</p>
                            </div>
                            <div>
                                <p><strong>Date:</strong> ${new Date(dateInput.value).toLocaleDateString('en-US', { weekday: 'long', year: 'numeric', month: 'long', day: 'numeric' })}</p>
                                <p><strong>Time:</strong> ${timeSelect.options[timeSelect.selectedIndex].text}</p>
                                <p><strong>Duration:</strong> ${serviceDuration} minutes</p>
                            </div>
                        </div>
                        <div style="margin-top: 1rem; padding-top: 1rem; border-top: 2px solid var(--primary);">
                            <h4 style="color: var(--primary);">Total: $${parseFloat(servicePrice).toFixed(2)}</h4>
                        </div>
                    `;
                } else {
                    html = '<p>Select a service, customer, date, and time to see appointment details.</p>';
                }
                
                summary.innerHTML = html;
            }
            
            // Initialize if editing
            <?php if ($action === 'edit' && $appointment_data): ?>
                document.addEventListener('DOMContentLoaded', function() {
                    loadCustomerInfo(<?php echo $appointment_data['customer_id']; ?>);
                    updateServiceInfo(<?php echo $appointment_data['service_id']; ?>);
                    updateAppointmentSummary();
                });
            <?php elseif ($action === 'create' && $selected_customer): ?>
                document.addEventListener('DOMContentLoaded', function() {
                    loadCustomerInfo(<?php echo $selected_customer['id']; ?>);
                });
            <?php endif; ?>
            
            // Add event listeners
            document.getElementById('date').addEventListener('change', updateAppointmentSummary);
            document.getElementById('time').addEventListener('change', updateAppointmentSummary);
            document.getElementById('stylist_id').addEventListener('change', updateAppointmentSummary);
            
            // Form validation
            document.getElementById('appointmentForm').addEventListener('submit', function(e) {
                const dateInput = document.getElementById('date');
                const selectedDate = new Date(dateInput.value);
                const today = new Date();
                today.setHours(0, 0, 0, 0);
                
                if (selectedDate < today) {
                    e.preventDefault();
                    alert('Please select a future date.');
                    dateInput.focus();
                }
                

            });
        <?php endif; ?>
        
        // Auto-submit filters on change (for list view)
        <?php if ($action === 'list'): ?>
            document.getElementById('date').addEventListener('change', function() {
                if (this.value) {
                    this.form.submit();
                }
            });
            
            document.getElementById('status').addEventListener('change', function() {
                this.form.submit();
            });
        <?php endif; ?>
    </script>
</body>
</html>