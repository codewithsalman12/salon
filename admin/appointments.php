<?php
require_once '../config/auth.php';
require_once '../config/db.php';

// Write clean, commented PHP (OOP), reusable components, and follow MVC-like structure.
Auth::requireRole(['admin']);

$pdo = Database::getInstance();
$message = '';
$error = '';

// Handle actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['update_status'])) {
        $appointment_id = (int)$_POST['appointment_id'];
        $status = $_POST['status'];
        
        try {
            $stmt = $pdo->prepare("UPDATE appointments SET status = ? WHERE id = ?");
            $stmt->execute([$status, $appointment_id]);
            $message = 'Appointment status updated successfully!';
        } catch (PDOException $e) {
            $error = 'Error updating appointment: ' . $e->getMessage();
        }
    } elseif (isset($_POST['delete_appointment'])) {
        $appointment_id = (int)$_POST['appointment_id'];
        
        try {
            $stmt = $pdo->prepare("DELETE FROM appointments WHERE id = ?");
            $stmt->execute([$appointment_id]);
            $message = 'Appointment deleted successfully!';
        } catch (PDOException $e) {
            $error = 'Error deleting appointment: ' . $e->getMessage();
        }
    }
}

// Get filter parameters
$status_filter = $_GET['status'] ?? 'all';
$date_filter = $_GET['date'] ?? '';
$search = $_GET['search'] ?? '';

// Build query with filters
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
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Appointments | Luxury Salon Admin</title>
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
            margin-bottom: 2rem;
        }
        
        .page-header h1 {
            color: var(--dark);
            font-size: 1.8rem;
            margin-bottom: 0.5rem;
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
            padding: 0.6rem 1.2rem;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-weight: 600;
            transition: all 0.3s ease;
            text-decoration: none;
            display: inline-block;
            font-size: 0.9rem;
        }
        
        .btn-primary {
            background: var(--primary);
            color: white;
        }
        
        .btn-primary:hover {
            background: #7B5DC9;
        }
        
        .btn-sm {
            padding: 0.3rem 0.6rem;
            font-size: 0.8rem;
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
        
        .dropdown {
            position: relative;
            display: inline-block;
        }
        
        .dropdown-content {
            display: none;
            position: absolute;
            right: 0;
            background: white;
            min-width: 160px;
            box-shadow: 0 8px 16px rgba(0,0,0,0.1);
            border-radius: 8px;
            z-index: 1;
            overflow: hidden;
        }
        
        .dropdown-content a {
            color: var(--dark);
            padding: 0.8rem 1rem;
            text-decoration: none;
            display: block;
            font-size: 0.9rem;
            transition: background 0.3s ease;
        }
        
        .dropdown-content a:hover {
            background: var(--light);
        }
        
        .dropdown:hover .dropdown-content {
            display: block;
        }
        
        /* Pagination */
        .pagination {
            display: flex;
            justify-content: center;
            gap: 0.5rem;
            margin-top: 2rem;
        }
        
        .page-item {
            list-style: none;
        }
        
        .page-link {
            display: block;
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
        
        .page-item.active .page-link {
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
            
            .filter-form {
                grid-template-columns: 1fr;
            }
            
            .table {
                display: block;
                overflow-x: auto;
            }
            
            .appointment-info {
                flex-direction: column;
                align-items: flex-start;
                gap: 0.5rem;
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
            <li><a href="services.php"><i class="fas fa-spa"></i> <span>Services</span></a></li>
            <li><a href="appointments.php" class="active"><i class="fas fa-calendar-check"></i> <span>Appointments</span></a></li>
            <li><a href="reports.php"><i class="fas fa-chart-bar"></i> <span>Reports</span></a></li>
            <li><a href="../logout.php"><i class="fas fa-sign-out-alt"></i> <span>Logout</span></a></li>
        </ul>
    </aside>
    
    <!-- Main Content -->
    <div class="main-content">
        <div class="page-header">
            <h1><i class="fas fa-calendar-check"></i> Manage Appointments</h1>
            <p style="color: var(--gray);">View and manage all salon appointments</p>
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
                        <th>Appointment</th>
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
                            
                            // Status badge class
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
                                            <small style="color: var(--gray);"><?php echo $date->format('D, M j, Y'); ?></small>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <div class="customer-info">
                                        <h4><?php echo htmlspecialchars($appointment['customer_name']); ?></h4>
                                        <small><?php echo htmlspecialchars($appointment['customer_email']); ?></small><br>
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
                                    <div class="dropdown">
                                        <button class="btn btn-primary btn-sm">
                                            <i class="fas fa-ellipsis-v"></i>
                                        </button>
                                        <div class="dropdown-content">
                                            <?php if ($appointment['status'] !== 'confirmed'): ?>
                                                <form method="POST" action="" style="display: inline;">
                                                    <input type="hidden" name="appointment_id" value="<?php echo $appointment['id']; ?>">
                                                    <input type="hidden" name="status" value="confirmed">
                                                    <button type="submit" name="update_status" style="background: none; border: none; width: 100%; text-align: left; cursor: pointer; padding: 0.8rem 1rem; color: var(--dark);">
                                                        <i class="fas fa-check-circle"></i> Confirm
                                                    </button>
                                                </form>
                                            <?php endif; ?>
                                            
                                            <?php if ($appointment['status'] !== 'completed'): ?>
                                                <form method="POST" action="" style="display: inline;">
                                                    <input type="hidden" name="appointment_id" value="<?php echo $appointment['id']; ?>">
                                                    <input type="hidden" name="status" value="completed">
                                                    <button type="submit" name="update_status" style="background: none; border: none; width: 100%; text-align: left; cursor: pointer; padding: 0.8rem 1rem; color: var(--dark);">
                                                        <i class="fas fa-flag-checkered"></i> Mark Complete
                                                    </button>
                                                </form>
                                            <?php endif; ?>
                                            
                                            <?php if ($appointment['status'] !== 'cancelled'): ?>
                                                <form method="POST" action="" style="display: inline;">
                                                    <input type="hidden" name="appointment_id" value="<?php echo $appointment['id']; ?>">
                                                    <input type="hidden" name="status" value="cancelled">
                                                    <button type="submit" name="update_status" style="background: none; border: none; width: 100%; text-align: left; cursor: pointer; padding: 0.8rem 1rem; color: var(--dark);">
                                                        <i class="fas fa-times-circle"></i> Cancel
                                                    </button>
                                                </form>
                                            <?php endif; ?>
                                            
                                            <hr style="margin: 0.3rem 0; border: none; border-top: 1px solid #dee2e6;">
                                            
                                            <a href="edit-appointment.php?id=<?php echo $appointment['id']; ?>" style="color: var(--dark);">
                                                <i class="fas fa-edit"></i> Edit
                                            </a>
                                            
                                            <form method="POST" action="" onsubmit="return confirm('Are you sure you want to delete this appointment?');">
                                                <input type="hidden" name="appointment_id" value="<?php echo $appointment['id']; ?>">
                                                <button type="submit" name="delete_appointment" style="background: none; border: none; width: 100%; text-align: left; cursor: pointer; padding: 0.8rem 1rem; color: #dc3545;">
                                                    <i class="fas fa-trash"></i> Delete
                                                </button>
                                            </form>
                                        </div>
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
                    <li class="page-item">
                        <a class="page-link" href="?page=<?php echo $page - 1; ?>&status=<?php echo $status_filter; ?>&date=<?php echo $date_filter; ?>&search=<?php echo urlencode($search); ?>">
                            <i class="fas fa-chevron-left"></i>
                        </a>
                    </li>
                <?php endif; ?>
                
                <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                    <?php if ($i == 1 || $i == $total_pages || ($i >= $page - 2 && $i <= $page + 2)): ?>
                        <li class="page-item <?php echo $i == $page ? 'active' : ''; ?>">
                            <a class="page-link" href="?page=<?php echo $i; ?>&status=<?php echo $status_filter; ?>&date=<?php echo $date_filter; ?>&search=<?php echo urlencode($search); ?>">
                                <?php echo $i; ?>
                            </a>
                        </li>
                    <?php elseif ($i == 2 && $page > 4): ?>
                        <li class="page-item disabled">
                            <span class="page-link">...</span>
                        </li>
                    <?php elseif ($i == $total_pages - 1 && $page < $total_pages - 3): ?>
                        <li class="page-item disabled">
                            <span class="page-link">...</span>
                        </li>
                    <?php endif; ?>
                <?php endfor; ?>
                
                <?php if ($page < $total_pages): ?>
                    <li class="page-item">
                        <a class="page-link" href="?page=<?php echo $page + 1; ?>&status=<?php echo $status_filter; ?>&date=<?php echo $date_filter; ?>&search=<?php echo urlencode($search); ?>">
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
    </div>
    
    <script>
        // Auto-submit filter form when date is selected
        document.getElementById('date').addEventListener('change', function() {
            if (this.value) {
                this.form.submit();
            }
        });
        
        // Confirm before deleting
        document.querySelectorAll('form[onsubmit]').forEach(form => {
            form.addEventListener('submit', function(e) {
                if (!confirm('Are you sure you want to delete this appointment?')) {
                    e.preventDefault();
                }
            });
        });
        
        // Update status with confirmation
        document.querySelectorAll('button[name="update_status"]').forEach(button => {
            button.addEventListener('click', function(e) {
                const status = this.parentElement.querySelector('input[name="status"]').value;
                const statusText = status.charAt(0).toUpperCase() + status.slice(1);
                
                if (!confirm('Change status to "' + statusText + '"?')) {
                    e.preventDefault();
                }
            });
        });
    </script>
</body>
</html>