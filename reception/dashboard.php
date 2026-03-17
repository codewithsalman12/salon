<?php
require_once '../config/auth.php';
require_once '../config/db.php';

// Write clean, commented PHP (OOP), reusable components, and follow MVC-like structure.
Auth::requireRole(['receptionist']);

$pdo = Database::getInstance();
$user = Auth::getUser();

// Get today's appointments
try {
    $stmt = $pdo->prepare("
        SELECT a.*, c.name as customer_name, c.phone as customer_phone, 
               s.name as service_name, u.name as stylist_name
        FROM appointments a
        LEFT JOIN customers c ON a.customer_id = c.id
        LEFT JOIN services s ON a.service_id = s.id
        LEFT JOIN users u ON a.stylist_id = u.id
        WHERE a.date = CURDATE() 
        ORDER BY a.time ASC
    ");
    $stmt->execute();
    $today_appointments = $stmt->fetchAll();
} catch (PDOException $e) {
    $today_appointments = [];
}

// Get tomorrow's appointments count
try {
    $stmt = $pdo->prepare("
        SELECT COUNT(*) as count FROM appointments 
        WHERE date = CURDATE() + INTERVAL 1 DAY
    ");
    $stmt->execute();
    $tomorrow_count = $stmt->fetch()['count'];
} catch (PDOException $e) {
    $tomorrow_count = 0;
}

// Get pending appointments count
try {
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM appointments WHERE status = 'pending'");
    $pending_count = $stmt->fetch()['count'];
} catch (PDOException $e) {
    $pending_count = 0;
}

// Get new customers this week
try {
    $stmt = $pdo->query("
        SELECT COUNT(*) as count FROM customers 
        WHERE created_at >= CURDATE() - INTERVAL 7 DAY
    ");
    $new_customers = $stmt->fetch()['count'];
} catch (PDOException $e) {
    $new_customers = 0;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reception Dashboard | Luxury Salon</title>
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
        
        /* Header */
        .dashboard-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 2rem;
        }
        
        .header-actions {
            display: flex;
            gap: 1rem;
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
        
        .btn-warning {
            background: #ffc107;
            color: var(--dark);
        }
        
        /* Stats Cards */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1.5rem;
            margin-bottom: 2rem;
        }
        
        .stat-card {
            background: white;
            border-radius: 15px;
            padding: 1.5rem;
            box-shadow: 0 5px 15px rgba(0,0,0,0.05);
            display: flex;
            align-items: center;
            gap: 1.5rem;
            transition: transform 0.3s ease;
        }
        
        .stat-card:hover {
            transform: translateY(-5px);
        }
        
        .stat-icon {
            width: 60px;
            height: 60px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 1.5rem;
        }
        
        .stat-info h3 {
            font-size: 2rem;
            margin-bottom: 0.5rem;
            color: var(--dark);
        }
        
        .stat-info p {
            color: var(--gray);
            font-size: 0.9rem;
        }
        
        /* Today's Schedule */
        .schedule-container {
            background: white;
            border-radius: 15px;
            padding: 1.5rem;
            margin-top: 2rem;
            box-shadow: 0 5px 15px rgba(0,0,0,0.05);
        }
        
        .schedule-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1.5rem;
            padding-bottom: 1rem;
            border-bottom: 1px solid #e9ecef;
        }
        
        .schedule-header h3 {
            color: var(--dark);
            font-size: 1.3rem;
        }
        
        .date-badge {
            background: var(--primary);
            color: white;
            padding: 0.5rem 1rem;
            border-radius: 20px;
            font-weight: 600;
        }
        
        /* Timeline */
        .timeline {
            position: relative;
            padding-left: 2rem;
        }
        
        .timeline::before {
            content: '';
            position: absolute;
            left: 20px;
            top: 0;
            bottom: 0;
            width: 2px;
            background: #e9ecef;
        }
        
        .timeline-item {
            position: relative;
            margin-bottom: 1.5rem;
            padding: 1rem;
            background: #f8f9fa;
            border-radius: 10px;
            border-left: 4px solid var(--primary);
        }
        
        .timeline-time {
            position: absolute;
            left: -70px;
            top: 1rem;
            background: white;
            padding: 0.3rem 0.8rem;
            border-radius: 20px;
            font-weight: 600;
            color: var(--dark);
            border: 1px solid #e9ecef;
            min-width: 70px;
            text-align: center;
        }
        
        .appointment-details h4 {
            margin-bottom: 0.5rem;
            color: var(--dark);
        }
        
        .appointment-meta {
            display: flex;
            gap: 1rem;
            font-size: 0.9rem;
            color: var(--gray);
        }
        
        .status-badge {
            padding: 0.3rem 0.8rem;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 600;
        }
        
        .status-confirmed {
            background: #d4edda;
            color: #155724;
        }
        
        .status-pending {
            background: #fff3cd;
            color: #856404;
        }
        
        .appointment-actions {
            display: flex;
            gap: 0.5rem;
            margin-top: 0.8rem;
        }
        
        .btn-sm {
            padding: 0.4rem 0.8rem;
            font-size: 0.8rem;
        }
        
        /* Quick Actions */
        .quick-actions {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
            gap: 1rem;
            margin-top: 2rem;
        }
        
        .action-card {
            background: white;
            border-radius: 10px;
            padding: 1.5rem;
            text-align: center;
            box-shadow: 0 5px 15px rgba(0,0,0,0.05);
            cursor: pointer;
            transition: all 0.3s ease;
            border: 2px solid transparent;
        }
        
        .action-card:hover {
            border-color: var(--primary);
            transform: translateY(-3px);
        }
        
        .action-icon {
            width: 50px;
            height: 50px;
            background: linear-gradient(135deg, var(--primary), #7B5DC9);
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 1rem;
            color: white;
            font-size: 1.2rem;
        }
        
        .action-card h4 {
            color: var(--dark);
            margin-bottom: 0.5rem;
        }
        
        .action-card p {
            color: var(--gray);
            font-size: 0.8rem;
        }
        
        /* Mobile Responsive */
        @media (max-width: 768px) {
            .sidebar {
                width: 70px;
            }
            
            .sidebar .logo h2,
            .sidebar-nav span {
                display: none;
            }
            
            .sidebar-nav a {
                justify-content: center;
                padding: 1rem;
            }
            
            .sidebar-nav i {
                margin-right: 0;
                font-size: 1.2rem;
            }
            
            .main-content {
                margin-left: 70px;
                padding: 1rem;
            }
            
            .stats-grid {
                grid-template-columns: 1fr;
            }
            
            .timeline::before {
                left: 15px;
            }
            
            .timeline-time {
                position: static;
                margin-bottom: 0.5rem;
                display: inline-block;
            }
            
            .quick-actions {
                grid-template-columns: 1fr 1fr;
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
            <li><a href="dashboard.php" class="active"><i class="fas fa-home"></i> <span>Dashboard</span></a></li>
            <li><a href="appointments.php"><i class="fas fa-calendar-plus"></i> <span>Appointments</span></a></li>
            <li><a href="customers.php"><i class="fas fa-users"></i> <span>Customers</span></a></li>
            <li><a href="../change-password.php"><i class="fas fa-lock"></i> <span>Change Password</span></a></li>
            <li><a href="../logout.php"><i class="fas fa-sign-out-alt"></i> <span>Logout</span></a></li>
        </ul>
    </aside>
    
    <!-- Main Content -->
    <div class="main-content">
        <!-- Header -->
        <div class="dashboard-header">
            <h1 style="color: var(--dark); font-size: 1.8rem;">Reception Dashboard</h1>
            <div class="header-actions">
                <a href="appointments.php?action=create" class="btn btn-primary">
                    <i class="fas fa-plus"></i> New Appointment
                </a>
                <a href="customers.php?action=create" class="btn btn-success">
                    <i class="fas fa-user-plus"></i> New Customer
                </a>
            </div>
        </div>
        
        <!-- Stats Section -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-icon" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);">
                    <i class="fas fa-calendar-day"></i>
                </div>
                <div class="stat-info">
                    <h3><?php echo count($today_appointments); ?></h3>
                    <p>Today's Appointments</p>
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon" style="background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);">
                    <i class="fas fa-clock"></i>
                </div>
                <div class="stat-info">
                    <h3><?php echo $tomorrow_count; ?></h3>
                    <p>Tomorrow's Appointments</p>
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon" style="background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%);">
                    <i class="fas fa-hourglass-half"></i>
                </div>
                <div class="stat-info">
                    <h3><?php echo $pending_count; ?></h3>
                    <p>Pending Confirmations</p>
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon" style="background: linear-gradient(135deg, #43e97b 0%, #38f9d7 100%);">
                    <i class="fas fa-user-plus"></i>
                </div>
                <div class="stat-info">
                    <h3><?php echo $new_customers; ?></h3>
                    <p>New Customers This Week</p>
                </div>
            </div>
        </div>
        
        <!-- Today's Schedule -->
        <div class="schedule-container">
            <div class="schedule-header">
                <h3><i class="fas fa-calendar-alt"></i> Today's Schedule</h3>
                <div class="date-badge"><?php echo date('F j, Y'); ?></div>
            </div>
            
            <?php if (empty($today_appointments)): ?>
                <p style="text-align: center; color: var(--gray); padding: 2rem;">No appointments scheduled for today.</p>
            <?php else: ?>
                <div class="timeline">
                    <?php foreach ($today_appointments as $appointment): ?>
                        <?php
                        $statusClass = '';
                        switch ($appointment['status']) {
                            case 'confirmed': $statusClass = 'status-confirmed'; break;
                            case 'pending': $statusClass = 'status-pending'; break;
                            case 'completed': $statusClass = 'status-completed'; break;
                            case 'cancelled': $statusClass = 'status-cancelled'; break;
                        }
                        ?>
                        <div class="timeline-item">
                            <div class="timeline-time">
                                <?php echo date('g:i A', strtotime($appointment['time'])); ?>
                            </div>
                            <div class="appointment-details">
                                <h4><?php echo htmlspecialchars($appointment['customer_name']); ?></h4>
                                <div class="appointment-meta">
                                    <span><i class="fas fa-cut"></i> <?php echo htmlspecialchars($appointment['service_name']); ?></span>
                                    <span><i class="fas fa-user-tie"></i> <?php echo htmlspecialchars($appointment['stylist_name'] ?? 'Not Assigned'); ?></span>
                                    <span class="status-badge <?php echo $statusClass; ?>"><?php echo ucfirst($appointment['status']); ?></span>
                                </div>
                                
                                <div class="appointment-actions">
                                    <a href="appointments.php?action=edit&id=<?php echo $appointment['id']; ?>" class="btn btn-primary btn-sm">
                                        <i class="fas fa-edit"></i> Edit
                                    </a>
                                    <?php if ($appointment['status'] === 'pending'): ?>
                                        <form method="POST" action="update-appointment.php" style="display: inline;">
                                            <input type="hidden" name="appointment_id" value="<?php echo $appointment['id']; ?>">
                                            <input type="hidden" name="status" value="confirmed">
                                            <button type="submit" class="btn btn-success btn-sm">Confirm</button>
                                        </form>
                                    <?php endif; ?>
                                    <?php if ($appointment['status'] !== 'cancelled'): ?>
                                        <form method="POST" action="update-appointment.php" style="display: inline;">
                                            <input type="hidden" name="appointment_id" value="<?php echo $appointment['id']; ?>">
                                            <input type="hidden" name="status" value="cancelled">
                                            <button type="submit" class="btn btn-danger btn-sm">Cancel</button>
                                        </form>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
        
        <!-- Quick Actions -->
        <div class="quick-actions">
            <div class="action-card" onclick="window.location.href='/reception/appointments.php?action=create'">
                <div class="action-icon">
                    <i class="fas fa-calendar-plus"></i>
                </div>
                <h4>New Booking</h4>
                <p>Schedule a new appointment</p>
            </div>
            
            <div class="action-card" onclick="window.location.href='/reception/customers.php?action=create'">
                <div class="action-icon">
                    <i class="fas fa-user-plus"></i>
                </div>
                <h4>Add Customer</h4>
                <p>Register new customer</p>
            </div>
            
            <div class="action-card" onclick="window.location.href='/reception/appointments.php'">
                <div class="action-icon">
                    <i class="fas fa-list"></i>
                </div>
                <h4>All Appointments</h4>
                <p>View complete schedule</p>
            </div>
            
            <div class="action-card" onclick="window.print()">
                <div class="action-icon">
                    <i class="fas fa-print"></i>
                </div>
                <h4>Print Schedule</h4>
                <p>Print today's appointments</p>
            </div>
        </div>
    </div>
    
    <script>
        // Auto-refresh every 30 seconds
        setTimeout(function() {
            window.location.reload();
        }, 30000);
        
        // Update appointment status
        function updateAppointment(appointmentId, action) {
            if (confirm('Are you sure?')) {
                const form = document.createElement('form');
                form.method = 'POST';
                form.action = 'update-appointment.php';
                
                const idInput = document.createElement('input');
                idInput.type = 'hidden';
                idInput.name = 'appointment_id';
                idInput.value = appointmentId;
                
                const actionInput = document.createElement('input');
                actionInput.type = 'hidden';
                actionInput.name = 'action';
                actionInput.value = action;
                
                form.appendChild(idInput);
                form.appendChild(actionInput);
                document.body.appendChild(form);
                form.submit();
            }
        }
        
        // Quick action handlers
        document.querySelectorAll('.action-card').forEach(card => {
            card.addEventListener('click', function() {
                const action = this.getAttribute('data-action');
                if (action) {
                    if (action === 'print') {
                        window.print();
                    } else {
                        window.location.href = action;
                    }
                }
            });
        });
    </script>
</body>
</html>